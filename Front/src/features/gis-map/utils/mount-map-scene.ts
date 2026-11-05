import type { MapThemeId } from '@/features/gis-map/constants/map-theme'
import type { CollabLink, CollabNode, GeoJson } from '@/features/gis-map/types/gis-map'
import * as THREE from 'three'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'
import { CSS2DObject, CSS2DRenderer } from 'three/examples/jsm/renderers/CSS2DRenderer.js'
import { getMapTheme, hexToThree } from '@/features/gis-map/constants/map-theme'
import {
  buildShapeFromPoints,
  pointInLngLatRing,
  projectLngLat,
  projectRing,
} from '@/features/gis-map/utils/geo'

const MARKER = {
  tierHeight: [1.18, 0.96, 0.82] as const,
  diamondRadius: 0.145,
  beamTopR: 0.018,
  beamBottomR: 0.044,
  flowArcLift: 0.48,
  flowOpacity: 0.72,
  pulseRadius: 0.042,
  curveSegments: 36,
} as const

const MARKER_TIER_BRIGHT: [number, number, number] = [
  hexToThree('#67e8f9'),
  hexToThree('#38bdf8'),
  hexToThree('#fbbf24'),
]

const WHITE = hexToThree('#ffffff')

/** 周边区县底图颜色（目标区县高亮，周边淡色衬底） */
const CONTEXT_FILL = hexToThree('#dbeafe')
const CONTEXT_EDGE = hexToThree('#93c5fd')

const REGION_META: Record<'weiyuan' | 'dafang', { file: string; target: string }> = {
  weiyuan: { file: 'neijiang', target: '威远县' },
  dafang: { file: 'bijie', target: '大方县' },
}

const INITIAL_VIEW = {
  geoScale: 13.6,
  fov: 40,
  /** 相机高度相对地图宽度的比例，俯视时抬高到能看到全貌 */
  heightRatio: 1.3,
  minDistRatio: 0.55,
  maxDistRatio: 2.2,
  mapScale: 1.0,
  /** 初始相机按目标县包围盒自适应贴合的留白系数（>1，越小越满） */
  fitPadding: 1.22,
} as const

function tierIndex(tier: number) {
  return Math.min(2, Math.max(0, tier))
}

function tierMarkerHeight(tier: number) {
  return MARKER.tierHeight[Math.min(2, Math.max(0, tier))] ?? 0.7
}

function addBasePlate(g: THREE.Group, tier: number, ringColor: number) {
  const r = 0.14 + tier * 0.028
  g.add(
    new THREE.Mesh(
      new THREE.RingGeometry(r * 0.5, r, 48),
      new THREE.MeshBasicMaterial({
        color: ringColor,
        transparent: true,
        opacity: 0.62,
        side: THREE.DoubleSide,
        depthWrite: false,
      }),
    ),
  )
  g.add(
    new THREE.Mesh(
      new THREE.RingGeometry(r * 1.02, r * 1.2, 48),
      new THREE.MeshBasicMaterial({
        color: ringColor,
        transparent: true,
        opacity: 0.28,
        side: THREE.DoubleSide,
        depthWrite: false,
      }),
    ),
  )
}

export interface MountMapSceneOptions {
  themeId: MapThemeId
  region?: 'weiyuan' | 'dafang'
}

/** 纯 Three 挂载，返回清理函数。点击节点会派发 hx-map-node-select 事件。 */
export function mountMapScene(mount: HTMLDivElement, options: MountMapSceneOptions): () => void {
  const { themeId, region = 'weiyuan' } = options
  const view = INITIAL_VIEW
  const t = getMapTheme(themeId).three

  let disposed = false
  let frame = 0
  const cleanups: (() => void)[] = []

  void (async () => {
    try {
      const meta = REGION_META[region]
      const geoRes = await fetch(`/maps/${meta.file}.json`)
      if (!geoRes.ok) {
        throw new Error('地图加载失败')
      }
      const geo = (await geoRes.json()) as GeoJson
      if (disposed) {
        return
      }

      const collabRes = await fetch('/gis-collab.json', { cache: 'no-store' })
      if (!collabRes.ok) {
        throw new Error('协同数据加载失败')
      }
      const collab = (await collabRes.json()) as Record<
        string,
        { nodes: CollabNode[]; links: CollabLink[] }
      >
      const pack = collab[region] ?? collab.weiyuan
      const nodes = pack.nodes
      const links = pack.links ?? []
      if (disposed) {
        return
      }

      // 城市下所有区县（目标区县高亮，其余作为周边底图）
      const counties = geo.features.map((feature) => {
        const geom = feature.geometry
        const rings =
          geom.type === 'MultiPolygon'
            ? (geom.coordinates as number[][][][]).map((poly) => poly[0])
            : [geom.coordinates[0] as number[][]]
        return { name: feature.properties?.name ?? '', rings }
      })
      const targetCounty = counties.find((county) => county.name === meta.target) ?? counties[0]
      const targetRings = targetCounty.rings

      let minLng = Infinity
      let maxLng = -Infinity
      let minLat = Infinity
      let maxLat = -Infinity
      for (const county of counties) {
        for (const ring of county.rings) {
          for (const [lng, lat] of ring) {
            minLng = Math.min(minLng, lng)
            maxLng = Math.max(maxLng, lng)
            minLat = Math.min(minLat, lat)
            maxLat = Math.max(maxLat, lat)
          }
        }
      }
      const center = { lng: (minLng + maxLng) / 2, lat: (minLat + maxLat) / 2 }
      const scale = view.geoScale / (maxLat - minLat)
      const cosLat = Math.cos(center.lat * (Math.PI / 180))
      const widthSpan = (maxLng - minLng) * scale * cosLat

      // 目标县（蓝色高亮部分）包围盒：初始相机按它自适应取景，避免周边大片空白
      let tMinLng = Infinity
      let tMaxLng = -Infinity
      let tMinLat = Infinity
      let tMaxLat = -Infinity
      for (const ring of targetRings) {
        for (const [lng, lat] of ring) {
          tMinLng = Math.min(tMinLng, lng)
          tMaxLng = Math.max(tMaxLng, lng)
          tMinLat = Math.min(tMinLat, lat)
          tMaxLat = Math.max(tMaxLat, lat)
        }
      }
      const targetCenter = projectLngLat(
        (tMinLng + tMaxLng) / 2,
        (tMinLat + tMaxLat) / 2,
        center,
        scale,
        cosLat,
      )

      const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true })
      renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2))
      const w0 = Math.max(mount.clientWidth, 320)
      const h0 = Math.max(mount.clientHeight, 240)
      renderer.setSize(w0, h0)
      renderer.toneMapping = THREE.ACESFilmicToneMapping
      renderer.toneMappingExposure = 1.15
      mount.appendChild(renderer.domElement)

      const labelRenderer = new CSS2DRenderer()
      labelRenderer.setSize(w0, h0)
      labelRenderer.domElement.className = 'gis-map-label-layer'
      labelRenderer.domElement.style.pointerEvents = 'none'
      mount.appendChild(labelRenderer.domElement)

      const scene = new THREE.Scene()
      const camera = new THREE.PerspectiveCamera(view.fov, w0 / h0, 0.1, 200)
      // 初始视角：按蓝色目标县包围盒自适应贴合（只保留蓝色部分，画布不被空白稀释）；
      // 用户仍可缩小到 maxDistRatio 查看周边区县底图
      const vTan = Math.tan((view.fov * Math.PI) / 360)
      const targetSpanY = (tMaxLat - tMinLat) * scale
      const targetWidthSpan = (tMaxLng - tMinLng) * scale * cosLat
      const fitDistance = Math.max(
        targetWidthSpan / (2 * vTan * camera.aspect),
        targetSpanY / (2 * vTan),
      ) * view.fitPadding
      const focus = new THREE.Vector3(targetCenter.x, 0, -targetCenter.y)
      camera.position.set(
        focus.x,
        THREE.MathUtils.clamp(
          fitDistance,
          widthSpan * view.minDistRatio,
          widthSpan * view.maxDistRatio,
        ),
        focus.z,
      )
      camera.lookAt(focus.x, 0, focus.z)

      const controls = new OrbitControls(camera, renderer.domElement)
      controls.enableDamping = true
      controls.enablePan = false
      controls.minDistance = widthSpan * view.minDistRatio
      controls.maxDistance = widthSpan * view.maxDistRatio
      controls.minPolarAngle = 0.05
      controls.maxPolarAngle = Math.PI * 0.49
      controls.target.copy(focus)
      controls.update()

      // 右下角缩放按钮
      const zoomBar = document.createElement('div')
      zoomBar.className = 'gis-map-zoom'
      const zoomInBtn = document.createElement('button')
      zoomInBtn.type = 'button'
      zoomInBtn.textContent = '+'
      zoomInBtn.setAttribute('aria-label', '放大')
      const zoomOutBtn = document.createElement('button')
      zoomOutBtn.type = 'button'
      zoomOutBtn.textContent = '−'
      zoomOutBtn.setAttribute('aria-label', '缩小')
      zoomBar.append(zoomInBtn, zoomOutBtn)
      mount.appendChild(zoomBar)

      function zoomBy(factor: number) {
        const dist = camera.position.distanceTo(controls.target)
        const next = THREE.MathUtils.clamp(
          dist * factor,
          controls.minDistance,
          controls.maxDistance,
        )
        const direction = camera.position.clone().sub(controls.target).normalize()
        camera.position.copy(controls.target).addScaledVector(direction, next)
        controls.update()
      }
      zoomInBtn.addEventListener('click', () => zoomBy(0.8))
      zoomOutBtn.addEventListener('click', () => zoomBy(1.25))

      scene.add(new THREE.AmbientLight(t.ambient, 0.75))
      const key = new THREE.DirectionalLight(t.keyLight, 1.35)
      key.position.set(-6, -8, 14)
      scene.add(key)
      const rim = new THREE.PointLight(t.rimLight, 1.6, 80)
      rim.position.set(8, 6, 10)
      scene.add(rim)

      const mapGroup = new THREE.Group()
      scene.add(mapGroup)

      const geoDisposables: THREE.BufferGeometry[] = []

      for (const county of counties) {
        const isTarget = county.name === meta.target
        for (const ring of county.rings) {
          const flat = projectRing(ring, center, scale, cosLat)
          const shape = buildShapeFromPoints(flat, THREE)

          if (isTarget) {
            const extrude = new THREE.ExtrudeGeometry(shape, {
              depth: 0.55,
              bevelEnabled: true,
              bevelThickness: 0.06,
              bevelSize: 0.045,
              bevelSegments: 2,
              steps: 1,
            })
            geoDisposables.push(extrude)
            mapGroup.add(
              new THREE.Mesh(extrude, [
                new THREE.MeshPhongMaterial({
                  color: t.terrainTop,
                  emissive: t.terrainEmissiveTop,
                  shininess: 48,
                }),
                new THREE.MeshPhongMaterial({
                  color: t.terrainSide,
                  emissive: t.terrainEmissiveSide,
                  shininess: 30,
                }),
              ]),
            )

            const edgeGeo = new THREE.BufferGeometry().setFromPoints(
              flat.map((p) => new THREE.Vector3(p.x, p.y, 0.56)),
            )
            geoDisposables.push(edgeGeo)
            mapGroup.add(
              new THREE.LineLoop(
                edgeGeo,
                new THREE.LineBasicMaterial({
                  color: t.edgeGlow,
                  transparent: true,
                  opacity: 0.95,
                }),
              ),
            )
          } else {
            const ctxGeo = new THREE.ShapeGeometry(shape)
            geoDisposables.push(ctxGeo)
            mapGroup.add(
              new THREE.Mesh(
                ctxGeo,
                new THREE.MeshBasicMaterial({
                  color: CONTEXT_FILL,
                  transparent: true,
                  opacity: 0.9,
                  depthWrite: false,
                }),
              ),
            )
            const ctxEdge = new THREE.BufferGeometry().setFromPoints(
              flat.map((p) => new THREE.Vector3(p.x, p.y, 0.04)),
            )
            geoDisposables.push(ctxEdge)
            mapGroup.add(
              new THREE.LineLoop(
                ctxEdge,
                new THREE.LineBasicMaterial({
                  color: CONTEXT_EDGE,
                  transparent: true,
                  opacity: 0.7,
                }),
              ),
            )
          }
        }
      }

      const posById = new Map<string, THREE.Vector3>()
      const nodeById = new Map<string, CollabNode>()
      const diamondSpinners: THREE.Mesh[] = []

      function tagPickables(root: THREE.Object3D, nodeId: string) {
        root.traverse((obj) => {
          if (obj instanceof THREE.Mesh) {
            obj.userData.nodeId = nodeId
          }
        })
      }

      for (const node of nodes) {
        const lng = Number(node.lng)
        const lat = Number(node.lat)
        if (!Number.isFinite(lng) || !Number.isFinite(lat)) {
          continue
        }
        if (!targetRings.some((r) => pointInLngLatRing(lng, lat, r))) {
          console.warn('[MapScene] 节点不在县界内，已跳过', node.id, node.name)
          continue
        }
        const pt = projectLngLat(lng, lat, center, scale, cosLat)
        const h = tierMarkerHeight(node.tier)
        const ti = tierIndex(node.tier ?? 0)
        const markerColor = MARKER_TIER_BRIGHT[ti] ?? t.markerByTier[ti]

        const g = new THREE.Group()
        g.position.set(pt.x, pt.y, 0.72)

        addBasePlate(g, node.tier, markerColor)

        const beam = new THREE.Mesh(
          new THREE.CylinderGeometry(MARKER.beamTopR, MARKER.beamBottomR, h * 0.75, 10, 1, true),
          new THREE.MeshBasicMaterial({
            color: markerColor,
            transparent: true,
            opacity: 0.42,
            side: THREE.DoubleSide,
          }),
        )
        beam.position.z = h * 0.42
        g.add(beam)

        const glow = new THREE.Mesh(
          new THREE.OctahedronGeometry(MARKER.diamondRadius * 1.65, 0),
          new THREE.MeshBasicMaterial({
            color: WHITE,
            transparent: true,
            opacity: 0.22,
            depthWrite: false,
          }),
        )
        glow.position.z = h
        g.add(glow)

        const diamondMat = new THREE.MeshStandardMaterial({
          color: markerColor,
          emissive: markerColor,
          emissiveIntensity: 1.45,
          metalness: 0.2,
          roughness: 0.18,
        })
        const diamond = new THREE.Mesh(
          new THREE.OctahedronGeometry(MARKER.diamondRadius, 0),
          diamondMat,
        )
        diamond.position.z = h
        diamond.renderOrder = 10
        g.add(diamond)

        const core = new THREE.Mesh(
          new THREE.OctahedronGeometry(MARKER.diamondRadius * 0.42, 0),
          new THREE.MeshBasicMaterial({ color: WHITE }),
        )
        core.position.z = h
        core.renderOrder = 11
        g.add(core)

        diamondSpinners.push(diamond)

        const labelEl = document.createElement('div')
        labelEl.className = 'gis-map-label'
        labelEl.textContent = node.name
        labelEl.style.color = t.labelCss
        labelEl.style.borderColor = t.accentCss
        const label = new CSS2DObject(labelEl)
        label.position.set(0, 0, h + 0.08)
        g.add(label)

        nodeById.set(node.id, node)
        tagPickables(g, node.id)
        mapGroup.add(g)
        const linkZ = 0.58 + Math.min(h, 0.45)
        posById.set(node.id, new THREE.Vector3(pt.x, pt.y, linkZ))
      }

      const flowMat = new THREE.LineBasicMaterial({
        color: t.flowLine,
        transparent: true,
        opacity: MARKER.flowOpacity,
        depthTest: true,
        linewidth: 1,
      })
      const pulses: { mesh: THREE.Mesh; curve: THREE.CatmullRomCurve3; phase: number }[] = []

      for (const link of links) {
        const start = posById.get(link.from)
        const end = posById.get(link.to)
        if (!start || !end) {
          continue
        }
        const mid = start.clone().add(end).multiplyScalar(0.5)
        mid.z += MARKER.flowArcLift
        const curve = new THREE.CatmullRomCurve3([start, mid, end])
        mapGroup.add(
          new THREE.Line(
            new THREE.BufferGeometry().setFromPoints(curve.getPoints(MARKER.curveSegments)),
            flowMat,
          ),
        )
        const pulse = new THREE.Mesh(
          new THREE.SphereGeometry(MARKER.pulseRadius, 12, 12),
          new THREE.MeshBasicMaterial({ color: t.pulse }),
        )
        mapGroup.add(pulse)
        pulses.push({ mesh: pulse, curve, phase: Math.random() })
      }

      mapGroup.rotation.x = -Math.PI / 2
      mapGroup.position.z = 0.15
      mapGroup.scale.setScalar(view.mapScale)

      // 节点点击拾取
      const raycaster = new THREE.Raycaster()
      const pointer = new THREE.Vector2()
      let dragStart: { x: number; y: number } | null = null

      const pickNodeId = (clientX: number, clientY: number) => {
        const rect = renderer.domElement.getBoundingClientRect()
        if (rect.width < 1 || rect.height < 1) {
          return null
        }
        pointer.x = ((clientX - rect.left) / rect.width) * 2 - 1
        pointer.y = -((clientY - rect.top) / rect.height) * 2 + 1
        raycaster.setFromCamera(pointer, camera)
        mapGroup.updateMatrixWorld(true)
        const hits = raycaster.intersectObjects(mapGroup.children, true)
        for (const hit of hits) {
          let o: THREE.Object3D | null = hit.object
          while (o) {
            const id = o.userData.nodeId as string | undefined
            if (id) {
              return id
            }
            o = o.parent
          }
        }
        return null
      }

      const onPointerDown = (ev: PointerEvent) => {
        dragStart = { x: ev.clientX, y: ev.clientY }
      }
      const onPointerUp = (ev: PointerEvent) => {
        if (!dragStart) {
          return
        }
        const dx = ev.clientX - dragStart.x
        const dy = ev.clientY - dragStart.y
        dragStart = null
        if (dx * dx + dy * dy > 64) {
          return
        }
        const id = pickNodeId(ev.clientX, ev.clientY)
        const node = id ? (nodeById.get(id) ?? null) : null
        window.dispatchEvent(
          new CustomEvent('hx-map-node-select', { detail: node ? { ...node } : null }),
        )
      }

      renderer.domElement.style.cursor = 'pointer'
      renderer.domElement.addEventListener('pointerdown', onPointerDown)
      renderer.domElement.addEventListener('pointerup', onPointerUp)
      cleanups.push(() => {
        renderer.domElement.removeEventListener('pointerdown', onPointerDown)
        renderer.domElement.removeEventListener('pointerup', onPointerUp)
      })

      const t0 = performance.now()
      const animate = (now: number) => {
        if (disposed) {
          return
        }
        frame = requestAnimationFrame(animate)
        const elapsed = (now - t0) / 1000
        mapGroup.rotation.z = Math.sin(elapsed * 0.08) * 0.02
        for (let i = 0; i < diamondSpinners.length; i++) {
          const d = diamondSpinners[i]
          d.rotation.y = elapsed * 0.85 + i * 0.4
          d.rotation.x = 0.35 + Math.sin(elapsed * 0.5 + i) * 0.08
        }
        for (const p of pulses) {
          p.mesh.position.copy(p.curve.getPoint((elapsed * 0.35 + p.phase) % 1))
        }
        controls.update()
        renderer.render(scene, camera)
        labelRenderer.render(scene, camera)
      }
      frame = requestAnimationFrame(animate)

      const onResize = () => {
        const w = Math.max(mount.clientWidth, 320)
        const h = Math.max(mount.clientHeight, 240)
        camera.aspect = w / h
        camera.updateProjectionMatrix()
        renderer.setSize(w, h)
        labelRenderer.setSize(w, h)
      }
      window.addEventListener('resize', onResize)
      cleanups.push(() => window.removeEventListener('resize', onResize))
      if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => onResize())
        ro.observe(mount)
        cleanups.push(() => ro.disconnect())
      }
      cleanups.push(() => {
        cancelAnimationFrame(frame)
        controls.dispose()
        renderer.dispose()
        geoDisposables.forEach((g) => g.dispose())
        if (renderer.domElement.parentNode === mount) {
          mount.removeChild(renderer.domElement)
        }
        if (labelRenderer.domElement.parentNode === mount) {
          mount.removeChild(labelRenderer.domElement)
        }
        if (zoomBar.parentNode === mount) {
          mount.removeChild(zoomBar)
        }
      })

      requestAnimationFrame(onResize)
      ;[80, 200, 450, 800].forEach((ms) => {
        const timer = window.setTimeout(onResize, ms)
        cleanups.push(() => clearTimeout(timer))
      })
      console.warn('[MapScene] 地图已挂载', { region, nodes: nodes.length })
    } catch (err) {
      console.error('[MapScene] 挂载失败', err)
    }
  })()

  return () => {
    disposed = true
    cleanups.forEach((fn) => fn())
  }
}

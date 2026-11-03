import type { Shape } from 'three'
import type { GeoJson } from '@/features/gis-map/types/gis-map'

export function getRings(geo: GeoJson): number[][][] {
  const geom = geo.features[0].geometry
  if (geom.type === 'MultiPolygon') {
    return (geom.coordinates as number[][][][]).map((poly) => poly[0])
  }
  return [geom.coordinates[0] as number[][]]
}

export function projectRing(
  ring: number[][],
  center: { lng: number; lat: number },
  scale: number,
  cosLat: number,
) {
  return ring.map(([lng, lat]) => ({
    x: (lng - center.lng) * scale * cosLat,
    y: (lat - center.lat) * scale,
  }))
}

export function ringBounds(ring: number[][]) {
  const lngs = ring.map((p) => p[0])
  const lats = ring.map((p) => p[1])
  return {
    minLng: Math.min(...lngs),
    maxLng: Math.max(...lngs),
    minLat: Math.min(...lats),
    maxLat: Math.max(...lats),
    centerLng: (Math.min(...lngs) + Math.max(...lngs)) / 2,
    centerLat: (Math.min(...lats) + Math.max(...lats)) / 2,
  }
}

export function projectLngLat(
  lng: number,
  lat: number,
  center: { lng: number; lat: number },
  scale: number,
  cosLat: number,
) {
  return {
    x: (lng - center.lng) * scale * cosLat,
    y: (lat - center.lat) * scale,
  }
}

/** 射线法：节点是否落在县界多边形内（仅外环） */
export function pointInLngLatRing(lng: number, lat: number, ring: number[][]) {
  let inside = false
  for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
    const [xi, yi] = ring[i]
    const [xj, yj] = ring[j]
    const yiAbove = yi > lat
    const yjAbove = yj > lat
    const toLeft = lng < ((xj - xi) * (lat - yi)) / (yj - yi) + xi
    if (yiAbove !== yjAbove && toLeft) {
      inside = !inside
    }
  }
  return inside
}

export function buildShapeFromPoints(
  points: { x: number; y: number }[],
  THREE: typeof import('three'),
): InstanceType<typeof Shape> {
  const shape = new THREE.Shape()
  points.forEach((p, i) => {
    if (i === 0) {
      shape.moveTo(p.x, p.y)
    } else {
      shape.lineTo(p.x, p.y)
    }
  })
  return shape
}

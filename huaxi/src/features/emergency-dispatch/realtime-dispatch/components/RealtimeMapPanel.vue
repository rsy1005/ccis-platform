<script setup lang="ts">
import type { RealtimeVehicle } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { Minus, Plus } from '@element-plus/icons-vue'
import { computed, ref } from 'vue'

interface MapMarker {
  vehicle: RealtimeVehicle
  x: number
  y: number
  flipped: boolean
}

const props = defineProps<{
  vehicles: RealtimeVehicle[]
  selectedId: number | null
  updatedAt: string
}>()

const emit = defineEmits<{
  select: [id: number]
}>()

/** 演示地图的经纬度范围，仅用于把假数据点位摆到行政区轮廓内。 */
const MAP_BOUNDS = {
  minLng: 104.58,
  maxLng: 105.08,
  minLat: 29.46,
  maxLat: 29.62,
}

const MIN_ZOOM = 1
const MAX_ZOOM = 2.5
const ZOOM_STEP = 0.25

const panelRef = ref<HTMLElement | null>(null)
const zoom = ref(MIN_ZOOM)
const offset = ref({ x: 0, y: 0 })
const dragging = ref(false)

const dragStart = {
  pointerX: 0,
  pointerY: 0,
  offsetX: 0,
  offsetY: 0,
}

const markers = computed<MapMarker[]>(() =>
  props.vehicles.flatMap((vehicle) => {
    const location = vehicle.location
    if (!location) {
      return []
    }
    const x = ((location.lng - MAP_BOUNDS.minLng) / (MAP_BOUNDS.maxLng - MAP_BOUNDS.minLng)) * 100
    const y = ((MAP_BOUNDS.maxLat - location.lat) / (MAP_BOUNDS.maxLat - MAP_BOUNDS.minLat)) * 100
    return [{ vehicle, x, y, flipped: x > 78 }]
  }),
)

const stageStyle = computed(() => ({
  transform: `translate(${offset.value.x}px, ${offset.value.y}px) scale(${zoom.value})`,
}))

function markerStyle(marker: MapMarker): Record<string, string> {
  return {
    left: `${marker.x}%`,
    top: `${marker.y}%`,
    '--marker-scale': `${1 / zoom.value}`,
  }
}

function zoomIn() {
  zoom.value = Math.min(MAX_ZOOM, Number((zoom.value + ZOOM_STEP).toFixed(2)))
  clampOffset()
}

function zoomOut() {
  zoom.value = Math.max(MIN_ZOOM, Number((zoom.value - ZOOM_STEP).toFixed(2)))
  clampOffset()
}

function resetView() {
  zoom.value = MIN_ZOOM
  offset.value = { x: 0, y: 0 }
}

function clampOffset() {
  const panel = panelRef.value
  if (!panel || zoom.value <= MIN_ZOOM) {
    offset.value = { x: 0, y: 0 }
    return
  }
  const maxX = (panel.clientWidth * (zoom.value - 1)) / 2
  const maxY = (panel.clientHeight * (zoom.value - 1)) / 2
  offset.value = {
    x: Math.min(maxX, Math.max(-maxX, offset.value.x)),
    y: Math.min(maxY, Math.max(-maxY, offset.value.y)),
  }
}

function handlePointerDown(event: PointerEvent) {
  if (zoom.value <= MIN_ZOOM) {
    return
  }
  const stage = event.currentTarget
  if (!(stage instanceof HTMLElement)) {
    return
  }
  dragging.value = true
  dragStart.pointerX = event.clientX
  dragStart.pointerY = event.clientY
  dragStart.offsetX = offset.value.x
  dragStart.offsetY = offset.value.y
  stage.setPointerCapture(event.pointerId)
}

function handlePointerMove(event: PointerEvent) {
  if (!dragging.value) {
    return
  }
  offset.value = {
    x: dragStart.offsetX + event.clientX - dragStart.pointerX,
    y: dragStart.offsetY + event.clientY - dragStart.pointerY,
  }
  clampOffset()
}

function handlePointerUp(event: PointerEvent) {
  if (!dragging.value) {
    return
  }
  dragging.value = false
  const stage = event.currentTarget
  if (stage instanceof HTMLElement && stage.hasPointerCapture(event.pointerId)) {
    stage.releasePointerCapture(event.pointerId)
  }
}
</script>

<template>
  <section
    ref="panelRef"
    class="map-panel"
    :class="{ 'is-dragging': dragging, 'is-zoomed': zoom > MIN_ZOOM }"
  >
    <div
      class="map-stage"
      :style="stageStyle"
      @pointerdown="handlePointerDown"
      @pointermove="handlePointerMove"
      @pointerup="handlePointerUp"
      @pointercancel="handlePointerUp"
      @dblclick="resetView"
    >
      <svg class="map-svg" viewBox="0 0 1000 760" preserveAspectRatio="none" aria-hidden="true">
        <path
          class="map-svg__region"
          vector-effect="non-scaling-stroke"
          d="M 430 40 L 520 22 L 610 40 L 700 30 L 790 48 L 865 70 L 900 90 L 940 120 L 950 190 L 968 290 L 950 350 L 958 410 L 925 465 L 930 525 L 895 570 L 900 630 L 855 665 L 805 655 L 770 700 L 715 718 L 665 695 L 610 730 L 555 705 L 500 732 L 445 710 L 395 725 L 350 690 L 300 705 L 260 665 L 210 675 L 180 625 L 135 600 L 120 545 L 80 515 L 92 455 L 60 405 L 78 350 L 50 300 L 72 245 L 110 215 L 132 165 L 185 150 L 220 105 L 285 115 L 325 70 L 380 84 Z"
        />
      </svg>

      <button
        v-for="marker in markers"
        :key="marker.vehicle.id"
        type="button"
        class="map-marker"
        :class="{
          'is-active': marker.vehicle.id === props.selectedId,
          'is-flipped': marker.flipped,
        }"
        :style="markerStyle(marker)"
        :aria-label="`查看 ${marker.vehicle.plateNo}`"
        @pointerdown.stop
        @click.stop="emit('select', marker.vehicle.id)"
      >
        <span class="map-marker__icon" aria-hidden="true" />
        <span class="map-marker__label">{{ marker.vehicle.plateNo }}</span>
      </button>
    </div>

    <div class="map-panel__badge">
      当前 {{ markers.length }} 辆车 · GPS 实时更新 {{ props.updatedAt }}
    </div>

    <div class="map-controls">
      <button
        type="button"
        class="map-controls__button"
        aria-label="放大地图"
        :disabled="zoom >= MAX_ZOOM"
        @click="zoomIn"
      >
        <el-icon><Plus /></el-icon>
      </button>
      <button
        type="button"
        class="map-controls__button"
        aria-label="缩小地图"
        :disabled="zoom <= MIN_ZOOM"
        @click="zoomOut"
      >
        <el-icon><Minus /></el-icon>
      </button>
    </div>

    <p class="map-panel__note">点位 / 轨迹为本地演示，不用于导航</p>
  </section>
</template>

<style scoped lang="scss">
.map-panel {
  position: relative;
  min-width: 0;
  min-height: 0;
  overflow: hidden;
  touch-action: none;
  user-select: none;
  background: color-mix(in srgb, var(--color-secondary) 8%, var(--color-bg-container));
  border-radius: var(--border-radius-lg);
}

.map-panel::before,
.map-panel::after {
  position: absolute;
  z-index: 1;
  width: 56px;
  height: 56px;
  pointer-events: none;
  content: '';
  border-color: color-mix(in srgb, var(--color-secondary) 45%, transparent);
}

.map-panel::before {
  top: 14px;
  left: 14px;
  border-top: 2px solid;
  border-left: 2px solid;
}

.map-panel::after {
  right: 14px;
  bottom: 14px;
  border-right: 2px solid;
  border-bottom: 2px solid;
}

.map-stage {
  position: absolute;
  inset: 0;
  transform-origin: center;
  transition: transform 0.18s ease;
  will-change: transform;
}

.map-panel.is-dragging .map-stage {
  transition: none;
}

.map-panel.is-zoomed .map-stage {
  cursor: grab;
}

.map-panel.is-dragging .map-stage {
  cursor: grabbing;
}

.map-svg {
  display: block;
  width: 100%;
  height: 100%;
}

.map-svg__region {
  fill: color-mix(in srgb, var(--color-secondary) 12%, var(--color-bg-container));
  stroke: var(--color-secondary);
  stroke-width: 2.5;
  stroke-linejoin: round;
  stroke-opacity: 0.8;
}

.map-marker {
  position: absolute;
  width: 0;
  height: 0;
  padding: 0;
  font: inherit;
  cursor: pointer;
  background: none;
  border: 0;
  transform: scale(var(--marker-scale, 1));
  transform-origin: 0 0;
}

.map-marker__icon {
  position: absolute;
  top: -13px;
  left: -13px;
  width: 26px;
  height: 26px;
  background: var(--color-bg-container);
  border-radius: 3px;
  box-shadow: var(--shadow-sm);
}

.map-marker__icon::before,
.map-marker__icon::after {
  position: absolute;
  background: var(--color-danger);
  border-radius: 1px;
  content: '';
}

.map-marker__icon::before {
  top: 11px;
  left: 7px;
  width: 12px;
  height: 4px;
}

.map-marker__icon::after {
  top: 7px;
  left: 11px;
  width: 4px;
  height: 12px;
}

.map-marker__label {
  position: absolute;
  top: -13px;
  left: 13px;
  height: 26px;
  padding: 0 10px;
  font-size: var(--font-size-sm);
  font-weight: 500;
  line-height: 26px;
  color: var(--color-text);
  white-space: nowrap;
  background: var(--color-bg-container);
  border-radius: 0 3px 3px 0;
  box-shadow: var(--shadow-sm);
  transition:
    color 0.18s ease,
    background-color 0.18s ease;
}

.map-marker.is-flipped .map-marker__label {
  right: 13px;
  left: auto;
  border-radius: 3px 0 0 3px;
}

.map-marker:hover .map-marker__label {
  color: var(--color-secondary);
}

.map-marker.is-active {
  z-index: 3;
}

.map-marker.is-active .map-marker__label {
  color: var(--color-text-inverse);
  background: var(--color-secondary);
}

.map-marker.is-active:hover .map-marker__label {
  color: var(--color-text-inverse);
}

.map-panel__badge {
  position: absolute;
  top: 16px;
  left: 16px;
  z-index: 2;
  padding: 7px 14px;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  color: var(--color-text-secondary);
  pointer-events: none;
  background: var(--color-bg-container);
  border-radius: var(--border-radius-base);
  box-shadow: var(--shadow-sm);
}

.map-controls {
  position: absolute;
  top: 16px;
  right: 16px;
  z-index: 2;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
  box-shadow: var(--shadow-sm);
}

.map-controls__button {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  padding: 0;
  font-size: 18px;
  color: var(--color-text-secondary);
  cursor: pointer;
  background: transparent;
  border: 0;
  transition:
    color 0.18s ease,
    background-color 0.18s ease;
}

.map-controls__button + .map-controls__button {
  border-top: 1px solid var(--color-border);
}

.map-controls__button:hover:not(:disabled) {
  color: var(--color-secondary);
  background: var(--color-bg-muted);
}

.map-controls__button:disabled {
  color: var(--color-text-disabled);
  cursor: not-allowed;
}

.map-panel__note {
  position: absolute;
  bottom: 16px;
  left: 16px;
  z-index: 2;
  margin: 0;
  padding: 6px 12px;
  font-size: var(--font-size-xs);
  line-height: 1.5;
  color: var(--color-text-secondary);
  pointer-events: none;
  background: color-mix(in srgb, var(--color-bg-container) 82%, transparent);
  border-radius: var(--border-radius-sm);
}
</style>

<script setup lang="ts">
import type { CollabNode } from '@/features/gis-map/types/gis-map'
import { onMounted, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { mountMapScene } from '@/features/gis-map/utils/mount-map-scene'

const router = useRouter()
const mapRef = ref<HTMLDivElement | null>(null)
const region = ref<'weiyuan' | 'dafang'>('weiyuan')
const isFullscreen = ref(false)
const selectedNode = ref<CollabNode | null>(null)

let disposeMap: (() => void) | null = null

const TIER_LABEL: Record<number, string> = {
  0: '一级协作',
  1: '二级协作',
  2: '基层协作',
}

const TIER_LEGEND = ['一级协作', '二级协作', '基层协作']
const TIER_COLORS = ['#67e8f9', '#38bdf8', '#fbbf24']

const REGIONS: Array<{ value: 'weiyuan' | 'dafang'; label: string }> = [
  { value: 'weiyuan', label: '威远县' },
  { value: 'dafang', label: '大方县' },
]

function tierLabel(tier: number) {
  return TIER_LABEL[tier] ?? '协作节点'
}

function statusText(node: CollabNode) {
  if (node.tight) {
    return '负荷偏高'
  }
  if ((node.er ?? 0) > 0) {
    return '运行中'
  }
  return '暂无急诊'
}

function toggleFullscreen() {
  if (document.fullscreenElement) {
    void document.exitFullscreen()
  } else {
    void document.documentElement.requestFullscreen()
  }
}

function onFullscreenChange() {
  isFullscreen.value = Boolean(document.fullscreenElement)
}

function onNodeSelect(ev: Event) {
  selectedNode.value = (ev as CustomEvent<CollabNode | null>).detail
}

function switchRegion(value: 'weiyuan' | 'dafang') {
  if (value === region.value) {
    return
  }
  region.value = value
}

function goBack() {
  if (document.fullscreenElement) {
    void document.exitFullscreen()
  }
  void router.push({ name: 'dispatch-realtime' })
}

function mount() {
  if (!mapRef.value) {
    return
  }
  disposeMap?.()
  disposeMap = mountMapScene(mapRef.value, { themeId: 'cyber', region: region.value })
}

onMounted(() => {
  document.addEventListener('fullscreenchange', onFullscreenChange)
  window.addEventListener('hx-map-node-select', onNodeSelect)
  mount()
  // 点击入口进入时自动全屏；若无用户手势则静默失败，仍可手动点「全屏」
  if (!document.fullscreenElement) {
    void document.documentElement.requestFullscreen().catch(() => {})
  }
})

onUnmounted(() => {
  document.removeEventListener('fullscreenchange', onFullscreenChange)
  window.removeEventListener('hx-map-node-select', onNodeSelect)
  if (document.fullscreenElement) {
    void document.exitFullscreen()
  }
  disposeMap?.()
  disposeMap = null
})

watch(region, () => {
  selectedNode.value = null
  mount()
})
</script>

<template>
  <div class="gis-page">
    <div ref="mapRef" class="gis-map" />

    <header class="gis-header">
      <div class="gis-header__title">
        <p class="gis-header__kicker">SMART COUNTY · DIGITAL TWIN</p>
        <h1>智慧城市 3D 态势</h1>
      </div>
      <div class="gis-header__actions">
        <div class="gis-region-bar" role="group" aria-label="切换地图">
          <button
            v-for="r in REGIONS"
            :key="r.value"
            type="button"
            class="gis-region-btn"
            :class="{ 'is-active': region === r.value }"
            :aria-pressed="region === r.value"
            @click="switchRegion(r.value)"
          >
            {{ r.label }}
          </button>
        </div>
        <button type="button" class="gis-link" @click="toggleFullscreen">
          {{ isFullscreen ? '退出全屏' : '全屏' }}
        </button>
        <button type="button" class="gis-link" @click="goBack">返回指挥中枢</button>
      </div>
    </header>

    <div v-if="selectedNode" class="gis-node-panel">
      <div class="gis-node-panel__head">
        <h2>{{ selectedNode.name }}</h2>
        <button
          type="button"
          class="gis-node-panel__close"
          aria-label="关闭"
          @click="selectedNode = null"
        >
          ×
        </button>
      </div>
      <dl class="gis-node-panel__list">
        <div class="gis-node-row">
          <dt>协作层级</dt>
          <dd>{{ tierLabel(selectedNode.tier) }}</dd>
        </div>
        <div class="gis-node-row">
          <dt>急诊（当前）</dt>
          <dd>{{ selectedNode.er ?? '—' }} 例</dd>
        </div>
        <div class="gis-node-row">
          <dt>空余床位</dt>
          <dd>{{ selectedNode.bedsFree ?? '—' }} 张</dd>
        </div>
        <div class="gis-node-row">
          <dt>运行状态</dt>
          <dd>{{ statusText(selectedNode) }}</dd>
        </div>
        <div class="gis-node-row">
          <dt>经纬度</dt>
          <dd>{{ selectedNode.lng.toFixed(3) }}, {{ selectedNode.lat.toFixed(3) }}</dd>
        </div>
      </dl>
    </div>

    <div class="gis-legend">
      <span v-for="(label, i) in TIER_LEGEND" :key="label" class="gis-legend__item">
        <i :style="{ background: TIER_COLORS[i] }" />
        {{ label }}
      </span>
    </div>

    <p class="gis-note">点击节点查看详情 · 3D 态势为本地演示数据，不用于导航</p>
  </div>
</template>

<style scoped lang="scss">
.gis-page {
  position: fixed;
  inset: 0;
  overflow: hidden;
  background: linear-gradient(180deg, #0d2a55 0%, #0a1e40 55%, #071428 100%);
}

.gis-map {
  position: absolute;
  inset: 0;
}

.gis-header {
  position: absolute;
  top: 0;
  right: 0;
  left: 0;
  z-index: 10;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: var(--spacing-lg);
  padding: 18px 24px 30px;
  background: linear-gradient(180deg, rgba(13, 37, 71, 0.9), rgba(13, 37, 71, 0));
  pointer-events: none;
}

.gis-header__title {
  .gis-header__kicker {
    margin: 0 0 4px;
    font-size: 11px;
    letter-spacing: 0.18em;
    color: #67e8f9;
  }

  h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 600;
    color: #f0f9ff;
    text-shadow: 0 0 24px rgba(34, 211, 238, 0.35);
  }
}

.gis-header__actions {
  display: flex;
  align-items: center;
  gap: 14px;
  pointer-events: auto;
}

.gis-region-bar {
  display: flex;
  overflow: hidden;
  background: rgba(8, 25, 45, 0.7);
  border: 1px solid rgba(125, 211, 252, 0.35);
  border-radius: 6px;
}

.gis-region-btn {
  padding: 6px 14px;
  font-size: 13px;
  color: #94a3b8;
  cursor: pointer;
  background: transparent;
  border: 0;

  & + .gis-region-btn {
    border-left: 1px solid rgba(125, 211, 252, 0.25);
  }

  &.is-active {
    color: #f0f9ff;
    background: rgba(14, 165, 233, 0.28);
  }
}

.gis-link {
  padding: 6px 12px;
  font-size: 13px;
  color: #7dd3fc;
  cursor: pointer;
  background: transparent;
  border: 1px solid rgba(125, 211, 252, 0.35);
  border-radius: 6px;

  &:hover {
    background: rgba(14, 165, 233, 0.15);
  }
}

.gis-node-panel {
  position: absolute;
  top: 110px;
  right: 24px;
  z-index: 10;
  width: 280px;
  background: rgba(8, 25, 45, 0.88);
  border: 1px solid rgba(103, 232, 249, 0.35);
  border-radius: 10px;
  backdrop-filter: blur(12px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);

  &__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid rgba(103, 232, 249, 0.2);

    h2 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: #f0f9ff;
    }
  }

  &__close {
    padding: 0 4px;
    font-size: 18px;
    line-height: 1;
    color: #94a3b8;
    cursor: pointer;
    background: transparent;
    border: 0;

    &:hover {
      color: #f0f9ff;
    }
  }

  &__list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 12px 16px;
    margin: 0;
  }
}

.gis-node-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;

  dt {
    color: #94a3b8;
  }

  dd {
    margin: 0;
    color: #e2e8f0;
    font-variant-numeric: tabular-nums;
  }
}

.gis-legend {
  position: absolute;
  bottom: 22px;
  left: 24px;
  z-index: 5;
  display: flex;
  gap: 16px;
  padding: 8px 14px;
  background: rgba(8, 25, 45, 0.7);
  border: 1px solid rgba(103, 232, 249, 0.25);
  border-radius: 8px;
  backdrop-filter: blur(8px);

  &__item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #cbd5e1;

    i {
      width: 8px;
      height: 8px;
      border-radius: 50%;
    }
  }
}

.gis-note {
  position: absolute;
  right: 24px;
  bottom: 22px;
  z-index: 5;
  margin: 0;
  padding: 6px 12px;
  font-size: 12px;
  color: #94a3b8;
  background: rgba(8, 25, 45, 0.55);
  border-radius: 6px;
}
</style>

<style>
.gis-map-label-layer {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.gis-map-label {
  padding: 2px 6px;
  font-size: 11px;
  line-height: 1.35;
  white-space: nowrap;
  background: rgba(2, 8, 24, 0.72);
  border: 1px solid rgba(103, 232, 249, 0.45);
  border-radius: 4px;
  backdrop-filter: blur(6px);
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.65);
  transform: translate(-4px, -50%);
}
</style>

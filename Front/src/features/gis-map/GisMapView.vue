<script setup lang="ts">
import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type { EventRow } from '@/features/emergency-dispatch/event-list/types/event'
import type { DispatchScreenEvent } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import type { CollabNode } from '@/features/gis-map/types/gis-map'
import type { BedOverview } from '@/shared/api/bed-overview-api'
import type { GrassrootsMonitorOverview } from '@/shared/api/grassroots-monitor-api'
import type { IcuBedRow } from '@/shared/api/icu-api'
import type { WarningLedgerRow } from '@/shared/api/warning-overview-api'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { usePolling } from '@/composables/usePolling'
import CenterMetricsBar from '@/features/gis-map/components/CenterMetricsBar.vue'
import MonitorCurrentPanel from '@/features/gis-map/components/MonitorCurrentPanel.vue'
import MonitorEventFeed from '@/features/gis-map/components/MonitorEventFeed.vue'
import MonitorVehiclePanel from '@/features/gis-map/components/MonitorVehiclePanel.vue'
import { mountMapScene } from '@/features/gis-map/utils/mount-map-scene'
import { fetchAmbulanceList } from '@/shared/api/ambulance-api'
import { fetchBedOverview } from '@/shared/api/bed-overview-api'
import { fetchEventList } from '@/shared/api/event-list-api'
import { fetchGrassrootsMonitor } from '@/shared/api/grassroots-monitor-api'
import { fetchIcuBeds } from '@/shared/api/icu-api'
import { fetchDispatchScreen } from '@/shared/api/realtime-dispatch-api'
import { fetchWarningLedger } from '@/shared/api/warning-overview-api'
import { formatDate } from '@/utils/format-date'

const router = useRouter()
const mapRef = ref<HTMLDivElement | null>(null)
const region = ref<'weiyuan' | 'dafang'>('weiyuan')
const selectedNode = ref<CollabNode | null>(null)

let disposeMap: (() => void) | null = null
let clockTimer: number | null = null

const now = ref(formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss'))

const TIER_LABEL: Record<number, string> = {
  0: '一级协作',
  1: '二级协作',
  2: '基层协作',
}

const TIER_LEGEND = ['一级协作', '二级协作', '基层协作']
const TIER_COLORS = ['#26d7ff', '#0085ed', '#ffaf55']

const REGIONS: Array<{ value: 'weiyuan' | 'dafang'; label: string }> = [
  { value: 'weiyuan', label: '威远县' },
  { value: 'dafang', label: '大方县' },
]

const WARNING_STATUS_LABEL: Record<string, string> = {
  pending: '待处理',
  processing: '处理中',
  closed: '已闭环',
  escalated: '已升级',
  ignored: '已忽略',
}

// 监控大屏数据（复用各板块页面的数据源）
const ambulances = ref<AmbulanceRow[]>([])
const dispatchEvents = ref<DispatchScreenEvent[]>([])
const events = ref<EventRow[]>([])
const bedOverview = ref<BedOverview | null>(null)
const icuBeds = ref<IcuBedRow[]>([])
const warnings = ref<WarningLedgerRow[]>([])
const grassroots = ref<GrassrootsMonitorOverview | null>(null)

usePolling(
  async (signal) => {
    const [ambulanceList, screen, eventList, beds, icu, warningRows, overview] = await Promise.all([
      fetchAmbulanceList(),
      fetchDispatchScreen(),
      fetchEventList(),
      fetchBedOverview(),
      fetchIcuBeds(),
      fetchWarningLedger(),
      fetchGrassrootsMonitor(),
    ])
    if (signal.aborted) {
      return
    }
    ambulances.value = ambulanceList
    dispatchEvents.value = screen.inTransitEvents
    events.value = eventList
    bedOverview.value = beds
    icuBeds.value = icu
    warnings.value = warningRows
    grassroots.value = overview
  },
  { interval: 5000 },
)

const centerMetrics = computed(() => {
  const stats = bedOverview.value?.stats
  return [
    { label: '协作机构', value: grassroots.value?.stats.institutionCount ?? '—' },
    { label: '住院病人数', value: stats?.occupied ?? '—' },
    { label: '医生护士数', value: '—' },
    { label: '剩余床位数', value: stats?.available ?? '—' },
    { label: '床位总数', value: stats?.total ?? '—' },
    {
      label: '床位使用率',
      value: stats ? `${Math.round(stats.occupancyRate * 100)}%` : '—',
    },
  ]
})

const currentMetrics = computed(() => {
  const stats = bedOverview.value?.stats
  const icuPatients = icuBeds.value.filter((bed) => bed.patientName).length
  const icuEmpty = icuBeds.value.filter((bed) => bed.status === 'EMPTY').length
  return [
    { label: '急诊病人', value: stats?.occupied ?? '—' },
    { label: '急诊床位', value: stats ? `${stats.total} / 余 ${stats.available}` : '—' },
    { label: '重症病人', value: icuPatients },
    { label: '重症床位', value: `${icuBeds.value.length} / 余 ${icuEmpty}` },
  ]
})

const kpiEmergency = computed(() => events.value.length || '—')
const kpiClosed = computed(
  () => events.value.filter((event) => event.status === 'closed').length || '—',
)

const dispatchFeed = computed(() =>
  dispatchEvents.value.map((event) => ({
    key: event.eventId,
    time: formatDate(event.lastLocatedAt, 'HH:mm'),
    text: [
      '120信息同步',
      event.address ?? '',
      event.patientName ? `患者：${event.patientName}` : '',
    ]
      .filter(Boolean)
      .join('，'),
  })),
)

const warningFeed = computed(() =>
  warnings.value.map((item) => ({
    key: item.id,
    text: `${item.patientName} · ${item.indicator}（${WARNING_STATUS_LABEL[item.status] ?? item.status}）`,
  })),
)

const criticalFeed = computed(() =>
  icuBeds.value
    .filter((bed) => bed.status === 'CRITICAL' || bed.status === 'ATTENTION')
    .map((bed) => ({
      key: bed.id,
      text: `${bed.patientName || '未占用'} · ${bed.diagnosis}`,
    })),
)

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
  window.addEventListener('hx-map-node-select', onNodeSelect)
  mount()
  clockTimer = window.setInterval(() => {
    now.value = formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss')
  }, 1000)
  // 点击入口进入时自动全屏；若无用户手势则静默失败
  if (!document.fullscreenElement) {
    void document.documentElement.requestFullscreen().catch(() => {})
  }
})

onUnmounted(() => {
  window.removeEventListener('hx-map-node-select', onNodeSelect)
  if (clockTimer !== null) {
    window.clearInterval(clockTimer)
    clockTimer = null
  }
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

    <i class="gis-corner gis-corner--tl" />
    <i class="gis-corner gis-corner--tr" />
    <i class="gis-corner gis-corner--bl" />
    <i class="gis-corner gis-corner--br" />

    <div class="gis-map-status">
      <span>{{ region === 'weiyuan' ? '威远县' : '大方县' }} · 数字孪生态势</span>
      <em>{{ now }}</em>
    </div>

    <header class="gis-header">
      <div class="gis-header__title">
        <p class="gis-header__kicker">HUAXI EMERGENCY · COMMAND CENTER</p>
        <h1>智慧急救监控大屏</h1>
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
        <button type="button" class="gis-link" @click="goBack">返回指挥中枢</button>
      </div>
    </header>

    <div class="gis-center-metrics">
      <CenterMetricsBar :items="centerMetrics" />
    </div>

    <aside class="gis-left-col">
      <MonitorVehiclePanel :vehicles="ambulances" />
      <MonitorCurrentPanel :items="currentMetrics" />
    </aside>

    <aside class="gis-right-col">
      <MonitorEventFeed
        title="今日急救调度事件"
        :items="dispatchFeed"
        empty-text="暂无进行中的调度事件"
      />
      <MonitorEventFeed
        title="24小时院内评分预警"
        :items="warningFeed"
        empty-text="暂无 24 小时内评分预警"
      />
      <MonitorEventFeed
        title="24小时县域智慧重症事件"
        :items="criticalFeed"
        empty-text="暂无县域重症事件"
      />
    </aside>

    <div class="gis-map-kpi gis-map-kpi--left">
      <strong>{{ kpiEmergency }}</strong>
      <span>今日急诊数</span>
    </div>
    <div class="gis-map-kpi gis-map-kpi--right">
      <strong>{{ kpiClosed }}</strong>
      <span>今日结案数</span>
    </div>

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
  </div>
</template>

<style scoped lang="scss">
.gis-page {
  position: fixed;
  inset: 0;
  overflow: hidden;
  background:
    radial-gradient(1200px 900px at 50% 42%, rgba(245, 158, 11, 0.13), transparent 75%), #e2e5ea;
}

.gis-map {
  position: absolute;
  top: 72px;
  right: 392px;
  bottom: 12px;
  left: 392px;
  overflow: hidden;
  background: #eef0f3;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.gis-header {
  position: absolute;
  top: 0;
  right: 0;
  left: 0;
  z-index: 10;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-lg);
  padding: 12px 20px;
  background: transparent;
  pointer-events: none;
}

.gis-header__title {
  .gis-header__kicker {
    margin: 0 0 2px;
    font-size: 10px;
    letter-spacing: 0.16em;
    color: #64748b;
  }

  h1 {
    margin: 0;
    font-size: 20px;
    font-weight: 600;
    color: #1e293b;
  }
}

.gis-header__actions {
  display: flex;
  align-items: center;
  gap: 12px;
  pointer-events: auto;
}

.gis-region-bar {
  display: flex;
  overflow: hidden;
  background: #eef0f3;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
}

.gis-region-btn {
  padding: 6px 14px;
  font-size: 13px;
  color: #64748b;
  cursor: pointer;
  background: transparent;
  border: 0;

  & + .gis-region-btn {
    border-left: 1px solid #e2e8f0;
  }

  &.is-active {
    color: #059669;
    background: #d1fae5;
  }
}

.gis-link {
  padding: 6px 12px;
  font-size: 13px;
  color: #059669;
  cursor: pointer;
  background: #eef0f3;
  border: 1px solid #e2e8f0;
  border-radius: 6px;

  &:hover {
    background: #e5e8ec;
  }
}

.gis-center-metrics {
  position: absolute;
  top: 72px;
  right: 392px;
  left: 392px;
  z-index: 6;
}

.gis-left-col {
  position: absolute;
  top: 72px;
  bottom: 12px;
  left: 20px;
  z-index: 6;
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: 360px;
  overflow-y: auto;
}

.gis-right-col {
  position: absolute;
  top: 72px;
  right: 20px;
  bottom: 12px;
  z-index: 6;
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: 360px;
  overflow-y: auto;
}

.gis-map-kpi {
  position: absolute;
  top: 150px;
  z-index: 6;
  display: flex;
  flex-direction: column;
  align-items: center;
  min-width: 96px;
  padding: 12px 16px;
  background: #eef0f3;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);

  strong {
    font-size: 26px;
    font-weight: 600;
    line-height: 1.1;
    color: #059669;
    font-variant-numeric: tabular-nums;
  }

  span {
    font-size: 11px;
    color: #64748b;
  }

  &--left {
    left: 392px;
  }

  &--right {
    right: 392px;
  }
}

.gis-node-panel {
  position: absolute;
  top: 176px;
  left: 50%;
  z-index: 12;
  width: 280px;
  transform: translateX(-50%);
  background: #eef0f3;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1);

  &__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid #eef2f7;

    h2 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: #1e293b;
    }
  }

  &__close {
    padding: 0 4px;
    font-size: 18px;
    line-height: 1;
    color: #64748b;
    cursor: pointer;
    background: transparent;
    border: 0;

    &:hover {
      color: #1e293b;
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
    color: #64748b;
  }

  dd {
    margin: 0;
    color: #1e293b;
    font-variant-numeric: tabular-nums;
  }
}

.gis-legend {
  position: absolute;
  bottom: 28px;
  left: 408px;
  z-index: 6;
  display: flex;
  gap: 16px;
  padding: 8px 14px;
  background: #eef0f3;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);

  &__item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #475569;

    i {
      width: 8px;
      height: 8px;
      border-radius: 50%;
    }
  }
}

.gis-corner {
  position: absolute;
  z-index: 7;
  width: 16px;
  height: 16px;
  pointer-events: none;
  border-color: #059669;
  border-style: solid;

  &--tl {
    top: 71px;
    left: 391px;
    border-width: 2px 0 0 2px;
    border-top-left-radius: 8px;
  }

  &--tr {
    top: 71px;
    right: 391px;
    border-width: 2px 2px 0 0;
    border-top-right-radius: 8px;
  }

  &--bl {
    bottom: 11px;
    left: 391px;
    border-width: 0 0 2px 2px;
    border-bottom-left-radius: 8px;
  }

  &--br {
    right: 391px;
    bottom: 11px;
    border-width: 0 2px 2px 0;
    border-bottom-right-radius: 8px;
  }
}

.gis-map-status {
  position: absolute;
  right: 408px;
  bottom: 28px;
  z-index: 7;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 12px;
  font-size: 12px;
  background: rgba(238, 240, 243, 0.94);
  border: 1px solid #e2e8f0;
  border-radius: 6px;

  span {
    color: #475569;
  }

  em {
    font-style: normal;
    color: #059669;
    font-variant-numeric: tabular-nums;
  }
}
</style>

<style>
.gis-page {
  --gis-bg-mid: #e5e8ec;
  --gis-panel: #eef0f3;
  --gis-cyan: #059669;
  --gis-teal: #0d9488;
  --gis-muted: #64748b;
  --gis-line: #e2e8f0;
  --gis-text: #1e293b;
}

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
  background: rgba(238, 240, 243, 0.94);
  border: 1px solid rgba(37, 99, 235, 0.35);
  border-radius: 4px;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
  transform: translate(-4px, -50%);
}

.gis-map-zoom {
  position: absolute;
  right: 14px;
  bottom: 14px;
  z-index: 6;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: rgba(238, 240, 243, 0.94);
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
}

.gis-map-zoom button {
  width: 34px;
  height: 34px;
  font-size: 18px;
  line-height: 1;
  color: #1e293b;
  cursor: pointer;
  background: transparent;
  border: 0;
}

.gis-map-zoom button + button {
  border-top: 1px solid #e2e8f0;
}

.gis-map-zoom button:hover {
  background: #e5e8ec;
}
</style>

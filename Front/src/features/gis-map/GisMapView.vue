<script setup lang="ts">
import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type { EventRow } from '@/features/emergency-dispatch/event-list/types/event'
import type { DispatchScreenEvent, DispatchTask } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import type { SituationCategory } from '@/features/gis-map/components/MonitorCurrentPanel.vue'
import type { FeedDetail } from '@/features/gis-map/components/MonitorEventFeed.vue'
import type { CollabNode } from '@/features/gis-map/types/gis-map'
import type { BedOverview } from '@/shared/api/bed-overview-api'
import type { ConsultationListItem } from '@/shared/api/consultation-api'
import type { GrassrootsMonitorOverview } from '@/shared/api/grassroots-monitor-api'
import type { IcuBedRow } from '@/shared/api/icu-api'
import type { ScreenOverview } from '@/shared/api/screen-api'
import type { WarningLedgerRow } from '@/shared/api/warning-overview-api'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { usePolling } from '@/composables/usePolling'
import CenterMetricsBar from '@/features/gis-map/components/CenterMetricsBar.vue'
import GisBedResourcePanel from '@/features/gis-map/components/GisBedResourcePanel.vue'
import GisGrassrootsPanel from '@/features/gis-map/components/GisGrassrootsPanel.vue'
import MonitorCurrentPanel from '@/features/gis-map/components/MonitorCurrentPanel.vue'
import MonitorEventFeed from '@/features/gis-map/components/MonitorEventFeed.vue'
import MonitorVehiclePanel from '@/features/gis-map/components/MonitorVehiclePanel.vue'
import ScreenOverviewPanel from '@/features/gis-map/components/ScreenOverviewPanel.vue'
import { mountMapScene } from '@/features/gis-map/utils/mount-map-scene'
import { toAmbulanceStatusFromScreenEvent } from '@/features/gis-map/utils/screen-status'
import { fetchAmbulanceList } from '@/shared/api/ambulance-api'
import { fetchBedOverview } from '@/shared/api/bed-overview-api'
import { fetchConsultationList } from '@/shared/api/consultation-api'
import { fetchEventList } from '@/shared/api/event-list-api'
import { fetchGrassrootsMonitor } from '@/shared/api/grassroots-monitor-api'
import { fetchIcuBeds } from '@/shared/api/icu-api'
import { fetchDispatchScreen } from '@/shared/api/realtime-dispatch-api'
import { fetchScreenOverviewApi } from '@/shared/api/screen-api'
import { fetchWarningLedgerRows } from '@/shared/api/warning-overview-api'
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
const dispatchTasks = ref<DispatchTask[]>([])
const events = ref<EventRow[]>([])
const bedOverview = ref<BedOverview | null>(null)
const icuBeds = ref<IcuBedRow[]>([])
const warnings = ref<WarningLedgerRow[]>([])
const grassroots = ref<GrassrootsMonitorOverview | null>(null)
// 新增：监控大屏聚合快照（运行统计 / 在岗医护 / 节点负荷 / 高优先级告警）
const screenOverview = ref<ScreenOverview | null>(null)
const nodeNames = ref<Record<string, string>>({})
// 远程会诊列表（用于「当前情况」面板的会诊状态统计）
const consultations = ref<ConsultationListItem[]>([])

usePolling(
  async (signal) => {
    const [
      ambulanceList,
      eventList,
      beds,
      icu,
      warningRows,
      overview,
      screen,
      consults,
      dispatchScreen,
    ] = await Promise.all([
      fetchAmbulanceList(),
      fetchEventList(),
      fetchBedOverview(),
      fetchIcuBeds(),
      fetchWarningLedgerRows(),
      fetchGrassrootsMonitor(),
      fetchScreenOverviewApi(),
      fetchConsultationList({ pageNum: 1, pageSize: 100, scope: 'ALL' }).then((p) => p.list),
      fetchDispatchScreen(),
    ])
    if (signal.aborted) {
      return
    }
    ambulances.value = ambulanceList
    dispatchEvents.value = dispatchScreen.inTransitEvents
    dispatchTasks.value = dispatchScreen.inTransitEvents.map((event): DispatchTask => ({
      id: Number(event.eventId) || 0,
      taskNo: event.eventNo,
      hospitalName: '',
      crewNames: [],
      chiefComplaint: event.patientName ? `患者 ${event.patientName}` : '待补充',
      address: event.address ?? '',
      occurredAt: event.lastLocatedAt ?? event.eventId,
      status: toAmbulanceStatusFromScreenEvent(event.status),
      source: 'external',
      vehicleId: 0,
      plateNo: event.plateNo ?? '',
    }))
    events.value = eventList
    bedOverview.value = beds
    icuBeds.value = icu
    warnings.value = warningRows
    grassroots.value = overview
    screenOverview.value = screen
    consultations.value = consults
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

const icuPatientCount = computed(() => icuBeds.value.filter((bed) => bed.patientName).length)

/** 远程会诊状态统计（使用列表接口新枚举：WAITING / IN_PROGRESS / FINISHED） */
const consultationChips = computed<SituationCategory[]>(() => {
  const rows = consultations.value
  const countBy = (statuses: string[]) =>
    rows.filter((row) => statuses.includes(row.status)).length
  return [
    { label: '待会诊', value: countBy(['WAITING']), tone: 'warn' },
    { label: '会诊中', value: countBy(['IN_PROGRESS']), tone: 'accent' },
    { label: '已会诊', value: countBy(['FINISHED']), tone: 'ok' },
  ]
})

/** 情况类别（危重/关注/稳定）——取自基层远程监护病情统计 */
const situationCategories = computed(() => {
  const stats = grassroots.value?.stats
  if (!stats) {
    return []
  }
  return [
    { label: '危重', value: stats.criticalCount, tone: 'danger' as const },
    { label: '关注', value: stats.attentionCount, tone: 'warn' as const },
    { label: '稳定', value: stats.stableCount, tone: 'ok' as const },
  ]
})

/** 在岗医护展示文案（D1 口径：医生 / 护士） */
const staffOnDutyText = computed(() => {
  const staff = screenOverview.value?.staffOnDuty
  return staff ? `${staff.doctors} 医 / ${staff.nurses} 护` : '—'
})

const currentMetrics = computed(() => {
  const stats = bedOverview.value?.stats
  const icuEmpty = icuBeds.value.filter((bed) => bed.status === 'EMPTY').length
  return [
    { label: '急诊病人', value: stats?.occupied ?? '—' },
    { label: '急诊床位', value: stats ? `${stats.total} / 余 ${stats.available}` : '—' },
    { label: '重症病人', value: icuPatientCount.value },
    { label: '重症床位', value: `${icuBeds.value.length} / 余 ${icuEmpty}` },
    { label: '维护中床位', value: stats?.maintenance ?? '—' },
    { label: '在岗医护', value: staffOnDutyText.value },
  ]
})

const kpiEmergency = computed(() => events.value.length || '—')
const kpiClosed = computed(
  () => events.value.filter((event) => event.status === 'closed').length || '—',
)

const dispatchFeed = computed(() =>
  dispatchTasks.value.map((task) => ({
    key: task.id,
    time: formatDate(task.occurredAt, 'HH:mm'),
    date: task.occurredAt,
    text: `${task.source === 'external' ? '120信息同步' : '现场信息登记'}，${task.address}，主诉：${task.chiefComplaint}`,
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

// ── 放大态详情数据（与各面板实际功能一一对应）────────────────────────
const dispatchDetail = computed<FeedDetail>(() => ({
  summary: [
    { label: '调度任务', value: dispatchFeed.value.length },
    { label: '数据来源', value: '调度快照 + 急救事件' },
    { label: '刷新周期', value: '5 秒轮询' },
    { label: '最近同步', value: now.value },
  ],
  principle:
    '通过 usePolling 每 5 秒并发拉取实时调度快照与急救事件列表，按所选日期过滤 occurredAt 后以时间轴滚动展示；事件来源含 120 信息同步（external）与现场信息登记（internal）两类。',
  params: [
    {
      name: '刷新间隔',
      range: '5000ms（固定）',
      desc: 'usePolling 并发拉取 8 个数据源，含调度快照与事件列表',
    },
    {
      name: '时间筛选',
      range: '年/月/日 三级联动',
      desc: '默认当日；切换年月后日期自动收敛到当月最后一天',
    },
    {
      name: '事件来源',
      range: 'external | internal',
      desc: 'external=120 信息同步，internal=现场信息登记',
    },
  ],
  guide: [
    '点击右上角 ⤢ 按钮放大并固定至页面中心，再次点击还原',
    '顶部 年/月/日 选择器可筛选指定日期的调度事件',
    '放大态下点击「查看详情」跳转实时调度指挥页，点击「关闭」退出聚焦',
  ],
  notices: [
    '大屏模式下不弹窗，全部信息在面板内展示',
    '滚动列表悬停可暂停，便于阅读具体条目',
    '数据当前来自 Mock 演示源，接入后端后无需改动组件',
  ],
  changes: [
    { time: '2026-11-04', text: '调度任务 Mock 加量至 10 条，支持信息流自动上滚' },
    { time: '2026-11-04', text: '新增 年/月/日 三级时间筛选，默认展示当日事件' },
    { time: '2026-11-04', text: '新增右上角缩放按钮与放大详情视图' },
  ],
}))

const warningDetail = computed<FeedDetail>(() => ({
  summary: [
    { label: '预警记录', value: warningFeed.value.length },
    { label: '数据来源', value: '预警台账' },
    { label: '刷新周期', value: '5 秒轮询' },
    { label: '最近同步', value: now.value },
  ],
  principle:
    '每 5 秒拉取预警台账，展示近 24 小时内患者姓名、监测指标与处置状态；状态流转为 待处理 → 处理中 → 已闭环，异常路径可升级或忽略。',
  params: [
    {
      name: '处置状态',
      range: 'pending | processing | closed | escalated | ignored',
      desc: '待处理 / 处理中 / 已闭环 / 已升级 / 已忽略',
    },
    {
      name: '刷新间隔',
      range: '5000ms（固定）',
      desc: '与预警台账接口保持一致，随轮询自动更新',
    },
    {
      name: '记录字段',
      range: 'patientName + indicator',
      desc: '按「患者 · 指标（状态）」格式渲染',
    },
  ],
  guide: [
    '点击右上角 ⤢ 按钮放大查看完整预警明细，再次点击还原',
    '放大态下点击「查看详情」跳转实时调度指挥页处理预警',
    '点击「关闭」退出聚焦，返回滚动列表',
  ],
  notices: [
    '本面板仅展示，不支持在屏上直接处置预警',
    '已闭环（closed）记录保留 24 小时后从列表移除',
    '数据当前来自 Mock 演示源，接入后端后自动替换',
  ],
  changes: [
    { time: '2026-11-04', text: '预警台账 Mock 扩充覆盖全部处置状态' },
    { time: '2026-11-04', text: '新增右上角缩放按钮与放大详情视图' },
  ],
}))

const criticalDetail = computed<FeedDetail>(() => ({
  summary: [
    { label: '在管重症', value: criticalFeed.value.length },
    { label: 'ICU 总床位', value: icuBeds.value.length },
    { label: '刷新周期', value: '5 秒轮询' },
    { label: '最近同步', value: now.value },
  ],
  principle:
    '每 5 秒拉取 ICU 床位列表，筛选出 CRITICAL（危重）与 ATTENTION（关注）两类在管床位，展示患者与诊断信息；与「当前情况」面板的重症统计同源。',
  params: [
    {
      name: '床位状态',
      range: 'CRITICAL | ATTENTION | STABLE | EMPTY',
      desc: '本面板仅展示 CRITICAL 与 ATTENTION 两类在管床位',
    },
    {
      name: '刷新间隔',
      range: '5000ms（固定）',
      desc: '随 ICU 床位接口轮询自动更新',
    },
    {
      name: '记录字段',
      range: 'patientName + diagnosis',
      desc: '未占用床位显示「未占用」占位',
    },
  ],
  guide: [
    '点击右上角 ⤢ 按钮放大查看重症明细，再次点击还原',
    '放大态下点击「查看详情」跳转实时调度指挥页',
    '点击「关闭」退出聚焦，返回滚动列表',
  ],
  notices: [
    '危重（CRITICAL）事件建议优先处置',
    '在管重症数与「当前情况」面板重症病人指标同源一致',
    '数据当前来自 Mock 演示源，接入后端后自动替换',
  ],
  changes: [
    { time: '2026-11-04', text: 'ICU 床位 Mock 扩至 12 张，覆盖危重/关注/稳定/空床四态' },
    { time: '2026-11-04', text: '新增右上角缩放按钮与放大详情视图' },
  ],
}))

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

/** 板块缩放：点击板块右上角按钮，放大并固定在页面中心；再次点击还原 */
let focusedBoard: HTMLElement | null = null
let focusHost: HTMLElement | null = null

function focusBoard(panel: HTMLElement) {
  if (focusedBoard === panel) {
    return
  }
  clearBoardFocus()
  focusedBoard = panel
  // 聚焦期间放开栏容器裁切，否则面板位移出栏区域会被 overflow 裁掉（看似被地图遮盖）
  focusHost = panel.closest('.gis-left-col, .gis-right-col')
  focusHost?.classList.add('board-focus-host')
  const rect = panel.getBoundingClientRect()
  const margin = 16
  // 目标：整个页面（视口）中心，水平 + 垂直双向位移
  let dx = window.innerWidth / 2 - (rect.left + rect.width / 2)
  let dy = window.innerHeight / 2 - (rect.top + rect.height / 2)
  // 夹取位移，保证聚焦后的面板仍完整可见
  dx = Math.min(Math.max(dx, margin - rect.right), window.innerWidth - margin - rect.left)
  dy = Math.min(Math.max(dy, margin - rect.top), window.innerHeight - margin - rect.bottom)
  panel.style.setProperty('--board-shift-x', `${Math.round(dx)}px`)
  panel.style.setProperty('--board-shift-y', `${Math.round(dy)}px`)
  panel.classList.add('is-board-focus')
}

function clearBoardFocus() {
  if (focusedBoard) {
    focusedBoard.classList.remove('is-board-focus')
    focusedBoard.style.removeProperty('--board-shift-x')
    focusedBoard.style.removeProperty('--board-shift-y')
    focusedBoard = null
  }
  if (focusHost) {
    focusHost.classList.remove('board-focus-host')
    focusHost = null
  }
}

/** 板块操作按钮（事件委托）：zoom 放大/还原、查看详情、关闭 */
function onBoardClick(event: MouseEvent) {
  const btn = (event.target as HTMLElement).closest<HTMLElement>('[data-board-action]')
  if (!btn) {
    return
  }
  const action = btn.dataset.boardAction
  if (action === 'zoom') {
    const panel = btn.closest('.feed-panel')
    if (panel instanceof HTMLElement) {
      if (panel.classList.contains('is-board-focus')) {
        clearBoardFocus()
      } else {
        focusBoard(panel)
      }
    }
  } else if (action === 'close') {
    clearBoardFocus()
  } else if (action === 'detail') {
    clearBoardFocus()
    void router.push({ name: 'dispatch-realtime' })
  }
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
  // 新增：加载协作节点主数据（名称映射），供实时运行总览展示节点负荷
  void fetchCollabNodeNames()
})

/** 读取 gis-collab.json 节点主数据，构建 nodeId → name 映射（静态资源，plain fetch）。 */
async function fetchCollabNodeNames() {
  try {
    const response = await fetch('/gis-collab.json', { cache: 'no-store' })
    if (!response.ok) {
      return
    }
    const pack = (await response.json()) as Record<
      string,
      { nodes: Array<Pick<CollabNode, 'id' | 'name'>> }
    >
    const names: Record<string, string> = {}
    for (const regionPack of Object.values(pack)) {
      for (const node of regionPack.nodes ?? []) {
        names[node.id] = node.name
      }
    }
    nodeNames.value = names
  } catch (error) {
    console.warn('[gis] 协作节点主数据加载失败', error)
  }
}

onUnmounted(() => {
  window.removeEventListener('hx-map-node-select', onNodeSelect)
  clearBoardFocus()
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
      <MonitorCurrentPanel
        :items="currentMetrics"
        :categories="situationCategories"
        :consultations="consultationChips"
      />
    </aside>

    <aside class="gis-right-col" @click="onBoardClick">
      <MonitorEventFeed
        title="今日急救调度事件"
        :items="dispatchFeed"
        empty-text="暂无进行中的调度事件"
        enable-filter
        :detail="dispatchDetail"
      />
      <MonitorEventFeed
        title="24小时院内评分预警"
        :items="warningFeed"
        empty-text="暂无 24 小时内评分预警"
        :detail="warningDetail"
      />
      <MonitorEventFeed
        title="24小时县域智慧重症事件"
        :items="criticalFeed"
        empty-text="暂无县域重症事件"
        :detail="criticalDetail"
      />
      <ScreenOverviewPanel
        :overview="screenOverview"
        :node-names="nodeNames"
        :node-id-prefix="region === 'weiyuan' ? 'wy-' : 'df-'"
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

    <!-- 新增：地图画布下部数据带（原空白区域），展示床位/重症与基层监护数据 -->
    <div class="gis-map-data-bar">
      <GisBedResourcePanel
        :stats="bedOverview?.stats ?? null"
        :icu-patients="icuPatientCount"
        :icu-total="icuBeds.length"
      />
      <GisGrassrootsPanel :stats="grassroots?.stats ?? null" />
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
  /* 流式宽度令牌：侧栏随视口按比例伸缩，边缘 = 侧栏 + 32px 留白 */
  --gis-side-w: clamp(240px, 18.5vw, 400px);
  --gis-edge: calc(var(--gis-side-w) + 32px);
  position: fixed;
  inset: 0;
  overflow: hidden;
  background:
    radial-gradient(1100px 720px at 50% -8%, rgba(5, 150, 105, 0.08), transparent 65%),
    radial-gradient(900px 620px at 88% 108%, rgba(37, 99, 235, 0.1), transparent 70%),
    radial-gradient(760px 540px at 6% 102%, rgba(13, 148, 136, 0.06), transparent 70%),
    linear-gradient(180deg, #eef1f6 0%, #e6ebf2 52%, #e8edf4 100%);

  /* 全屏网格纹理：为浅色底增加层次感 */
  &::before {
    position: absolute;
    inset: 0;
    z-index: 5;
    content: '';
    pointer-events: none;
    background-image:
      linear-gradient(rgba(71, 85, 105, 0.07) 1px, transparent 1px),
      linear-gradient(90deg, rgba(71, 85, 105, 0.07) 1px, transparent 1px);
    background-size: 56px 56px;
    -webkit-mask-image: radial-gradient(1300px 850px at 50% 45%, #000 30%, transparent 85%);
    mask-image: radial-gradient(1300px 850px at 50% 45%, #000 30%, transparent 85%);
  }
}

.gis-map {
  position: absolute;
  top: 72px;
  right: var(--gis-edge);
  bottom: 12px;
  left: var(--gis-edge);
  overflow: hidden;
  background: linear-gradient(180deg, #f2f5f9, #e9edf3);
  border: 1px solid #d7dfec;
  border-radius: 10px;
  box-shadow:
    inset 0 0 60px rgba(255, 255, 255, 0.65),
    0 8px 24px rgba(15, 23, 42, 0.08);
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
  background: linear-gradient(180deg, rgba(238, 241, 246, 0.9), rgba(238, 241, 246, 0));
  pointer-events: none;
}

.gis-header__title {
  .gis-header__kicker {
    margin: 0 0 3px;
    font-size: var(--gis-fs-kicker);
    font-weight: 600;
    letter-spacing: 0.22em;
    color: var(--gis-bright);
  }

  h1 {
    margin: 0;
    font-size: var(--gis-fs-h1);
    font-weight: 700;
    letter-spacing: 0.04em;
    color: #0f172a;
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
  gap: 2px;
  padding: 2px;
  background: rgba(255, 255, 255, 0.82);
  border: 1px solid var(--gis-line);
  border-radius: 8px;
  backdrop-filter: blur(8px);
}

.gis-region-btn {
  padding: 6px 16px;
  font-size: var(--gis-fs-ui);
  color: var(--gis-muted);
  cursor: pointer;
  background: transparent;
  border: 0;
  border-radius: 6px;
  transition:
    color 0.25s,
    background-color 0.25s,
    box-shadow 0.25s;

  &:hover {
    color: var(--gis-text);
    background: rgba(5, 150, 105, 0.08);
  }

  &.is-active {
    font-weight: 600;
    color: #ffffff;
    background: linear-gradient(180deg, #10b981, #047857);
    box-shadow: 0 2px 10px rgba(5, 150, 105, 0.35);

    &:hover {
      background: linear-gradient(180deg, #10b981, #047857);
    }
  }
}

.gis-link {
  padding: 7px 14px;
  font-size: var(--gis-fs-ui);
  color: var(--gis-bright);
  cursor: pointer;
  background: rgba(255, 255, 255, 0.82);
  border: 1px solid var(--gis-line);
  border-radius: 8px;
  backdrop-filter: blur(8px);
  transition:
    color 0.25s,
    border-color 0.25s,
    box-shadow 0.25s;

  &:hover {
    border-color: rgba(5, 150, 105, 0.45);
    box-shadow: 0 2px 12px rgba(5, 150, 105, 0.16);
  }
}

.gis-center-metrics {
  position: absolute;
  top: 72px;
  right: var(--gis-edge);
  left: var(--gis-edge);
  z-index: 6;
  animation: gis-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both;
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
  width: var(--gis-side-w);
  overflow-y: auto;
  animation: gis-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.18s both;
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
  width: var(--gis-side-w);
  overflow-y: auto;
  animation: gis-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.26s both;
}

/* 板块聚焦期间：放开栏容器裁切，让位移出栏的面板完整浮于地图之上 */
.gis-right-col.board-focus-host,
.gis-left-col.board-focus-host {
  overflow: visible;
}

/* 侧栏：滚动条整体隐藏，滚动仍可用滚轮/触控板 */
.gis-left-col,
.gis-right-col {
  scrollbar-width: none;

  &::-webkit-scrollbar {
    display: none;
  }

  :deep(.m-panel) {
    background: var(--gis-panel);
    border: 1px solid var(--gis-line);
    border-radius: 10px;
    backdrop-filter: blur(var(--gis-panel-blur));
    box-shadow: var(--gis-glow);
    /* 板块聚焦位移（页面中心，水平+垂直）/缩放由 JS 设置变量驱动，0.28s 平滑过渡（≤300ms） */
    transform: translate(var(--board-shift-x, 0px), var(--board-shift-y, 0px))
      scale(var(--board-scale, 1));
    will-change: transform;
    transition:
      border-color 0.3s,
      box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1),
      transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);

    &:hover {
      border-color: rgba(5, 150, 105, 0.45);
      box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
    }

    /* 悬停聚焦态：显著放大 + 深阴影 + 描边强化视觉焦点，其余板块不受影响 */
    &.is-board-focus {
      z-index: 30;
      --board-scale: 1.25;
      border-color: rgba(5, 150, 105, 0.55);
      box-shadow:
        0 24px 64px rgba(2, 8, 20, 0.5),
        0 0 0 1px rgba(5, 150, 105, 0.22);
    }
  }
}

@media (prefers-reduced-motion: reduce) {
  .gis-left-col :deep(.m-panel),
  .gis-right-col :deep(.m-panel) {
    /* 仅关闭过渡：聚焦位移/缩放改为瞬时生效，避免动画干扰前庭敏感用户 */
    transition: none;
  }
}

.gis-map-kpi {
  position: absolute;
  top: 150px;
  z-index: 6;
  display: flex;
  flex-direction: column;
  align-items: center;
  min-width: 104px;
  padding: 14px 18px;
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 10px;
  backdrop-filter: blur(var(--gis-panel-blur));
  box-shadow: var(--gis-glow);
  animation: gis-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.34s both;

  /* 顶部流光强调线 */
  &::before {
    position: absolute;
    top: 0;
    left: 50%;
    width: 42px;
    height: 2px;
    content: '';
    background: linear-gradient(90deg, transparent, var(--gis-cyan), transparent);
    transform: translateX(-50%);
  }

  strong {
    font-size: var(--gis-fs-kpi);
    font-weight: 700;
    line-height: 1.1;
    color: var(--gis-bright);
    font-variant-numeric: tabular-nums;
  }

  span {
    margin-top: 2px;
    font-size: var(--gis-fs-kpi-label);
    letter-spacing: 0.08em;
    color: var(--gis-muted);
  }

  &--left {
    left: var(--gis-edge);
  }

  &--right {
    right: var(--gis-edge);
  }
}

.gis-node-panel {
  position: absolute;
  top: 176px;
  left: 50%;
  z-index: 12;
  width: 300px;
  max-width: calc(100vw - 24px);
  background: var(--gis-panel);
  border: 1px solid rgba(5, 150, 105, 0.35);
  border-radius: 12px;
  backdrop-filter: blur(12px);
  box-shadow:
    0 12px 40px rgba(15, 23, 42, 0.14),
    0 2px 10px rgba(5, 150, 105, 0.08);
  transform: translateX(-50%);
  animation: gis-pop 0.32s cubic-bezier(0.22, 1, 0.36, 1) both;

  &__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid var(--gis-line);

    h2 {
      margin: 0;
      font-size: var(--gis-fs-panel-title);
      font-weight: 600;
      color: var(--gis-text);
    }
  }

  &__close {
    padding: 0 4px;
    font-size: 18px;
    line-height: 1;
    color: var(--gis-muted);
    cursor: pointer;
    background: transparent;
    border: 0;
    transition: color 0.25s;

    &:hover {
      color: var(--gis-bright);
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
  font-size: var(--gis-fs-ui);

  dt {
    color: var(--gis-muted);
  }

  dd {
    margin: 0;
    color: var(--gis-text);
    font-variant-numeric: tabular-nums;
  }
}

.gis-legend {
  position: absolute;
  bottom: 28px;
  left: calc(var(--gis-edge) + 16px);
  z-index: 6;
  display: flex;
  gap: 16px;
  padding: 8px 14px;
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 8px;
  backdrop-filter: blur(var(--gis-panel-blur));
  box-shadow: var(--gis-glow);
  animation: gis-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.4s both;

  &__item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: var(--gis-fs-chip-label);
    color: var(--gis-muted);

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
  border-color: var(--gis-cyan);
  border-style: solid;
  filter: drop-shadow(0 0 6px rgba(5, 150, 105, 0.45));

  &--tl {
    top: 71px;
    left: calc(var(--gis-edge) - 1px);
    border-width: 2px 0 0 2px;
    border-top-left-radius: 8px;
  }

  &--tr {
    top: 71px;
    right: calc(var(--gis-edge) - 1px);
    border-width: 2px 2px 0 0;
    border-top-right-radius: 8px;
  }

  &--bl {
    bottom: 11px;
    left: calc(var(--gis-edge) - 1px);
    border-width: 0 0 2px 2px;
    border-bottom-left-radius: 8px;
  }

  &--br {
    right: calc(var(--gis-edge) - 1px);
    bottom: 11px;
    border-width: 0 2px 2px 0;
    border-bottom-right-radius: 8px;
  }
}

/* 地图画布下部数据带：利用原空白区域展示床位/重症与基层监护数据
   （右端避开右下角缩放按钮，left/right 与图例、状态条同侧对齐） */
.gis-map-data-bar {
  position: absolute;
  right: calc(var(--gis-edge) + 80px);
  bottom: 72px;
  left: calc(var(--gis-edge) + 16px);
  z-index: 6;
  display: flex;
  gap: 12px;
  pointer-events: none;
  animation: gis-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.46s both;

  & > * {
    flex: 1;
    min-width: 0;
    pointer-events: auto;
  }
}

.gis-map-status {
  position: absolute;
  right: calc(var(--gis-edge) + 16px);
  bottom: 28px;
  z-index: 7;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 12px;
  font-size: var(--gis-fs-chip-label);
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 8px;
  backdrop-filter: blur(var(--gis-panel-blur));
  box-shadow: var(--gis-glow);
  animation: gis-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.4s both;

  span {
    color: var(--gis-muted);
  }

  em {
    font-style: normal;
    color: var(--gis-bright);
    font-variant-numeric: tabular-nums;
  }
}

/* ---- 动效 ---- */
@keyframes gis-rise {
  from {
    opacity: 0;
    transform: translateY(14px);
  }

  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes gis-pop {
  from {
    opacity: 0;
    transform: translateX(-50%) translateY(-10px) scale(0.96);
  }

  to {
    opacity: 1;
    transform: translateX(-50%) translateY(0) scale(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .gis-page,
  .gis-page *,
  .gis-page *::before {
    animation-duration: 0.01ms !important;
    animation-delay: 0s !important;
    transition-duration: 0.01ms !important;
  }
}

/* ---- 响应式适配 ----
   桌面/大屏（>1180px）：侧栏与地图边缘由 --gis-side-w/--gis-edge 流式令牌驱动，
   字号由 --gis-fs-* clamp 令牌驱动，随视口连续缩放、无跳变； */
@media (max-width: 1180px) {
  .gis-map-data-bar {
    display: none;
  }

  .gis-center-metrics :deep(.center-metrics) {
    grid-template-columns: repeat(3, 1fr);
  }
}

/* 平板/移动（≤640px）：切换为纵向流式堆叠布局，页面可滚动 */
@media (max-width: 640px) {
  .gis-page {
    position: absolute;
    inset: auto 0;
    overflow: visible;
    min-height: 100dvh;
    padding-bottom: 16px;
  }

  .gis-header {
    padding: 10px 14px;
  }

  .gis-map {
    position: relative;
    top: auto;
    right: auto;
    bottom: auto;
    left: auto;
    height: 46vh;
    margin: 60px 14px 0;
  }

  .gis-corner {
    display: none;
  }

  .gis-map-kpi {
    display: none;
  }

  .gis-center-metrics {
    position: relative;
    top: auto;
    margin: 12px 14px 0;
  }

  .gis-left-col,
  .gis-right-col {
    position: relative;
    top: auto;
    right: auto;
    bottom: auto;
    left: auto;
    width: auto;
    margin: 12px 14px 0;
    overflow: visible;
  }

  .gis-legend {
    position: relative;
    bottom: auto;
    left: auto;
    flex-wrap: wrap;
    gap: 8px 12px;
    margin: 10px 14px 0;
  }

  .gis-map-status {
    position: relative;
    right: auto;
    bottom: auto;
    justify-content: space-between;
    margin: 10px 14px 0;
  }

  .gis-node-panel {
    top: 96px;
  }
}

/* 小屏手机（≤400px）：中部指标两列排布 */
@media (max-width: 400px) {
  .gis-center-metrics :deep(.center-metrics) {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>

<style>
.gis-page {
  --gis-bg-mid: #e3e8f0;
  --gis-panel: rgba(255, 255, 255, 0.88);
  --gis-cyan: #059669;
  --gis-teal: #0d9488;
  --gis-muted: #475569;
  --gis-line: #dfe5ee;
  --gis-text: #1e293b;
  --gis-panel-blur: 8px;
  --gis-bright: #047857;
  --gis-danger: #dc2626;
  --gis-warn: #b45309;
  --gis-ok: #047857;
  --gis-glow: 0 2px 10px rgba(15, 23, 42, 0.08);
  /* 流式字号令牌：随视口平滑缩放（320px~2560px），clamp 限幅防两端溢出/过小 */
  --gis-fs-h1: clamp(16px, 0.68vw + 9px, 28px);
  --gis-fs-kicker: clamp(9px, 0.1vw + 8px, 12px);
  --gis-fs-ui: clamp(12px, 0.15vw + 10px, 16px);
  --gis-fs-kpi: clamp(22px, 0.94vw + 12px, 42px);
  --gis-fs-kpi-label: clamp(10px, 0.1vw + 9px, 13px);
  --gis-fs-panel-title: clamp(13px, 0.2vw + 10.5px, 17px);
  --gis-fs-num: clamp(13px, 0.25vw + 10px, 19px);
  --gis-fs-chip-label: clamp(9px, 0.1vw + 8px, 12px);
  /* 基准字号：子组件内 em 均相对此值流式缩放 */
  font-size: var(--gis-fs-ui);
}

.gis-map-label-layer {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.gis-map-label {
  padding: 2px 8px;
  font-size: var(--gis-fs-chip-label);
  line-height: 1.35;
  white-space: nowrap;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(37, 99, 235, 0.35);
  border-radius: 4px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.1);
  backdrop-filter: blur(6px);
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
  background: rgba(255, 255, 255, 0.88);
  border: 1px solid var(--gis-line);
  border-radius: 8px;
  backdrop-filter: blur(8px);
  box-shadow: var(--gis-glow);
}

.gis-map-zoom button {
  width: 34px;
  height: 34px;
  font-size: clamp(15px, 0.2vw + 13px, 20px);
  line-height: 1;
  color: var(--gis-bright);
  cursor: pointer;
  background: transparent;
  border: 0;
  transition: background-color 0.25s;
}

.gis-map-zoom button + button {
  border-top: 1px solid var(--gis-line);
}

.gis-map-zoom button:hover {
  background: rgba(5, 150, 105, 0.1);
}

/* 大屏数据卡片（GisBedResourcePanel / GisGrassrootsPanel 共用，全局类） */
.gis-data-card {
  padding: 10px 14px 12px;
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 10px;
  backdrop-filter: blur(var(--gis-panel-blur));
  box-shadow: var(--gis-glow);
  transition:
    border-color 0.3s,
    box-shadow 0.3s;
}

.gis-data-card:hover {
  border-color: rgba(5, 150, 105, 0.45);
  box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
}

.gis-data-card__title {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0 0 6px;
  font-size: var(--gis-fs-chip-label);
  font-weight: 600;
  color: var(--gis-text);
}

.gis-data-card__title i {
  width: 3px;
  height: 12px;
  background: linear-gradient(180deg, var(--gis-cyan), var(--gis-teal));
  border-radius: 2px;
  box-shadow: 0 0 6px rgba(5, 150, 105, 0.35);
}

.gis-data-card__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 0;
}

.gis-data-card__chip {
  display: flex;
  flex-direction: column;
  align-items: center;
  min-width: 25%;
  padding: 2px 4px;
}

.gis-data-card__chip strong {
  font-size: var(--gis-fs-num);
  font-weight: 600;
  line-height: 1.2;
  color: var(--gis-text);
  font-variant-numeric: tabular-nums;
}

.gis-data-card__chip span {
  font-size: var(--gis-fs-chip-label);
  color: var(--gis-muted);
  white-space: nowrap;
}

.gis-data-card__chip.is-danger strong {
  color: var(--gis-danger);
}

.gis-data-card__chip.is-warn strong {
  color: var(--gis-warn);
}

.gis-data-card__chip.is-ok strong {
  color: var(--gis-ok);
}
</style>

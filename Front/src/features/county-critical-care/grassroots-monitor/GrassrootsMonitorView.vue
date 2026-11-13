<script setup lang="ts">
import type { ConsultationRequest } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type {
  GrassrootsMonitorOverview,
  RemoteInstitution,
  RemoteVitalRow,
  Severity,
} from '@/shared/api/grassroots-monitor-api'
import { Plus } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import AddMonitorDialog from '@/features/county-critical-care/grassroots-monitor/components/AddMonitorDialog.vue'
import RemoteVideoCard from '@/features/county-critical-care/grassroots-monitor/components/RemoteVideoCard.vue'
import {
  createMonitorConsultation,
  fetchGrassrootsMonitor,
  fetchMonitorConsultations,
  fetchMonitorJoinUrl,
  tickGrassrootsSnapshot,
} from '@/shared/api/grassroots-monitor-api'
import { showActionError } from '@/utils/request'

type ScopeKey = 'HX' | 'NJ1' | 'WY' | 'MULTI'

const SCOPE_TABS: Array<{ key: ScopeKey; label: string }> = [
  { key: 'HX', label: '华西医院' },
  { key: 'NJ1', label: '内江一院' },
  { key: 'WY', label: '威远县医院' },
  { key: 'MULTI', label: '多院远程监护' },
]

type FilterKey = 'ALL' | Severity

const FILTER_TABS: Array<{ key: FilterKey; label: string }> = [
  { key: 'ALL', label: '全部' },
  { key: 'STABLE', label: '平稳' },
  { key: 'ATTENTION', label: '关注' },
  { key: 'CRITICAL', label: '危重' },
]

const overview = ref<GrassrootsMonitorOverview>({
  institutions: [],
  vitals: [],
  stats: {
    institutionCount: 0,
    online: 0,
    feedCount: 0,
    criticalCount: 0,
    attentionCount: 0,
    stableCount: 0,
  },
})
const monitorSessions = ref<ConsultationRequest[]>([])
const loading = ref(false)
const scopeKey = ref<ScopeKey>('MULTI')
const selectedInstId = ref<string | null>(null)
const filterKey = ref<FilterKey>('ALL')
/** 视频墙整体收起状态（收起后仅保留标题栏） */
const wallCollapsed = ref(false)
/** 增加监护弹窗：从机构卡片进入时预选该机构 */
const addMonitorVisible = ref(false)
const addMonitorOrgName = ref('')
let tickTimer: ReturnType<typeof setInterval> | null = null

async function loadOverview() {
  loading.value = true
  try {
    const [overviewData, sessions] = await Promise.all([
      fetchGrassrootsMonitor(),
      fetchMonitorConsultations(),
    ])
    overview.value = overviewData
    overview.value.stats.feedCount = sessions.length
    monitorSessions.value = sessions
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

function startTick() {
  tickTimer = setInterval(async () => {
    try {
      const fresh = await tickGrassrootsSnapshot(overview.value.vitals)
      overview.value.vitals = fresh
    } catch {
      // 实时更新失败不影响页面展示
    }
  }, 5000)
}

function stopTick() {
  if (tickTimer) {
    clearInterval(tickTimer)
    tickTimer = null
  }
}

onMounted(() => {
  void loadOverview()
  startTick()
})

onBeforeUnmount(() => {
  stopTick()
})

/** 根据范围 tab 筛选机构 */
const scopedInstitutions = computed<RemoteInstitution[]>(() => {
  const all = overview.value.institutions
  switch (scopeKey.value) {
    case 'HX':
      return all.filter((i) => i.id === 'inst-hx')
    case 'NJ1':
      return all.filter((i) => i.id === 'inst-nj1')
    case 'WY':
      return all.filter((i) => i.id === 'inst-wy')
    case 'MULTI':
    default:
      return all
  }
})

/** 机构列表（用于左侧导航） */
const institutionList = computed(() => scopedInstitutions.value)

/** 根据选中机构和范围 tab 筛选视频会话（会诊接口驱动） */
const displayFeeds = computed<ConsultationRequest[]>(() => {
  if (selectedInstId.value) {
    const selected = institutionList.value.find((i) => i.id === selectedInstId.value)
    if (!selected) {
      return []
    }
    return monitorSessions.value.filter((f) => f.organizationName === selected.name)
  }
  // 默认显示左栏中乡镇卫生院的视频
  const townNames = institutionList.value
    .filter((i) => i.type === 'TOWN_HEALTH_CENTER')
    .map((i) => i.name)
  return monitorSessions.value.filter((f) => townNames.includes(f.organizationName))
})

/** 根据 severity 筛选 vitals */
const filteredVitals = computed<RemoteVitalRow[]>(() => {
  if (filterKey.value === 'ALL') {
    return overview.value.vitals
  }
  return overview.value.vitals.filter((v) => v.severity === filterKey.value)
})

function selectInstitution(inst: RemoteInstitution) {
  selectedInstId.value = selectedInstId.value === inst.id ? null : inst.id
}

function switchScope(scope: ScopeKey) {
  scopeKey.value = scope
  selectedInstId.value = null
}

/** 机构卡片入口：为该机构增加远程监护视频 */
function openAddMonitor(inst: RemoteInstitution) {
  addMonitorOrgName.value = inst.name
  addMonitorVisible.value = true
}

/** 获取入会链接（短时效现签）。 */
async function handleCardClick(feed: ConsultationRequest) {
  try {
    const joinUrl = await fetchMonitorJoinUrl(feed.id)
    await ElMessageBox.alert(
      `机构：${feed.organizationName}\n病房：${feed.roomName ?? '—'}\n患者：${feed.patientName}\n入会链接：${joinUrl}`,
      '远程视频详情',
      { confirmButtonText: '关闭', showCancelButton: false },
    )
  } catch (error) {
    showActionError(error)
  }
}

/** 发起远程监护会诊（bizCategory=MONITOR）。 */
async function handleStartConsultation(feed: ConsultationRequest) {
  try {
    await ElMessageBox.confirm(
      `确认为患者「${feed.patientName}」发起远程监护会诊？`,
      '发起远程会诊',
      { confirmButtonText: '发起', cancelButtonText: '取消', type: 'info' },
    )
  } catch {
    return
  }
  try {
    await createMonitorConsultation(feed)
    ElMessage.success(`已为患者 ${feed.patientName} 发起远程监护会诊`)
    monitorSessions.value = await fetchMonitorConsultations()
    overview.value.stats.feedCount = monitorSessions.value.length
  } catch (error) {
    showActionError(error)
  }
}

function handleAlert(feed: ConsultationRequest) {
  ElMessageBox.alert(
    `${feed.organizationName} · ${feed.roomName ?? '—'} · ${feed.patientName}\n点击后可呼叫本地医生、发起会诊或转诊流程。`,
    '本地告警触发',
    { confirmButtonText: '知道了', showCancelButton: false },
  )
}

function severityTagType(s: Severity): 'danger' | 'warning' | 'success' {
  if (s === 'CRITICAL') {
    return 'danger'
  }
  if (s === 'ATTENTION') {
    return 'warning'
  }
  return 'success'
}

function severityLabel(s: Severity): string {
  if (s === 'CRITICAL') {
    return '危重'
  }
  if (s === 'ATTENTION') {
    return '关注'
  }
  return '平稳'
}

function fmtVital(v: number | null, unit = ''): string {
  return v === null ? '—' : `${v}${unit}`
}
</script>

<template>
  <section v-loading="loading" class="feature-page grassroots-view">
    <!-- 顶部标题 + 医院范围切换 + 实时状态 -->
    <header class="gr-header">
      <h1 class="page-title">乡镇监护</h1>
      <div class="gr-header__right">
        <div class="gr-scopes">
          <button
            v-for="tab in SCOPE_TABS"
            :key="tab.key"
            type="button"
            class="gr-scope"
            :class="{ 'is-active': scopeKey === tab.key }"
            @click="switchScope(tab.key)"
          >
            {{ tab.label }}
          </button>
        </div>
        <span class="gr-live-dot" />
        <span>实时数据 · 每 5 秒刷新</span>
      </div>
    </header>

    <!-- 主体区域：左栏机构 + 右视频墙 -->
    <div class="gr-body">
      <!-- 左栏：机构列表 -->
      <aside class="gr-inst-list">
        <div class="gr-inst-list__title">机构列表</div>
        <button
          v-for="inst in institutionList"
          :key="inst.id"
          type="button"
          class="gr-inst"
          :class="{
            'is-active': selectedInstId === inst.id,
            'is-county': inst.type === 'HOSPITAL',
          }"
          @click="selectInstitution(inst)"
        >
          <span class="gr-inst__main">
            <span class="gr-inst__name">{{ inst.name }}</span>
            <span class="gr-inst__meta">
              <span
                class="gr-inst__dot"
                :class="{ 'is-online': inst.online, 'is-offline': !inst.online }"
              />
              {{ inst.online ? '在线' : '离线' }} · {{ inst.patientCount }} 床
            </span>
          </span>
          <span
            class="gr-inst__add"
            role="button"
            title="增加该机构的远程监护视频"
            @click.stop="openAddMonitor(inst)"
          >
            <el-icon><Plus /></el-icon>
          </span>
        </button>
        <div v-if="selectedInstId" class="gr-inst-hint">再次点击可取消筛选</div>
      </aside>

      <!-- 中央：视频墙（支持整体收起，卡片支持单个收起） -->
      <section class="gr-video-wall">
        <header class="gr-video-wall__head">
          <div class="gr-video-wall__title-wrap">
            <h2 class="gr-video-wall__title">远程视频墙</h2>
            <span class="gr-video-wall__count">共 {{ displayFeeds.length }} 路视频</span>
          </div>
          <el-button size="small" plain @click="wallCollapsed = !wallCollapsed">
            {{ wallCollapsed ? '展开视频墙' : '收起视频墙' }}
          </el-button>
        </header>

        <template v-if="!wallCollapsed">
          <div v-if="displayFeeds.length === 0" class="gr-empty">该机构暂无远程视频源</div>
          <div v-else class="gr-video-wall__grid">
            <RemoteVideoCard
              v-for="feed in displayFeeds"
              :key="feed.id"
              :session="feed"
              :institution-name="feed.organizationName"
              class="gr-video-wall__item"
              @click="handleCardClick"
              @start="handleStartConsultation"
              @alert="handleAlert"
            />
          </div>
        </template>

        <!-- 收起态：以紧凑列表展示视频墙信息，可查看入会链接 -->
        <el-table
          v-else
          :data="displayFeeds"
          size="small"
          class="gr-wall-table"
          empty-text="该机构暂无远程视频源"
        >
          <el-table-column prop="organizationName" label="机构" min-width="180" show-overflow-tooltip />
          <el-table-column prop="roomName" label="病房" min-width="110" show-overflow-tooltip />
          <el-table-column prop="patientName" label="患者" min-width="110" show-overflow-tooltip />
          <el-table-column label="状态" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="row.rtcStatus === 'ONLINE' ? 'success' : 'info'" size="small">
                {{ row.rtcStatus === 'ONLINE' ? '在线' : '离线' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="90" align="center">
            <template #default="{ row }">
              <el-button link type="primary" size="small" @click="handleCardClick(row)">
                查看详情
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </section>
    </div>

    <!-- 体征筛选 tab -->
    <div class="gr-filters">
      <button
        v-for="tab in FILTER_TABS"
        :key="tab.key"
        type="button"
        class="gr-filter"
        :class="{ 'is-active': filterKey === tab.key }"
        @click="filterKey = tab.key"
      >
        <span class="gr-filter__label">{{ tab.label }}</span>
        <span class="gr-filter__count">
          {{
            tab.key === 'ALL'
              ? overview.vitals.length
              : overview.vitals.filter((v) => v.severity === tab.key).length
          }}
        </span>
      </button>
    </div>

    <!-- 体征一览表 -->
    <section class="gr-table">
      <header class="gr-table__header">
        <h2>体征一览</h2>
        <span class="gr-table__hint">共 {{ filteredVitals.length }} 条监护来源</span>
      </header>
      <el-table :data="filteredVitals" stripe size="default">
        <el-table-column prop="source" label="来源" width="180" show-overflow-tooltip />
        <el-table-column prop="patientName" label="患者" width="160" show-overflow-tooltip />
        <el-table-column prop="diagnosis" label="诊断" min-width="200" show-overflow-tooltip />
        <el-table-column label="HR" width="80" align="center">
          <template #default="{ row }">{{ fmtVital(row.hr) }}</template>
        </el-table-column>
        <el-table-column label="SpO₂" width="80" align="center">
          <template #default="{ row }">{{ fmtVital(row.spo2, '%') }}</template>
        </el-table-column>
        <el-table-column label="RR" width="70" align="center">
          <template #default="{ row }">{{ fmtVital(row.rr) }}</template>
        </el-table-column>
        <el-table-column label="体温" width="80" align="center">
          <template #default="{ row }">{{ fmtVital(row.temp, '℃') }}</template>
        </el-table-column>
        <el-table-column label="血压" width="110" align="center">
          <template #default="{ row }">{{ row.nibp }}</template>
        </el-table-column>
        <el-table-column label="NEWS" width="80" align="center">
          <template #default="{ row }">
            <span
              class="gr-news"
              :class="{
                'gr-news--critical': row.news >= 7,
                'gr-news--attention': row.news >= 4 && row.news < 7,
              }"
            >
              {{ row.news }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="severityTagType(row.severity)" size="small">
              {{ severityLabel(row.severity) }}
            </el-tag>
          </template>
        </el-table-column>
      </el-table>
    </section>

    <!-- 增加监护弹窗：预选机构 -->
    <AddMonitorDialog v-model="addMonitorVisible" :preset-org-name="addMonitorOrgName" />
  </section>
</template>

<style scoped lang="scss">
.grassroots-view {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-xl);
}

/* --- 顶部标题 --- */
.gr-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: var(--spacing-md);

  &__right {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-md);
    flex-shrink: 0;
  }
}

.gr-live-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--el-color-primary);
  animation: gr-blink 1.4s ease-in-out infinite;
}

@keyframes gr-blink {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.3;
  }
}

/* --- 范围 tab --- */
.gr-scopes {
  display: flex;
  gap: var(--spacing-xs);
  padding: var(--spacing-xs);
  border-radius: var(--border-radius-base);
  background: var(--color-bg-container);
}

.gr-scope {
  padding: 6px 16px;
  border: none;
  border-radius: 16px;
  background: transparent;
  color: var(--el-text-color-regular);
  cursor: pointer;
  font-size: var(--font-size-sm);
  transition: background 0.15s;

  &:hover {
    background: var(--el-fill-color);
  }

  &.is-active {
    background: var(--el-color-primary);
    color: #fff;
  }
}

/* --- 主体区域 --- */
.gr-body {
  display: grid;
  grid-template-columns: 240px 1fr;
  align-items: start;
  gap: var(--spacing-md);
}

/* --- 左栏机构 --- */
.gr-inst-list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
  padding: var(--spacing-sm);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__title {
    padding-bottom: 8px;
    margin-bottom: 4px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
}

.gr-inst {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  width: 100%;
  padding: 8px 10px;
  border: 1px solid transparent;
  border-radius: 8px;
  background: transparent;
  text-align: left;
  cursor: pointer;
  transition:
    background 0.15s,
    border-color 0.15s;

  &:hover {
    background: var(--el-fill-color-lighter);
  }

  &.is-active {
    background: var(--el-color-primary-light-9);
    border-color: var(--el-color-primary);
  }

  &.is-county {
    .gr-inst__name::before {
      content: '🏥 ';
    }
  }

  &__main {
    display: flex;
    flex-direction: column;
    gap: 2px;
    flex: 1;
    min-width: 0;
  }

  &__name {
    font-size: var(--font-size-sm);
    font-weight: 500;
    color: var(--el-text-color-primary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__meta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;

    &.is-online {
      background: var(--el-color-success);
    }

    &.is-offline {
      background: var(--el-text-color-placeholder);
    }
  }

  /* 悬浮出现的「增加监护」入口 */
  &__add {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 24px;
    height: 24px;
    border-radius: 6px;
    color: var(--el-text-color-secondary);
    opacity: 0;
    transition:
      opacity 0.15s,
      background 0.15s,
      color 0.15s;

    &:hover {
      background: var(--el-color-primary);
      color: #fff;
    }
  }

  &:hover .gr-inst__add {
    opacity: 1;
  }
}

.gr-inst-hint {
  margin-top: 4px;
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
  text-align: center;
}

/* --- 视频墙 --- */
.gr-video-wall {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  padding: var(--spacing-sm) var(--spacing-md) var(--spacing-md);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);
  }

  &__title-wrap {
    display: flex;
    align-items: baseline;
    gap: var(--spacing-sm);
  }

  &__title {
    margin: 0;
    font-size: var(--font-size-base);
    font-weight: 600;
  }

  &__count {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: var(--spacing-sm);
  }

  &__item {
    min-width: 0;
  }
}

.gr-empty {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 200px;
  border-radius: var(--border-radius-base);
  border: 1px dashed var(--el-border-color);
  color: var(--el-text-color-secondary);
  font-size: var(--font-size-sm);
}

/* --- 筛选 tab --- */
.gr-filters {
  display: flex;
  gap: var(--spacing-xs);
  padding: var(--spacing-xs);
  border-radius: var(--border-radius-base);
  background: var(--color-bg-container);
}

.gr-filter {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border: none;
  border-radius: 16px;
  background: transparent;
  color: var(--el-text-color-regular);
  cursor: pointer;
  font-size: var(--font-size-sm);
  transition: background 0.15s;

  &:hover {
    background: var(--el-fill-color);
  }

  &.is-active {
    background: var(--el-color-primary);
    color: #fff;

    .gr-filter__count {
      background: rgb(255 255 255 / 28%);
      color: #fff;
    }
  }

  &__label {
    font-weight: 500;
  }

  &__count {
    min-width: 20px;
    padding: 0 6px;
    border-radius: 10px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-secondary);
    font-size: 11px;
    line-height: 18px;
    text-align: center;
  }
}

/* --- 体征表 --- */
.gr-table {
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  padding: var(--spacing-md) var(--spacing-lg);
  border: 1px solid var(--el-border-color-lighter);

  &__header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: var(--spacing-sm);

    h2 {
      margin: 0;
      font-size: var(--font-size-base);
      font-weight: 600;
    }
  }

  &__hint {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.gr-news {
  font-weight: 600;

  &--critical {
    color: var(--el-color-danger);
  }

  &--attention {
    color: var(--el-color-warning);
  }
}
</style>

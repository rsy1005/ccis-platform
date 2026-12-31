<script setup lang="ts">
import type {
  WarningActionKey,
  WarningDashboardData,
  WarningFilterState,
  WarningFunnelStep,
  WarningKpiItem,
  WarningLedgerDetail,
  WarningLedgerRow,
  WarningTrendPoint,
} from './types/warning-overview'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { usePagination } from '@/composables/usePagination'
import {
  fetchWarningDetail,
  fetchWarningFilterOptions,
  fetchWarningLedger,
  fetchWarningOverview,
  submitWarningAction,
} from '@/shared/api/warning-overview-api'
import ScreeningAnalysis from './components/ScreeningAnalysis.vue'
import ScreeningCoverage from './components/ScreeningCoverage.vue'
import TodayScreening from './components/TodayScreening.vue'
import WarningAgeChart from './components/WarningAgeChart.vue'
import WarningClosureFunnel from './components/WarningClosureFunnel.vue'
import WarningDeptRanking from './components/WarningDeptRanking.vue'
import WarningDetailDialog from './components/WarningDetailDialog.vue'
import WarningDisposalBoard from './components/WarningDisposalBoard.vue'
import WarningFilterBar from './components/WarningFilterBar.vue'
import WarningIndicatorMatrix from './components/WarningIndicatorMatrix.vue'
import WarningKpiCard from './components/WarningKpiCard.vue'
import WarningLedger from './components/WarningLedger.vue'
import WarningPanel from './components/WarningPanel.vue'
import WarningPatientDonut from './components/WarningPatientDonut.vue'
import WarningTrendChart from './components/WarningTrendChart.vue'

const router = useRouter()
const filter = ref<WarningFilterState>({ range: '30d', department: '', severity: '' })

const kpis = ref<WarningKpiItem[]>([])
const trend = ref<WarningTrendPoint[]>([])
const dashboard = ref<WarningDashboardData | null>(null)
const ledger = ref<WarningLedgerRow[]>([])
const funnel = ref<WarningFunnelStep[]>([])
const loading = ref(false)

/** 筛选栏选项（科室名单 + 等级选项），由 api 层提供 */
const departmentOptions = ref<readonly string[]>([])
const severityOptions = ref<readonly { value: string; label: string }[]>([])

/** 预警台账服务端分页 */
const ledgerPagination = usePagination({ pageSize: 5 })
const { pageNum: ledgerPage, pageSize: ledgerPageSize, total: ledgerTotal } = ledgerPagination
const ledgerLoading = ref(false)

/** 预警详情弹窗 */
const detailVisible = ref(false)
const detailLoading = ref(false)
const detail = ref<WarningLedgerDetail | null>(null)

/** 趋势图按时间范围截取 */
const trendPoints = computed(() =>
  filter.value.range === '7d' ? trend.value.slice(-7) : trend.value,
)

const rangeLabel = computed(() => (filter.value.range === '7d' ? '近 7 日' : '近 30 日'))

/** 科室排行按科室筛选 */
const rankingItems = computed(() => {
  const items = dashboard.value?.ranking ?? []
  const dept = filter.value.department
  return dept ? items.filter((item) => item.name === dept) : items
})

/** 处置闭环患者按科室、等级筛选 */
const disposalPatients = computed(() => {
  const patients = dashboard.value?.disposal.patients ?? []
  const { department, severity } = filter.value
  return patients.filter(
    (item) =>
      (!department || item.departmentName === department) &&
      (!severity || item.severity === severity),
  )
})

/** 阶段计数跟随筛选结果 */
const disposalStages = computed(() => {
  const stages = dashboard.value?.disposal.stages ?? []
  return stages.map((stage) => ({
    ...stage,
    count: disposalPatients.value.filter((item) => item.stage === stage.key).length,
  }))
})

/** 打开科室监控定位到对应科室 */
function openDepartment(key: string) {
  void router.push({ path: '/warning/departments', hash: `#dept-${key}` })
}

/** 打开患者详情 */
function openPatient(patientId: number) {
  void router.push(`/patients/${patientId}`)
}

/** 前往预警消息 */
function goMessages() {
  void router.push({ path: '/warning/messages', query: { category: 'warning' } })
}

/** 前往床位全景 */
function goBeds() {
  void router.push('/beds')
}

/** 打开预警详情弹窗，详情单独请求，不复用列表字段 */
async function openWarningDetail(row: WarningLedgerRow) {
  detailVisible.value = true
  detailLoading.value = true
  detail.value = null
  try {
    detail.value = await fetchWarningDetail(row.id)
  } finally {
    detailLoading.value = false
  }
}

/** 处置动作：以动作返回结果回写台账行，弹窗打开时同步刷新详情 */
async function handleWarningAction(payload: { id: string; action: WarningActionKey }) {
  try {
    const result = await submitWarningAction(payload.id, payload.action)
    const row = ledger.value.find((item) => item.id === result.id)
    if (row) {
      row.status = result.status
      row.handledAt = result.handledAt
      row.owner = result.owner
    }
    if (detail.value?.id === result.id) {
      detail.value = await fetchWarningDetail(result.id)
    }
    ElMessage.success(`${result.actionLabel}成功`)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '操作失败')
  }
}

/** 台账单独请求，筛选条件随请求参数下发，分页由服务端返回 */
async function loadLedger() {
  ledgerLoading.value = true
  try {
    const result = await fetchWarningLedger({
      pageNum: ledgerPage.value,
      pageSize: ledgerPageSize.value,
      department: filter.value.department,
      severity: filter.value.severity,
    })
    ledger.value = result.list
    ledgerTotal.value = result.total
  } finally {
    ledgerLoading.value = false
  }
}

/** 翻页只重拉台账 */
function handleLedgerPageChange(page: number) {
  ledgerPagination.onPageChange(page)
  void loadLedger()
}

/** 筛选变化时回到第一页并重新拉取台账 */
function handleFilterChange() {
  ledgerPagination.resetPage()
  void loadData()
  void loadLedger()
}

async function loadData() {
  loading.value = true
  try {
    const packageData = await fetchWarningOverview(filter.value)
    dashboard.value = packageData.dashboard
    kpis.value = packageData.kpis
    trend.value = packageData.trend
    funnel.value = packageData.funnel
  } finally {
    loading.value = false
  }
}

/** 筛选栏选项单独请求，科室名单在真实模式下来自后端 */
async function loadFilterOptions() {
  const options = await fetchWarningFilterOptions()
  departmentOptions.value = options.departments
  severityOptions.value = options.severity
}

onMounted(() => {
  void loadFilterOptions()
  void loadData()
  void loadLedger()
})
</script>

<template>
  <section v-loading="loading" class="feature-page warning-overview">
    <header class="warning-overview__header">
      <h1 class="page-title warning-overview__title">预警总览</h1>
      <WarningFilterBar
        v-model="filter"
        :department-options="departmentOptions"
        :severity-options="severityOptions"
        :loading="loading"
        @change="handleFilterChange"
      />
    </header>

    <WarningKpiCard :items="kpis" />

    <div class="warning-overview__grid">
      <div class="warning-overview__col">
        <WarningPanel title="每日筛查覆盖">
          <template #extra>
            <span>{{ dashboard?.scope.updatedAt ?? '—' }} 更新</span>
          </template>
          <ScreeningCoverage
            v-if="dashboard"
            :data="dashboard.coverage"
            @department-click="openDepartment"
          />
          <el-skeleton v-else :rows="5" animated />
        </WarningPanel>

        <WarningPanel title="今日筛查">
          <template #extra>
            <span>院内 + 县域</span>
          </template>
          <TodayScreening :items="dashboard?.todayStats ?? []" />
        </WarningPanel>

        <WarningPanel title="科室预警排行">
          <template #extra>
            <span>{{ rankingItems.length }} 个科室</span>
          </template>
          <WarningDeptRanking :items="rankingItems" @department-click="openDepartment" />
        </WarningPanel>
      </div>

      <div class="warning-overview__col warning-overview__col--main">
        <WarningPanel title="每日筛查分析">
          <template #extra>
            <span>本地演示样本</span>
          </template>
          <ScreeningAnalysis :items="dashboard?.analysis ?? []" @messages-click="goMessages" />
        </WarningPanel>

        <WarningPanel title="高危预警处置闭环">
          <WarningDisposalBoard
            :stages="disposalStages"
            :patients="disposalPatients"
            @patient-click="openPatient"
            @department-click="openDepartment"
            @messages-click="goMessages"
          />
        </WarningPanel>

        <WarningPanel title="预警指标矩阵">
          <template #extra>
            <span>{{ dashboard?.matrix.dates.length ?? 0 }} 日</span>
          </template>
          <WarningIndicatorMatrix v-if="dashboard" :data="dashboard.matrix" />
          <el-skeleton v-else :rows="4" animated />
        </WarningPanel>
      </div>

      <div class="warning-overview__col">
        <WarningPanel title="近 30 日患者分析">
          <WarningPatientDonut v-if="dashboard" :data="dashboard.patientAnalysis" />
          <el-skeleton v-else :rows="4" animated />
        </WarningPanel>

        <WarningPanel title="危重患者年龄分布">
          <template #extra>
            <span>近 30 日</span>
          </template>
          <WarningAgeChart :buckets="dashboard?.ages ?? []" />
        </WarningPanel>

        <WarningPanel :title="`${rangeLabel}预警趋势`">
          <template #extra>
            <span>{{ trendPoints.length }} 个统计日</span>
          </template>
          <WarningTrendChart :points="trendPoints" />
        </WarningPanel>
      </div>
    </div>

    <div class="warning-overview__bottom">
      <WarningPanel title="今天预警台账">
        <template #extra>
          <span>共 {{ ledgerTotal }} 条 · 点击行查看详情</span>
        </template>
        <WarningLedger
          :rows="ledger"
          :loading="ledgerLoading"
          @row-click="openWarningDetail"
          @action="handleWarningAction"
        />
        <el-pagination
          v-if="ledgerTotal > ledgerPageSize"
          class="warning-overview__pager"
          small
          layout="prev, pager, next"
          :current-page="ledgerPage"
          :page-size="ledgerPageSize"
          :total="ledgerTotal"
          @current-change="handleLedgerPageChange"
        />
      </WarningPanel>

      <WarningPanel title="预警闭环漏斗">
        <template #extra>
          <span>近 30 日</span>
        </template>
        <WarningClosureFunnel :steps="funnel" />
      </WarningPanel>
    </div>

    <footer class="warning-overview__scope">
      <span class="warning-overview__scope-title">全域数据范围</span>
      <span class="warning-overview__scope-item">
        覆盖机构 <strong>{{ dashboard?.scope.organizations ?? 0 }}</strong> 家
      </span>
      <span class="warning-overview__scope-item">
        覆盖科室 <strong>{{ dashboard?.scope.departments ?? 0 }}</strong> 个
      </span>
      <span class="warning-overview__scope-item">
        监测床位 <strong>{{ dashboard?.scope.beds ?? 0 }}</strong> 张
      </span>
      <span class="warning-overview__scope-item is-muted">
        数据更新于 {{ dashboard?.scope.updatedAt ?? '—' }}
      </span>
      <el-button link type="primary" @click="goBeds">床位全景 →</el-button>
    </footer>

    <WarningDetailDialog
      v-model="detailVisible"
      :detail="detail"
      :loading="detailLoading"
      @action="handleWarningAction"
      @patient="openPatient"
      @department="openDepartment"
    />
  </section>
</template>

<style scoped lang="scss">
.warning-overview {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.warning-overview__header {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-lg);
  align-items: center;
  justify-content: space-between;
}

.warning-overview__title {
  margin: 0;
}

.warning-overview__grid {
  display: grid;
  grid-template-columns: minmax(0, 0.92fr) minmax(0, 1.28fr) minmax(0, 0.92fr);
  gap: var(--spacing-lg);
  align-items: start;
}

.warning-overview__col {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-width: 0;
}

.warning-overview__bottom {
  display: grid;
  grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr);
  gap: var(--spacing-lg);
  align-items: start;
}

.warning-overview__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: var(--spacing-md);
}

.warning-overview__scope {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-lg);
  align-items: center;
  padding: 10px var(--spacing-lg);
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.warning-overview__scope-title {
  color: var(--color-text);
  font-weight: 700;
}

.warning-overview__scope-item strong {
  color: var(--color-text);
  font-variant-numeric: tabular-nums;
}

.warning-overview__scope-item.is-muted {
  margin-left: auto;
  color: var(--color-text-placeholder);
}

@media (width <= 1320px) {
  .warning-overview__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .warning-overview__bottom {
    grid-template-columns: 1fr;
  }

  .warning-overview__col--main {
    grid-column: 1 / -1;
    order: -1;
  }
}

@media (width <= 900px) {
  .warning-overview__grid {
    grid-template-columns: 1fr;
  }

  .warning-overview__col--main {
    order: 0;
  }

  .warning-overview__scope-item.is-muted {
    margin-left: 0;
  }
}
</style>

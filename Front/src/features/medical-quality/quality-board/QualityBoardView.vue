<!-- 路由 /medical-quality · 质控整改看板主页面 · KPI 总览 + 来源/趋势图 + 整改问题列表与详情/新增弹窗，数据经 quality-board-api 获取 -->
<script setup lang="ts">
import type { QualityBoardData, QualityIssueFilter, QualityIssueRow } from './types/quality-board'
import { CircleCheck, DataAnalysis, Timer, WarningFilled } from '@element-plus/icons-vue'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { usePagination } from '@/composables/usePagination'
import { fetchQualityBoard, fetchQualityIssues } from '@/shared/api/quality-board-api'
import QualityIssueCreateDialog from './components/QualityIssueCreateDialog.vue'
import QualityIssueDetailDialog from './components/QualityIssueDetailDialog.vue'
import QualityIssueList from './components/QualityIssueList.vue'
import QualitySourceDonut from './components/QualitySourceDonut.vue'
import QualityTrendBars from './components/QualityTrendBars.vue'

const KPI_ICONS = {
  closedRate: CircleCheck,
  onTimeRate: Timer,
  foundCount: WarningFilled,
}

const router = useRouter()

const data = ref<QualityBoardData | null>(null)
const loading = ref(false)

const summary = computed(() => data.value?.summary ?? { total: 0, closed: 0, overdueOpen: 0 })
const kpis = computed(() => data.value?.kpis ?? [])
const sources = computed(() => data.value?.sources ?? [])
const trend = computed(() => data.value?.trend ?? [])
const periodLabel = computed(() => data.value?.periodLabel ?? '—')
const dataCutoffAt = computed(() => data.value?.dataCutoffAt ?? '—')

/** 整改问题列表服务端分页 */
const issues = ref<QualityIssueRow[]>([])
const issueLoading = ref(false)
const issueFilter = ref<QualityIssueFilter>({})
const pagination = usePagination({ pageSize: 5 })
const { pageNum, pageSize, total } = pagination

/** 整改详情与新增弹窗 */
const detailVisible = ref(false)
const createVisible = ref(false)
const activeIssueId = ref('')

async function loadBoard() {
  loading.value = true
  try {
    data.value = await fetchQualityBoard()
  } finally {
    loading.value = false
  }
}

/** 整改问题列表单独请求，筛选与分页均由服务端处理 */
async function loadIssues() {
  issueLoading.value = true
  try {
    const result = await fetchQualityIssues({
      pageNum: pageNum.value,
      pageSize: pageSize.value,
      ...issueFilter.value,
    })
    issues.value = result.list
    total.value = result.total
  } finally {
    issueLoading.value = false
  }
}

/** 筛选变化回到第一页重新请求 */
function handleIssueFilterChange(next: QualityIssueFilter) {
  issueFilter.value = next
  pagination.resetPage()
  void loadIssues()
}

function handleIssuePageChange(page: number) {
  pagination.onPageChange(page)
  void loadIssues()
}

function openIssueDetail(row: QualityIssueRow) {
  activeIssueId.value = row.id
  detailVisible.value = true
}

/** 整改动作会改变状态与超期数，概览与列表都需刷新 */
function handleIssueChanged() {
  void loadBoard()
  void loadIssues()
}

/** 新建后回到第一页，展示最新登记的问题 */
function handleIssueCreated() {
  pagination.resetPage()
  void loadBoard()
  void loadIssues()
}

function goReports() {
  detailVisible.value = false
  void router.push('/medical-quality/reports')
}

/** 规则预警来源的整改任务可前往消息中心查看关联提醒 */
function goRelatedWarnings() {
  detailVisible.value = false
  void router.push({ path: '/warning/messages', query: { category: 'warning' } })
}

onMounted(() => {
  void loadBoard()
  void loadIssues()
})
</script>

<template>
  <section v-loading="loading" class="board-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">质控整改看板</h1>
        <p class="page-head__subtitle">发现问题 → 整改派发 → 整改督导 → 统计复盘</p>
      </div>
      <el-button @click="goReports">
        <el-icon><DataAnalysis /></el-icon>
        业务统计报表
      </el-button>
    </header>

    <div class="kpi-grid">
      <article v-for="item in kpis" :key="item.key" class="kpi-card">
        <span class="kpi-card__icon">
          <el-icon><component :is="KPI_ICONS[item.key]" /></el-icon>
        </span>
        <div class="kpi-card__body">
          <p class="kpi-card__label">{{ item.label }}</p>
          <p class="kpi-card__value">
            {{ item.value }}<span class="kpi-card__suffix">{{ item.suffix }}</span>
          </p>
          <p class="kpi-card__hint">{{ item.hint }}</p>
        </div>
      </article>
    </div>

    <section class="panel summary-panel">
      <div class="panel__head">
        <h2 class="panel__title">整改任务总览</h2>
        <span class="summary-panel__badge">{{ periodLabel }}</span>
      </div>
      <p class="summary-panel__line">
        共 {{ summary.total }} 条质量问题，已销号 {{ summary.closed }} 条，当前超期未销号
        {{ summary.overdueOpen }} 条。
      </p>
      <p class="summary-panel__hint">
        超期为「未销号且已过整改期限」的实时计算结果，不作为状态保存。数据截取于
        {{ dataCutoffAt }}。
      </p>
    </section>

    <div class="chart-grid">
      <section class="panel">
        <h2 class="panel__title">问题来源分布</h2>
        <QualitySourceDonut :slices="sources" />
      </section>

      <section class="panel">
        <h2 class="panel__title">近 8 周发现与销号趋势</h2>
        <QualityTrendBars :points="trend" />
      </section>
    </div>

    <QualityIssueList
      :rows="issues"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      :loading="issueLoading"
      @create="createVisible = true"
      @detail="openIssueDetail"
      @change="handleIssueFilterChange"
      @page-change="handleIssuePageChange"
    />

    <QualityIssueDetailDialog
      v-model="detailVisible"
      :issue-id="activeIssueId"
      @changed="handleIssueChanged"
      @messages="goRelatedWarnings"
      @reports="goReports"
    />

    <QualityIssueCreateDialog v-model="createVisible" @created="handleIssueCreated" />
  </section>
</template>

<style scoped lang="scss">
.board-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: var(--color-text);
}

.page-head {
  display: flex;
  gap: 16px;
  align-items: center;
  justify-content: space-between;
}

.page-head__title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.3;
}

.page-head__subtitle {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin-top: 18px;
}

.kpi-card {
  display: flex;
  gap: 14px;
  align-items: center;
  padding: 18px 20px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.kpi-card__icon {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  color: var(--color-primary);
  font-size: 20px;
  background: var(--color-primary-soft);
  border-radius: 10px;
}

.kpi-card__body {
  min-width: 0;
}

.kpi-card__label {
  margin: 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.kpi-card__value {
  margin: 4px 0 0;
  color: var(--color-text);
  font-size: 26px;
  font-weight: 600;
  line-height: 1.1;
}

.kpi-card__suffix {
  margin-left: 2px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
  font-weight: 500;
}

.kpi-card__hint {
  margin: 6px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.panel {
  padding: 16px 18px 18px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel__head {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}

.panel__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0 0 12px;
  font-size: var(--font-size-base);
  font-weight: 600;
}

.panel__title::before {
  width: 3px;
  height: 14px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.summary-panel {
  margin-top: 16px;
}

.summary-panel__badge {
  margin-bottom: 12px;
  padding: 2px 8px;
  color: var(--color-primary);
  font-size: 11px;
  background: var(--color-primary-soft);
  border-radius: 4px;
}

.summary-panel__line {
  margin: 0;
  font-size: var(--font-size-sm);
}

.summary-panel__hint {
  margin: 8px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.chart-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.5fr);
  gap: 16px;
  margin-top: 16px;
}

.chart-grid > .panel {
  display: flex;
  flex-direction: column;
}

.chart-grid > .panel > :last-child {
  flex: 1;
}

@media (max-width: 1280px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .chart-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>

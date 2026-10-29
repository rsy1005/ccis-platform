<script setup lang="ts">
import type {
  QualityPeriod,
  QualityReportFilter,
  QualityReportRow,
  QualityStatisticsData,
} from './types/quality-statistics'
import { CircleCheck, Timer, WarningFilled } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { mockQualityStatistics } from '@/mocks/quality-statistics-mock'
import QualityStatusPie from './components/QualityStatusPie.vue'
import QualityTrendChart from './components/QualityTrendChart.vue'

const PERIOD_OPTIONS: QualityPeriod[] = ['日', '周', '月', '自定义']

const REPORT_FILTERS: QualityReportFilter[] = ['全部', '业务量', '时效', '病种', '机构', '质控']

const KPI_ICONS = {
  closedRate: CircleCheck,
  onTimeRate: Timer,
  weekFound: WarningFilled,
}

const router = useRouter()

const period = ref<QualityPeriod>('周')
const customRange = ref<[string, string] | null>(['2026/9/24', '2026/10/23'])
const reportFilter = ref<QualityReportFilter>('全部')
const data = ref<QualityStatisticsData | null>(null)
const loading = ref(false)

const kpis = computed(() => data.value?.kpis ?? [])
const statusSlices = computed(() => data.value?.statusSlices ?? [])
const trend = computed(() => data.value?.trend ?? [])
const reports = computed(() => data.value?.reports ?? [])

const periodLabel = computed(() => {
  if (period.value !== '自定义') {
    return data.value?.periodLabel ?? ''
  }
  if (!customRange.value) {
    return '自定义周期'
  }
  return `${customRange.value[0]} - ${customRange.value[1]}`
})

const periodTitle = computed(() => (period.value === '自定义' ? '自定义' : period.value))

const filteredReports = computed(() =>
  reports.value.filter(
    (row) => reportFilter.value === '全部' || row.category === reportFilter.value,
  ),
)

async function load() {
  loading.value = true
  try {
    data.value = await mockQualityStatistics(period.value)
  } finally {
    loading.value = false
  }
}

function exportLedger() {
  ElMessage.success('质控整改台账导出任务已创建，可在报表目录下载')
}

function exportReport(row: QualityReportRow, format: string) {
  if (row.pending) {
    ElMessage.warning(`「${row.name}」数据待接入，暂不能导出`)
    return
  }
  ElMessage.success(`正在导出「${row.name}」· ${format}`)
}

function goBoard() {
  void router.push('/medical-quality')
}

watch(period, () => {
  void load()
})

onMounted(() => {
  void load()
})
</script>

<template>
  <section v-loading="loading" class="quality-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">业务统计</h1>
        <p class="page-head__period">当前周期：{{ periodLabel }}</p>
      </div>
      <div class="page-head__actions">
        <el-button type="primary" @click="exportLedger">导出质控整改台账</el-button>
        <el-button @click="goBoard">质控看板</el-button>
      </div>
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

    <div class="chart-grid">
      <section class="panel">
        <h2 class="panel__title">问题状态分布</h2>
        <QualityStatusPie :slices="statusSlices" />
      </section>

      <section class="panel">
        <h2 class="panel__title">问题发现与销号走势 · {{ periodTitle }}</h2>
        <QualityTrendChart :points="trend" />
      </section>
    </div>

    <section class="panel period-panel">
      <h2 class="panel__title">统计周期</h2>
      <div class="period-panel__body">
        <el-radio-group v-model="period">
          <el-radio-button v-for="option in PERIOD_OPTIONS" :key="option" :value="option">
            {{ option }}
          </el-radio-button>
        </el-radio-group>

        <el-date-picker
          v-if="period === '自定义'"
          v-model="customRange"
          type="daterange"
          value-format="YYYY/MM/DD"
          range-separator="至"
          start-placeholder="开始日期"
          end-placeholder="结束日期"
          class="period-panel__picker"
        />
      </div>
    </section>

    <section class="panel report-panel">
      <div class="report-panel__head">
        <h2 class="panel__title">报表目录</h2>
        <span class="report-panel__badge">仅质控可用</span>
      </div>

      <el-tabs v-model="reportFilter" class="report-panel__tabs">
        <el-tab-pane v-for="tab in REPORT_FILTERS" :key="tab" :label="tab" :name="tab" />
      </el-tabs>

      <el-table :data="filteredReports" class="report-panel__table">
        <el-table-column label="报表名称" min-width="190">
          <template #default="{ row }: { row: QualityReportRow }">
            <div class="report-name">
              <span>{{ row.name }}</span>
              <el-tag v-if="row.pending" size="small" type="info">待接入</el-tag>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="category" label="分类" width="100" />
        <el-table-column prop="content" label="统计内容" min-width="360" />
        <el-table-column prop="dimension" label="统计维度" width="120" />
        <el-table-column label="操作" width="200" align="right">
          <template #default="{ row }: { row: QualityReportRow }">
            <div class="report-actions">
              <el-button
                v-for="format in row.formats"
                :key="format"
                link
                type="primary"
                @click="exportReport(row, format)"
              >
                导出 {{ format }}
              </el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>

      <el-empty v-if="!filteredReports.length" description="该分类暂无报表" :image-size="60" />
    </section>
  </section>
</template>

<style scoped lang="scss">
.quality-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: var(--color-text);
  background: var(--color-bg-page);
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

.page-head__period {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.page-head__actions {
  display: flex;
  gap: 10px;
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

.chart-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.5fr);
  gap: 16px;
  margin-top: 16px;
}

.panel {
  padding: 16px 18px 18px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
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

.period-panel {
  margin-top: 16px;
}

.period-panel__body {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  align-items: center;
}

.period-panel__picker {
  max-width: 280px;
}

.report-panel {
  margin-top: 16px;
}

.report-panel__head {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}

.report-panel__badge {
  padding: 2px 8px;
  color: var(--color-warning);
  font-size: 11px;
  background: var(--color-warning-bg);
  border-radius: 4px;
}

.report-panel__tabs {
  margin-top: 2px;
}

.report-panel__table {
  margin-top: 4px;
}

.report-name {
  display: flex;
  gap: 8px;
  align-items: center;
}

.report-actions {
  display: flex;
  gap: 6px;
  justify-content: flex-end;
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

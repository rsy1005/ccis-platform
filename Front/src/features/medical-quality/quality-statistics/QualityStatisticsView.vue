<!-- 路由 /medical-quality/reports · 业务统计主页面 · 周期切换 + KPI/分布/走势 + 医生统计与报表导出，数据经 quality-statistics-api 获取 -->
<script setup lang="ts">
import type {
  QualityExportFormat,
  QualityExportTask,
  QualityPeriod,
  QualityReportRow,
  QualityStatisticsData,
} from './types/quality-statistics'
import { Aim, CircleCheck, Timer, WarningFilled } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import {
  createQualityExportTask,
  fetchQualityExportTask,
  fetchQualityStatistics,
} from '@/shared/api/quality-statistics-api'
import DoctorQualityStats from './components/DoctorQualityStats.vue'
import QualityDimensionStats from './components/QualityDimensionStats.vue'
import QualityExportTaskDialog from './components/QualityExportTaskDialog.vue'
import QualityStatusPie from './components/QualityStatusPie.vue'
import QualityTrendChart from './components/QualityTrendChart.vue'
import ReportCatalog from './components/ReportCatalog.vue'
import StandardComplianceStats from './components/StandardComplianceStats.vue'
import {
  QUALITY_PERIOD_LABELS,
  QUALITY_PERIOD_OPTIONS,
} from './constants/quality-statistics-options'

const PERIOD_OPTIONS = QUALITY_PERIOD_OPTIONS

const KPI_ICONS = {
  closedRate: CircleCheck,
  onTimeRate: Timer,
  standardRate: Aim,
  weekFound: WarningFilled,
}

const router = useRouter()

const period = ref<QualityPeriod>('week')
const customRange = ref<[string, string] | null>(['2026/9/24', '2026/10/23'])
const data = ref<QualityStatisticsData | null>(null)
const loading = ref(false)
const exportVisible = ref(false)
const exportCreating = ref(false)
const exportTask = ref<QualityExportTask | null>(null)

let exportTimer: ReturnType<typeof setTimeout> | undefined

const kpis = computed(() => data.value?.kpis ?? [])
const statusSlices = computed(() => data.value?.statusSlices ?? [])
const trend = computed(() => data.value?.trend ?? [])
const doctorDepartments = computed(() => data.value?.doctorDepartmentOptions ?? [])

const periodLabel = computed(() => {
  if (period.value !== 'custom') {
    return data.value?.periodLabel ?? ''
  }
  if (!customRange.value) {
    return '自定义周期'
  }
  return `${customRange.value[0]} - ${customRange.value[1]}`
})

const periodTitle = computed(() =>
  period.value === 'custom' ? '自定义' : QUALITY_PERIOD_LABELS[period.value],
)

async function load() {
  loading.value = true
  try {
    data.value = await fetchQualityStatistics(period.value)
  } finally {
    loading.value = false
  }
}

function clearExportTimer() {
  if (exportTimer) {
    clearTimeout(exportTimer)
    exportTimer = undefined
  }
}

async function pollExport(taskId: string) {
  try {
    const task = await fetchQualityExportTask(taskId)
    exportTask.value = task
    if (task.status === 'running') {
      exportTimer = setTimeout(() => {
        void pollExport(taskId)
      }, 400)
      return
    }
    ElMessage.success(`「${task.name}」${task.format} 导出完成`)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '导出任务查询失败')
  }
}

async function startExport(reportCode: string, reportName: string, format: QualityExportFormat) {
  clearExportTimer()
  exportVisible.value = true
  exportCreating.value = true
  exportTask.value = null
  try {
    const task = await createQualityExportTask({
      reportCode,
      reportName,
      format,
      period: period.value,
    })
    exportTask.value = task
    exportTimer = setTimeout(() => {
      void pollExport(task.taskId)
    }, 400)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '创建导出任务失败')
    exportVisible.value = false
  } finally {
    exportCreating.value = false
  }
}

function exportLedger() {
  void startExport('QC_LEDGER', '质控整改台账', 'XLSX')
}

function handleReportExport(row: QualityReportRow, format: QualityExportFormat) {
  void startExport(row.code, row.name, format)
}

function goBoard() {
  void router.push('/medical-quality')
}

watch(period, () => {
  void load()
})

watch(exportVisible, (visible) => {
  if (!visible) {
    clearExportTimer()
    return
  }
  const task = exportTask.value
  if (task?.status === 'running' && !exportTimer) {
    exportTimer = setTimeout(() => {
      void pollExport(task.taskId)
    }, 400)
  }
})

onMounted(() => {
  void load()
})

onBeforeUnmount(() => {
  clearExportTimer()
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
        <el-radio-group v-model="period" size="small">
          <el-radio-button v-for="option in PERIOD_OPTIONS" :key="option" :value="option">
            {{ QUALITY_PERIOD_LABELS[option] }}
          </el-radio-button>
        </el-radio-group>

        <el-date-picker
          v-if="period === 'custom'"
          v-model="customRange"
          type="daterange"
          value-format="YYYY/MM/DD"
          range-separator="至"
          start-placeholder="开始日期"
          end-placeholder="结束日期"
          size="small"
          class="page-head__picker"
        />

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

    <QualityDimensionStats :period="period" />

    <DoctorQualityStats :departments="doctorDepartments" :period="period" />

    <StandardComplianceStats />

    <ReportCatalog @export="handleReportExport" />

    <QualityExportTaskDialog
      v-model="exportVisible"
      :task="exportTask"
      :creating="exportCreating"
    />
  </section>
</template>

<style scoped lang="scss">
.quality-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: var(--color-text);
}

.page-head {
  display: flex;
  flex-wrap: wrap;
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
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  justify-content: flex-end;
}

.page-head__picker {
  max-width: 260px;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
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

.chart-grid > .panel {
  display: flex;
  flex-direction: column;
}

.chart-grid > .panel > :last-child {
  flex: 1;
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

@media (max-width: 1280px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .chart-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>

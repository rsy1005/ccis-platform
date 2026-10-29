<script setup lang="ts">
import type {
  WarningDeptItem,
  WarningFilterState,
  WarningFocusRow,
  WarningKpiItem,
  WarningLedgerRow,
  WarningScreeningOverview,
  WarningTrendPoint,
} from './types/warning-overview'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  mockWarningDepartments,
  mockWarningDepartmentsStat,
  mockWarningFocusPatients,
  mockWarningKpis,
  mockWarningLedger,
  mockWarningScreening,
  mockWarningSeverityOptions,
  mockWarningTrend,
} from '@/mocks/warning-overview-mock'
import ScreeningOverview from './components/ScreeningOverview.vue'
import WarningDeptChart from './components/WarningDeptChart.vue'
import WarningFilterBar from './components/WarningFilterBar.vue'
import WarningFocusTable from './components/WarningFocusTable.vue'
import WarningKpiCard from './components/WarningKpiCard.vue'
import WarningLedger from './components/WarningLedger.vue'
import WarningTrendChart from './components/WarningTrendChart.vue'

const router = useRouter()
const filter = ref<WarningFilterState>({ range: '7d', department: '', severity: '' })

const kpis = ref<WarningKpiItem[]>([])
const trend = ref<WarningTrendPoint[]>([])
const departments = ref<WarningDeptItem[]>([])
const screening = ref<WarningScreeningOverview | null>(null)
const focusRows = ref<WarningFocusRow[]>([])
const ledgerRows = ref<WarningLedgerRow[]>([])
const loading = ref(false)

const visibleFocusRows = computed(() => {
  const { department, severity } = filter.value
  return focusRows.value.filter((row) => {
    if (department && row.departmentName !== department) {
      return false
    }
    if (severity && row.severity !== severity) {
      return false
    }
    return true
  })
})

const visibleLedgerRows = computed(() => {
  const { department, severity } = filter.value
  return ledgerRows.value.filter((row) => {
    if (department && row.departmentName !== department) {
      return false
    }
    if (severity && row.severity !== severity) {
      return false
    }
    return true
  })
})

/** 打开患者档案详情 */
function openPatient(patientId: number) {
  void router.push(`/patients/${patientId}`)
}

/** 前往消息中心查看预警消息 */
function goMessages() {
  void router.push({ path: '/warning/messages', query: { category: '预警' } })
}

function openWarning() {
  goMessages()
}

function goFocusPatients() {
  void router.push('/warning/focus-patients')
}

async function loadData() {
  loading.value = true
  try {
    const [kpiData, trendData, deptData, screeningData, focusData, ledgerData] = await Promise.all([
      mockWarningKpis(),
      mockWarningTrend(),
      mockWarningDepartmentsStat(),
      mockWarningScreening(),
      mockWarningFocusPatients(),
      mockWarningLedger(),
    ])
    kpis.value = kpiData
    trend.value = trendData
    departments.value = deptData
    screening.value = screeningData
    focusRows.value = focusData
    ledgerRows.value = ledgerData
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void loadData()
})
</script>

<template>
  <section class="feature-page warning-overview">
    <header class="warning-overview__header">
      <h1 class="page-title warning-overview__title">预警总览</h1>
      <WarningFilterBar
        v-model="filter"
        :department-options="mockWarningDepartments"
        :severity-options="mockWarningSeverityOptions"
        :loading="loading"
        @change="loadData"
      />
    </header>

    <WarningKpiCard :items="kpis" />

    <div class="warning-overview__row">
      <el-card class="warning-overview__card" shadow="never">
        <template #header>
          <span class="warning-overview__card-title">预警筛查概览</span>
        </template>
        <ScreeningOverview v-if="screening" :data="screening" />
        <el-skeleton v-else :rows="4" animated />
      </el-card>

      <el-card class="warning-overview__card" shadow="never">
        <template #header>
          <span class="warning-overview__card-title">预警趋势</span>
        </template>
        <WarningTrendChart :points="trend" />
      </el-card>
    </div>

    <el-card class="warning-overview__card" shadow="never">
      <template #header>
        <span class="warning-overview__card-title">科室预警分布</span>
      </template>
      <WarningDeptChart :items="departments" />
    </el-card>

    <el-card class="warning-overview__card" shadow="never">
      <template #header>
        <div class="warning-overview__card-header">
          <span class="warning-overview__card-title">重点关注患者</span>
          <div class="warning-overview__card-actions">
            <span class="warning-overview__card-extra">共 {{ visibleFocusRows.length }} 人</span>
            <el-button link type="primary" @click="goFocusPatients">查看全部</el-button>
          </div>
        </div>
      </template>
      <WarningFocusTable :rows="visibleFocusRows" :loading="loading" @open-patient="openPatient" />
    </el-card>

    <el-card class="warning-overview__card" shadow="never">
      <template #header>
        <div class="warning-overview__card-header">
          <span class="warning-overview__card-title">预警处置台账</span>
          <div class="warning-overview__card-actions">
            <span class="warning-overview__card-extra">共 {{ visibleLedgerRows.length }} 条</span>
            <el-button link type="primary" @click="goMessages">查看消息中心</el-button>
          </div>
        </div>
      </template>
      <WarningLedger :rows="visibleLedgerRows" :loading="loading" @open-warning="openWarning" />
    </el-card>
  </section>
</template>

<style scoped>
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

.warning-overview__row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-lg);
}

.warning-overview__card {
  border-radius: var(--border-radius-lg);
}

.warning-overview__card-header {
  display: flex;
  gap: var(--spacing-md);
  align-items: center;
  justify-content: space-between;
}

.warning-overview__card-title {
  font-size: var(--font-size-lg);
  font-weight: 600;
}

.warning-overview__card-extra {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.warning-overview__card-actions {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
}
</style>

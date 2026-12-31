<!-- 子组件 业务统计医生质控统计面板 · QualityStatisticsView.vue 调用 · 经 quality-statistics-api 按统计周期分页查询医生数据 -->
<script setup lang="ts">
import type { DoctorQualityStat, QualityPeriod } from '../types/quality-statistics'
import { Refresh, Search } from '@element-plus/icons-vue'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { fetchDoctorQualityStats } from '@/shared/api/quality-statistics-api'

interface Props {
  departments: string[]
  /** 统计周期，与页面顶部周期切换保持同一统计口径 */
  period: QualityPeriod
}

const props = defineProps<Props>()

const rows = ref<DoctorQualityStat[]>([])
const loading = ref(false)
const keyword = ref('')
const department = ref('全部科室')
const pagination = usePagination({ pageSize: 5 })

let searchTimer: ReturnType<typeof setTimeout> | undefined

function rateTone(rate: number) {
  if (rate >= 90) {
    return 'rate--excellent'
  }
  if (rate >= 80) {
    return 'rate--pass'
  }
  if (rate >= 70) {
    return 'rate--improve'
  }
  return 'rate--fail'
}

/** 复评退回率越低越好，配色与达标率相反 */
function reworkTone(rate: number) {
  if (rate <= 5) {
    return 'rate--excellent'
  }
  if (rate <= 15) {
    return 'rate--pass'
  }
  if (rate <= 25) {
    return 'rate--improve'
  }
  return 'rate--fail'
}

function rateLabel(rate: number) {
  if (rate >= 90) {
    return '达标'
  }
  if (rate >= 80) {
    return '基本达标'
  }
  return '待改进'
}

function rateColor(rate: number) {
  if (rate >= 90) {
    return 'var(--color-success)'
  }
  if (rate >= 80) {
    return 'var(--color-primary)'
  }
  if (rate >= 70) {
    return 'var(--color-warning)'
  }
  return 'var(--color-danger)'
}

async function load() {
  loading.value = true
  try {
    const result = await fetchDoctorQualityStats({
      ...pagination.params.value,
      keyword: keyword.value,
      department: department.value,
      period: props.period,
    })
    rows.value = result.list
    pagination.setTotal(result.total)
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
  searchTimer = setTimeout(() => {
    pagination.resetPage()
    void load()
  }, 250)
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

watch(department, () => {
  pagination.resetPage()
  void load()
})

watch(
  () => props.period,
  () => {
    pagination.resetPage()
    void load()
  },
)

watch(keyword, handleSearch)

onMounted(() => {
  void load()
})

onBeforeUnmount(() => {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
})
</script>

<template>
  <section v-loading="loading" class="panel doctor-panel">
    <header class="doctor-panel__head">
      <div>
        <h2 class="panel__title">医生质控统计</h2>
        <p class="doctor-panel__desc">
          按问题数、按时完成率、复评退回率等口径统计，不再使用加权评分
        </p>
      </div>
      <div class="doctor-panel__filters">
        <el-input
          v-model="keyword"
          class="doctor-panel__search"
          placeholder="搜索医生或科室"
          clearable
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>

        <el-select v-model="department" class="doctor-panel__select">
          <el-option v-for="item in props.departments" :key="item" :value="item" :label="item" />
        </el-select>

        <el-button @click="load">
          <el-icon><Refresh /></el-icon>
        </el-button>
      </div>
    </header>

    <el-table :data="rows" class="doctor-panel__table">
      <el-table-column label="医生 / 科室" min-width="200">
        <template #default="{ row }: { row: DoctorQualityStat }">
          <p class="doctor-name">{{ row.doctor }}</p>
          <p class="doctor-dept">{{ row.department }}</p>
        </template>
      </el-table-column>

      <el-table-column label="问题数" width="88" align="right">
        <template #default="{ row }: { row: DoctorQualityStat }">
          {{ row.issueCount }}
        </template>
      </el-table-column>

      <el-table-column label="严重问题" width="96" align="right">
        <template #default="{ row }: { row: DoctorQualityStat }">
          <span :class="{ 'severe-count': row.severeIssueCount > 0 }">
            {{ row.severeIssueCount }}
          </span>
        </template>
      </el-table-column>

      <el-table-column label="按时完成率" min-width="180">
        <template #default="{ row }: { row: DoctorQualityStat }">
          <div class="rate-cell">
            <el-progress
              :percentage="row.onTimeRate"
              :stroke-width="8"
              :color="rateColor(row.onTimeRate)"
              :show-text="false"
              class="rate-cell__bar"
            />
            <span class="rate-cell__value" :class="rateTone(row.onTimeRate)">
              {{ row.onTimeRate.toFixed(1) }}%
            </span>
            <span class="rate-cell__label" :class="rateTone(row.onTimeRate)">
              {{ rateLabel(row.onTimeRate) }}
            </span>
          </div>
        </template>
      </el-table-column>

      <el-table-column label="复评退回率" width="120" align="right">
        <template #default="{ row }: { row: DoctorQualityStat }">
          <span class="rate-cell__value" :class="reworkTone(row.reworkRate)">
            {{ row.reworkRate.toFixed(1) }}%
          </span>
        </template>
      </el-table-column>

      <el-table-column label="标准达标率" width="120" align="right">
        <template #default="{ row }: { row: DoctorQualityStat }">
          <span class="rate-cell__value" :class="rateTone(row.standardRate)">
            {{ row.standardRate.toFixed(1) }}%
          </span>
        </template>
      </el-table-column>

      <el-table-column label="平均整改时长" width="128" align="right">
        <template #default="{ row }: { row: DoctorQualityStat }">
          {{ row.avgRectifyHours }} 小时
        </template>
      </el-table-column>

      <el-table-column prop="updatedAt" label="更新时间" width="150" />
    </el-table>

    <el-empty v-if="!rows.length && !loading" description="暂无医生质控数据" :image-size="60" />

    <div class="doctor-panel__pager">
      <el-pagination
        layout="total, prev, pager, next"
        :current-page="pagination.pageNum.value"
        :page-size="pagination.pageSize.value"
        :total="pagination.total.value"
        @current-change="handlePageChange"
      />
    </div>
  </section>
</template>

<style scoped lang="scss">
.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0;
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

.doctor-panel__head {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.doctor-panel__desc {
  margin: 6px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.doctor-panel__filters {
  display: flex;
  gap: 8px;
  align-items: center;
}

.doctor-panel__search {
  width: 210px;
}

.doctor-panel__select {
  width: 180px;
}

.doctor-name {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.doctor-dept {
  margin: 2px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.rate-cell {
  display: flex;
  gap: 8px;
  align-items: center;
}

.rate-cell__bar {
  width: 88px;
}

.rate-cell__value {
  font-size: var(--font-size-sm);
  font-variant-numeric: tabular-nums;
}

.rate-cell__label {
  font-size: 11px;
}

.rate--excellent {
  color: var(--color-success);
}

.rate--pass {
  color: var(--color-primary);
}

.rate--improve {
  color: var(--color-warning);
}

.rate--fail {
  color: var(--color-danger);
}

.severe-count {
  color: var(--color-danger);
  font-weight: 600;
}

.failed-list {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.failed-tag {
  padding: 1px 8px;
  color: var(--color-danger);
  font-size: 11px;
  line-height: 1.6;
  background: var(--color-danger-bg);
  border-radius: 999px;
}

.failed-none {
  color: var(--color-success);
  font-size: var(--font-size-xs);
}
.doctor-panel__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}
</style>

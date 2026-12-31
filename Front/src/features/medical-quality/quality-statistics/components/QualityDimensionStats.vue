<!-- 子组件 业务统计维度明细面板 · QualityStatisticsView.vue 调用 · 经 quality-statistics-api 按维度查询统计数据 -->
<script setup lang="ts">
import type {
  QualityDimension,
  QualityDimensionRow,
  QualityPeriod,
} from '../types/quality-statistics'
import { Refresh } from '@element-plus/icons-vue'
import { computed, onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { fetchQualityDimensionStats } from '@/shared/api/quality-statistics-api'

interface Props {
  period: QualityPeriod
}

const props = defineProps<Props>()

const DIMENSION_OPTIONS: Array<{ value: QualityDimension; label: string }> = [
  { value: 'department', label: '科室' },
  { value: 'doctor', label: '医生' },
  { value: 'source', label: '问题来源' },
  { value: 'level', label: '问题级别' },
]

const dimension = ref<QualityDimension>('department')
const rows = ref<QualityDimensionRow[]>([])
const loading = ref(false)
const pagination = usePagination({ pageSize: 5 })

const dimensionLabel = computed(
  () => DIMENSION_OPTIONS.find((item) => item.value === dimension.value)?.label ?? '维度',
)

async function load() {
  loading.value = true
  try {
    const result = await fetchQualityDimensionStats({
      ...pagination.params.value,
      dimension: dimension.value,
      period: props.period,
    })
    rows.value = result.list
    pagination.setTotal(result.total)
  } finally {
    loading.value = false
  }
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

watch(dimension, () => {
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

onMounted(() => {
  void load()
})
</script>

<template>
  <section v-loading="loading" class="panel dimension-panel">
    <header class="dimension-panel__head">
      <div>
        <h2 class="panel__title">维度明细</h2>
        <p class="dimension-panel__desc">
          按{{ dimensionLabel }}拆分，共 {{ pagination.total.value }} 组 · 统计口径与上方指标一致
        </p>
      </div>
      <div class="dimension-panel__actions">
        <el-radio-group v-model="dimension" size="small">
          <el-radio-button v-for="item in DIMENSION_OPTIONS" :key="item.value" :value="item.value">
            {{ item.label }}
          </el-radio-button>
        </el-radio-group>
        <el-button @click="load">
          <el-icon><Refresh /></el-icon>
        </el-button>
      </div>
    </header>

    <el-table :data="rows" class="dimension-panel__table">
      <el-table-column :label="dimensionLabel" min-width="190">
        <template #default="{ row }: { row: QualityDimensionRow }">
          <span class="dimension-name">{{ row.name }}</span>
        </template>
      </el-table-column>

      <el-table-column prop="found" label="发现问题" width="96" align="right" />
      <el-table-column prop="closed" label="已销号" width="96" align="right" />

      <el-table-column label="闭环率" min-width="200">
        <template #default="{ row }: { row: QualityDimensionRow }">
          <div class="rate-cell">
            <el-progress
              :percentage="row.closedRate"
              :stroke-width="8"
              :show-text="false"
              class="rate-cell__bar"
            />
            <span class="rate-cell__value">{{ row.closedRate.toFixed(1) }}%</span>
          </div>
        </template>
      </el-table-column>

      <el-table-column label="超期未销号" width="116" align="right">
        <template #default="{ row }: { row: QualityDimensionRow }">
          <span :class="row.overdue ? 'overdue-value' : 'overdue-value--none'">
            {{ row.overdue }}
          </span>
        </template>
      </el-table-column>
    </el-table>

    <el-empty v-if="!rows.length && !loading" description="暂无维度数据" :image-size="60" />

    <div class="dimension-panel__pager">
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

.dimension-panel__head {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.dimension-panel__desc {
  margin: 6px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.dimension-panel__actions {
  display: flex;
  gap: 8px;
  align-items: center;
}

.dimension-name {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.rate-cell {
  display: flex;
  gap: 10px;
  align-items: center;
}

.rate-cell__bar {
  width: 120px;
}

.rate-cell__value {
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
  font-variant-numeric: tabular-nums;
}

.overdue-value {
  color: var(--color-danger);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.overdue-value--none {
  color: var(--color-text-placeholder);
  font-variant-numeric: tabular-nums;
}

.dimension-panel__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}
</style>

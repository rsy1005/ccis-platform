<!-- 子组件 业务统计标准达标率面板 · QualityStatisticsView.vue 调用 · 经 quality-statistics-api 查询标准达标明细 -->
<script setup lang="ts">
import type { StandardComplianceRow } from '../types/quality-statistics'
import { Refresh, Search } from '@element-plus/icons-vue'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { fetchStandardComplianceStats } from '@/shared/api/quality-statistics-api'

const rows = ref<StandardComplianceRow[]>([])
const loading = ref(false)
const keyword = ref('')
const overallRate = ref(0)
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

async function load() {
  loading.value = true
  try {
    const result = await fetchStandardComplianceStats({
      ...pagination.params.value,
      keyword: keyword.value,
    })
    rows.value = result.list
    overallRate.value = result.overallRate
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
  <section v-loading="loading" class="panel compliance-panel">
    <header class="compliance-panel__head">
      <div>
        <h2 class="panel__title">标准达标率</h2>
        <p class="compliance-panel__desc">按质控标准逐项统计达标情况，不使用评分口径</p>
      </div>
      <div class="compliance-panel__actions">
        <span class="compliance-panel__overall">
          整体达标率 <strong :class="rateTone(overallRate)">{{ overallRate }}%</strong>
        </span>
        <el-input
          v-model="keyword"
          class="compliance-panel__search"
          placeholder="搜索标准编码、名称或范围"
          clearable
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-button @click="load">
          <el-icon><Refresh /></el-icon>
        </el-button>
      </div>
    </header>

    <el-table :data="rows" class="compliance-panel__table">
      <el-table-column prop="code" label="标准编码" width="140" />
      <el-table-column prop="name" label="标准名称" min-width="230" />
      <el-table-column prop="applicableScope" label="适用范围" width="120" />
      <el-table-column label="检查项" width="100" align="right">
        <template #default="{ row }: { row: StandardComplianceRow }">
          {{ row.passedItemCount }} / {{ row.checkItemCount }}
        </template>
      </el-table-column>
      <el-table-column label="目标达标率" width="120" align="right">
        <template #default="{ row }: { row: StandardComplianceRow }">
          {{ row.targetRate }}%
        </template>
      </el-table-column>
      <el-table-column label="实际达标率" width="120" align="right">
        <template #default="{ row }: { row: StandardComplianceRow }">
          <span class="rate-value" :class="rateTone(row.actualRate)"> {{ row.actualRate }}% </span>
        </template>
      </el-table-column>
      <el-table-column prop="updatedAt" label="更新时间" width="150" />
    </el-table>

    <el-empty v-if="!rows.length && !loading" description="暂无标准达标数据" :image-size="60" />

    <div class="compliance-panel__pager">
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

.compliance-panel__head {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.compliance-panel__desc {
  margin: 6px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.compliance-panel__actions {
  display: flex;
  gap: 10px;
  align-items: center;
}

.compliance-panel__search {
  width: 240px;
}

.compliance-panel__overall {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.compliance-panel__overall strong {
  margin-left: 4px;
  font-size: var(--font-size-sm);
  font-variant-numeric: tabular-nums;
}

.rate-value {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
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

.compliance-panel__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}
</style>

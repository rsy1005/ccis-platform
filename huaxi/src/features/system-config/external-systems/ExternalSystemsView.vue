<script setup lang="ts">
import type {
  ExternalSystemQuery,
  ExternalSystemRow,
  ExternalSystemStats,
} from '@/shared/api/external-systems-api'
import { onMounted, ref } from 'vue'
import { useTable } from '@/composables/useTable'
import ExternalSystemDetailDialog from '@/features/system-config/external-systems/components/ExternalSystemDetailDialog.vue'
import {
  METHOD_LABEL,
  STATUS_META,
} from '@/features/system-config/external-systems/constants/external-system-meta'
import { fetchExternalSystems, fetchExternalSystemStats } from '@/shared/api/external-systems-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'

const stats = ref<ExternalSystemStats>({ total: 0, connected: 0, error: 0, maintenance: 0 })
const detailVisible = ref(false)
const currentRow = ref<ExternalSystemRow | null>(null)

const statusOptions = Object.entries(STATUS_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const {
  loading,
  list,
  query,
  pageNum,
  pageSize,
  total,
  search,
  searchDebounced,
  reset,
  refresh,
  handlePageChange,
  handlePageSizeChange,
} = useTable<ExternalSystemRow, ExternalSystemQuery>({
  defaultQuery: { keyword: '', status: '' },
  fetchFn: (params) => fetchExternalSystems(params),
})

onMounted(() => {
  void loadStats()
})

async function loadStats() {
  stats.value = await fetchExternalSystemStats()
}

function statusMeta(row: ExternalSystemRow) {
  return STATUS_META[row.status]
}

function methodLabel(row: ExternalSystemRow) {
  return METHOD_LABEL[row.method]
}

function lastSyncText(row: ExternalSystemRow) {
  return row.lastSyncAt ? formatDate(row.lastSyncAt, 'YYYY-MM-DD HH:mm') : '—'
}

function connectedText(row: ExternalSystemRow) {
  return formatDate(row.connectedAt, 'YYYY-MM-DD')
}

function openDetail(row: ExternalSystemRow) {
  currentRow.value = row
  detailVisible.value = true
}

async function handleUpdated() {
  await refresh()
  await loadStats()
}
</script>

<template>
  <section class="feature-page integration-page">
    <header class="integration-page__head">
      <h1 class="page-title">外部系统接入</h1>
      <span class="integration-page__hint">查看各外部系统与平台的接入与运行情况</span>
    </header>

    <div class="integration-stats">
      <div class="integration-stat">
        <span class="integration-stat__num">{{ stats.total }}</span>
        <span class="integration-stat__label">接入系统</span>
      </div>
      <div class="integration-stat integration-stat--success">
        <span class="integration-stat__num">{{ stats.connected }}</span>
        <span class="integration-stat__label">已接入</span>
      </div>
      <div class="integration-stat integration-stat--danger">
        <span class="integration-stat__num">{{ stats.error }}</span>
        <span class="integration-stat__label">异常</span>
      </div>
      <div class="integration-stat integration-stat--warning">
        <span class="integration-stat__num">{{ stats.maintenance }}</span>
        <span class="integration-stat__label">维护中</span>
      </div>
    </div>

    <SearchForm @search="search" @reset="reset">
      <el-form-item label="关键词">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="系统 / 厂商 / 负责人"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="接入状态">
        <el-select v-model="query.status" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in statusOptions"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
    </SearchForm>

    <DataTable
      class="integration-page__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <el-table-column label="系统名称" min-width="190">
        <template #default="{ row }">
          <div class="cell-stack">
            <span class="cell-stack__main">{{ row.name }}</span>
            <span class="cell-stack__sub">{{ row.vendor }}</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="接入方式" width="120">
        <template #default="{ row }">
          {{ methodLabel(row) }}
        </template>
      </el-table-column>
      <el-table-column label="接入状态" width="110">
        <template #default="{ row }">
          <el-tag :type="statusMeta(row).tag" effect="light">{{ statusMeta(row).label }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="最近同步" min-width="150">
        <template #default="{ row }">
          {{ lastSyncText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="负责人" min-width="150">
        <template #default="{ row }">
          <div class="cell-stack">
            <span>{{ row.owner }}</span>
            <span class="cell-stack__sub">{{ row.ownerPhone }}</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="接入时间" min-width="120">
        <template #default="{ row }">
          {{ connectedText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="90" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openDetail(row)"> 详情 </el-button>
        </template>
      </el-table-column>
    </DataTable>

    <ExternalSystemDetailDialog
      v-model="detailVisible"
      :row="currentRow"
      @updated="handleUpdated"
    />
  </section>
</template>

<style scoped lang="scss">
.integration-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.integration-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.integration-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.integration-stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);
}

.integration-stat {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);

  &__num {
    font-size: 24px;
    font-weight: 700;
    color: var(--color-text);
    font-variant-numeric: tabular-nums;
  }

  &__label {
    font-size: var(--font-size-sm);
    color: var(--color-text-secondary);
  }

  &--success .integration-stat__num {
    color: var(--color-success);
  }

  &--danger .integration-stat__num {
    color: var(--color-danger);
  }

  &--warning .integration-stat__num {
    color: var(--color-warning);
  }
}

.integration-page__table {
  flex: 1;
}

.cell-stack {
  display: flex;
  flex-direction: column;
  gap: 2px;

  &__main {
    font-weight: 500;
    color: var(--color-text);
  }

  &__sub {
    font-size: var(--font-size-xs);
    color: var(--color-text-secondary);
  }
}
</style>

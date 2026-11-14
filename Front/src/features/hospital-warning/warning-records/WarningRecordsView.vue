<script setup lang="ts">
import type {
  WarningRecordQuery,
  WarningRecordRow,
} from '@/shared/api/warning-records-api'
import { useTable } from '@/composables/useTable'
import {
  WARNING_LEVEL_META,
  WARNING_LEVEL_OPTIONS,
  WARNING_STATUS_META,
  WARNING_STATUS_OPTIONS,
  WARNING_TYPE_META,
} from '@/features/hospital-warning/warning-records/constants/warning-records-theme'
import { fetchWarningRecords } from '@/shared/api/warning-records-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'

const SOURCE_LABELS: Record<WarningRecordRow['source'], string> = {
  SYSTEM: '系统触发',
  MANUAL: '人工上报',
}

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
  handlePageChange,
  handlePageSizeChange,
} = useTable<WarningRecordRow, WarningRecordQuery>({
  defaultQuery: { keyword: '', level: '', status: '' },
  fetchFn: (params) => fetchWarningRecords(params),
})

function levelMeta(row: WarningRecordRow) {
  return WARNING_LEVEL_META[row.level]
}

function typeLabel(row: WarningRecordRow) {
  return WARNING_TYPE_META[row.warningType]
}

function sourceLabel(row: WarningRecordRow) {
  return SOURCE_LABELS[row.source]
}

function statusMeta(row: WarningRecordRow) {
  return WARNING_STATUS_META[row.status]
}

function handledText(row: WarningRecordRow) {
  if (!row.handler) {
    return '—'
  }
  return `${row.handler} · ${row.handledAt ?? ''}`
}
</script>

<template>
  <section class="feature-page warning-records-page">
    <header class="warning-records-page__head">
      <h1 class="page-title">预警记录</h1>
      <span class="warning-records-page__hint">汇总全院各科室触发的预警事件，支持按级别与处理状态追溯</span>
    </header>

    <SearchForm @search="search" @reset="reset">
      <el-form-item label="关键词">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="预警编号 / 患者 / 预警内容"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="预警级别">
        <el-select v-model="query.level" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in WARNING_LEVEL_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="处理状态">
        <el-select v-model="query.status" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in WARNING_STATUS_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
    </SearchForm>

    <DataTable
      class="warning-records-page__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <el-table-column prop="recordNo" label="预警编号" min-width="125" />
      <el-table-column label="患者" min-width="130">
        <template #default="{ row }">
          <span class="cell-name">{{ row.patientName }}</span>
          <div class="cell-sub">{{ row.patientCode }}</div>
        </template>
      </el-table-column>
      <el-table-column prop="department" label="科室" min-width="110" />
      <el-table-column prop="bedNo" label="床位" min-width="90" />
      <el-table-column label="预警类型" width="100">
        <template #default="{ row }">
          <el-tag type="info" effect="plain">{{ typeLabel(row) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="级别" width="105">
        <template #default="{ row }">
          <el-tag :type="levelMeta(row).tag" effect="light">
            {{ levelMeta(row).label }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="message" label="预警内容" min-width="260" show-overflow-tooltip />
      <el-table-column label="来源" width="95">
        <template #default="{ row }">
          {{ sourceLabel(row) }}
        </template>
      </el-table-column>
      <el-table-column label="处理状态" width="95">
        <template #default="{ row }">
          <el-tag :type="statusMeta(row).tag" effect="plain">
            {{ statusMeta(row).label }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="occurredAt" label="发生时间" min-width="150" />
      <el-table-column label="处理情况" min-width="180" show-overflow-tooltip>
        <template #default="{ row }">
          {{ handledText(row) }}
        </template>
      </el-table-column>
    </DataTable>
  </section>
</template>

<style scoped lang="scss">
.warning-records-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.warning-records-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.warning-records-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.warning-records-page__table {
  flex: 1;
}

.cell-name {
  color: var(--color-text);
  font-weight: 600;
}

.cell-sub {
  margin-top: 3px;
  font-size: 10px;
  color: var(--color-text-placeholder);
}
</style>

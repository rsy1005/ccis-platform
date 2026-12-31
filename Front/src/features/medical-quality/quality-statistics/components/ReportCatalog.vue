<!-- 子组件 业务统计报表目录面板 · QualityStatisticsView.vue 调用 · 经 quality-statistics-api 查询报表目录并触发导出 -->
<script setup lang="ts">
import type {
  QualityExportFormat,
  QualityReportFilter,
  QualityReportRow,
} from '../types/quality-statistics'
import { Refresh } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { fetchQualityReports } from '@/shared/api/quality-statistics-api'
import {
  QUALITY_REPORT_CATEGORY_LABELS,
  QUALITY_REPORT_FILTER_LABELS,
} from '../constants/quality-statistics-options'

const emit = defineEmits<{
  export: [row: QualityReportRow, format: QualityExportFormat]
}>()

const REPORT_FILTERS: QualityReportFilter[] = [
  'all',
  'volume',
  'efficiency',
  'diagnosis',
  'organization',
  'quality',
]

const reportFilter = ref<QualityReportFilter>('all')
const rows = ref<QualityReportRow[]>([])
const loading = ref(false)
const pagination = usePagination({ pageSize: 5 })

async function load() {
  loading.value = true
  try {
    const result = await fetchQualityReports({
      ...pagination.params.value,
      category: reportFilter.value,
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

function handleExport(row: QualityReportRow, format: QualityExportFormat) {
  if (row.pending) {
    ElMessage.warning(`「${row.name}」数据待接入，暂不能导出`)
    return
  }
  emit('export', row, format)
}

watch(reportFilter, () => {
  pagination.resetPage()
  void load()
})

onMounted(() => {
  void load()
})
</script>

<template>
  <section v-loading="loading" class="panel report-panel">
    <div class="report-panel__head">
      <div>
        <h2 class="panel__title">报表目录</h2>
        <p class="report-panel__desc">导出任务由服务端生成，可在下方查看进度</p>
      </div>
      <div class="report-panel__actions">
        <span class="report-panel__badge">导出格式：XLSX / CSV</span>
        <el-button @click="load">
          <el-icon><Refresh /></el-icon>
        </el-button>
      </div>
    </div>

    <el-tabs v-model="reportFilter" class="report-panel__tabs">
      <el-tab-pane
        v-for="tab in REPORT_FILTERS"
        :key="tab"
        :label="QUALITY_REPORT_FILTER_LABELS[tab]"
        :name="tab"
      />
    </el-tabs>

    <el-table :data="rows" class="report-panel__table">
      <el-table-column label="报表名称" min-width="190">
        <template #default="{ row }: { row: QualityReportRow }">
          <div class="report-name">
            <span>{{ row.name }}</span>
            <el-tag v-if="row.pending" size="small" type="info">待接入</el-tag>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="分类" width="100">
        <template #default="{ row }: { row: QualityReportRow }">
          {{ QUALITY_REPORT_CATEGORY_LABELS[row.category] }}
        </template>
      </el-table-column>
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
              @click="handleExport(row, format)"
            >
              导出 {{ format }}
            </el-button>
          </div>
        </template>
      </el-table-column>
    </el-table>

    <el-empty v-if="!rows.length && !loading" description="该分类暂无报表" :image-size="60" />

    <div class="report-panel__pager">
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

.report-panel__head {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}

.report-panel__desc {
  margin: 6px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.report-panel__actions {
  display: flex;
  gap: 10px;
  align-items: center;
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

.report-panel__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}
</style>

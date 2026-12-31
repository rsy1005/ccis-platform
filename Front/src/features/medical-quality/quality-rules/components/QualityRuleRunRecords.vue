<!-- 子组件 质控规则运行记录 tab · QualityRulesView.vue 调用 · 经 quality-rule-api 查询运行记录列表与详情 -->
<script setup lang="ts">
import type { RuleRunRecord, RunStatus } from '../types/quality-rule'
import { Refresh, Search } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import {
  fetchQualityRuleRunDetail,
  fetchQualityRuleRuns,
} from '@/shared/api/quality-rule-api'
import {
  RUN_STATUS_LABELS,
  RUN_STATUS_TAG_TYPES,
  RUN_TRIGGER_LABELS,
} from '../constants/quality-rule-options'
import QualityRuleRunDetailDialog from './QualityRuleRunDetailDialog.vue'

const rows = ref<RuleRunRecord[]>([])
const loading = ref(false)
const keyword = ref('')
const status = ref<RunStatus | ''>('')
const pagination = usePagination({ pageSize: 5 })

const detailVisible = ref(false)
const detailLoading = ref(false)
const detail = ref<RuleRunRecord | null>(null)

let searchTimer: ReturnType<typeof setTimeout> | undefined

async function load() {
  loading.value = true
  try {
    const result = await fetchQualityRuleRuns({
      ...pagination.params.value,
      keyword: keyword.value,
      status: status.value,
    })
    rows.value = result.list
    pagination.setTotal(result.total)
  } finally {
    loading.value = false
  }
}

function searchNow() {
  pagination.resetPage()
  void load()
}

function handleSearch() {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
  searchTimer = setTimeout(searchNow, 250)
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

async function openDetail(row: RuleRunRecord) {
  detailVisible.value = true
  detailLoading.value = true
  detail.value = null
  try {
    detail.value = await fetchQualityRuleRunDetail(row)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '运行记录加载失败')
    detailVisible.value = false
  } finally {
    detailLoading.value = false
  }
}

watch(status, searchNow)
watch(keyword, handleSearch)

onMounted(() => {
  void load()
})

onBeforeUnmount(() => {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
})

defineExpose({ reload: load })
</script>

<template>
  <div v-loading="loading" class="run-records">
    <div class="run-records__filters">
      <el-input v-model="keyword" class="run-records__search" placeholder="搜索规则名称" clearable>
        <template #prefix>
          <el-icon><Search /></el-icon>
        </template>
      </el-input>

      <el-select v-model="status" class="run-records__select" placeholder="全部状态">
        <el-option value="" label="全部状态" />
        <el-option value="success" label="成功" />
        <el-option value="partial" label="部分成功" />
        <el-option value="failed" label="失败" />
      </el-select>

      <el-button @click="load">
        <el-icon><Refresh /></el-icon>
      </el-button>
    </div>

    <el-table :data="rows" class="run-records__table">
      <el-table-column prop="startedAt" label="执行时间" width="146" />
      <el-table-column prop="ruleName" label="规则名称" min-width="200" />
      <el-table-column label="触发方式" width="100">
        <template #default="{ row }: { row: RuleRunRecord }">
          {{ RUN_TRIGGER_LABELS[row.trigger] }}
        </template>
      </el-table-column>
      <el-table-column label="状态" width="100">
        <template #default="{ row }: { row: RuleRunRecord }">
          <el-tag size="small" :type="RUN_STATUS_TAG_TYPES[row.status]">
            {{ RUN_STATUS_LABELS[row.status] }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="checkedCount" label="检查数" width="82" align="right" />
      <el-table-column label="匹配数" width="82" align="right">
        <template #default="{ row }: { row: RuleRunRecord }">
          <span :class="row.matchedCount ? 'matched-value' : 'matched-value--none'">
            {{ row.matchedCount }}
          </span>
        </template>
      </el-table-column>
      <el-table-column prop="elapsedMs" label="耗时(ms)" width="92" align="right" />
      <el-table-column prop="operator" label="操作人" min-width="118" />
      <el-table-column label="操作" width="88" align="right">
        <template #default="{ row }: { row: RuleRunRecord }">
          <el-button link type="primary" @click="openDetail(row)">详情</el-button>
        </template>
      </el-table-column>
    </el-table>

    <el-empty v-if="!rows.length && !loading" description="暂无运行记录" :image-size="60" />

    <div class="run-records__pager">
      <el-pagination
        layout="total, prev, pager, next"
        :current-page="pagination.pageNum.value"
        :page-size="pagination.pageSize.value"
        :total="pagination.total.value"
        @current-change="handlePageChange"
      />
    </div>

    <QualityRuleRunDetailDialog v-model="detailVisible" :record="detail" :loading="detailLoading" />
  </div>
</template>

<style scoped lang="scss">
.run-records {
  min-height: 200px;
}

.run-records__filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  margin-bottom: 12px;
}

.run-records__search {
  width: 260px;
}

.run-records__select {
  width: 150px;
}

.matched-value {
  color: var(--color-danger);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.matched-value--none {
  color: var(--color-text-placeholder);
  font-variant-numeric: tabular-nums;
}

.run-records__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}
</style>

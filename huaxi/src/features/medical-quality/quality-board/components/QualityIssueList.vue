<script setup lang="ts">
import type { QualityIssueFilter, QualityIssueRow } from '../types/quality-board'
import { Microphone, Plus } from '@element-plus/icons-vue'
import { ref, watch } from 'vue'
import {
  QUALITY_LEVEL_LABELS,
  QUALITY_LEVEL_OPTIONS,
  QUALITY_LEVEL_TONES,
  QUALITY_SOURCE_LABELS,
  QUALITY_SOURCE_OPTIONS,
  QUALITY_STATUS_LABELS,
  QUALITY_STATUS_OPTIONS,
  QUALITY_STATUS_TONES,
} from '../constants/quality-board-theme'

interface Props {
  /** 当前页整改问题 */
  rows: QualityIssueRow[]
  /** 服务端返回总数 */
  total: number
  pageNum: number
  pageSize: number
  loading?: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  detail: [row: QualityIssueRow]
  create: []
  change: [filter: QualityIssueFilter]
  pageChange: [page: number]
}>()

const keyword = ref('')
const source = ref<QualityIssueFilter['source']>('')
const level = ref<QualityIssueFilter['level']>('')
const status = ref<QualityIssueFilter['status']>('')
const overdueOnly = ref(false)

/** 筛选条件变化时下发完整查询参数，由页面回到第一页重新请求 */
watch([keyword, source, level, status, overdueOnly], () => {
  emit('change', {
    keyword: keyword.value,
    source: source.value,
    level: level.value,
    status: status.value,
    overdueOnly: overdueOnly.value,
  })
})

function handlePageChange(page: number) {
  emit('pageChange', page)
}
</script>

<template>
  <section class="panel issue-panel">
    <header class="issue-panel__head">
      <div>
        <h2 class="panel__title">整改任务列表</h2>
        <p class="issue-panel__desc">共 {{ props.total }} 条 · 支持按来源、级别与状态筛选</p>
      </div>
      <el-button type="primary" @click="emit('create')">
        <el-icon><Plus /></el-icon>
        新增整改问题
      </el-button>
    </header>

    <div class="issue-filter">
      <el-input
        v-model="keyword"
        class="issue-filter__search"
        placeholder="如 ZG02600001、DNT"
        clearable
      >
        <template #suffix>
          <el-icon><Microphone /></el-icon>
        </template>
      </el-input>

      <el-select v-model="source" class="issue-filter__select" placeholder="全部来源" clearable>
        <el-option
          v-for="item in QUALITY_SOURCE_OPTIONS"
          :key="item.value"
          :value="item.value"
          :label="item.label"
        />
      </el-select>

      <el-select v-model="level" class="issue-filter__select" placeholder="全部级别" clearable>
        <el-option
          v-for="item in QUALITY_LEVEL_OPTIONS"
          :key="item.value"
          :value="item.value"
          :label="item.label"
        />
      </el-select>

      <el-select v-model="status" class="issue-filter__select" placeholder="全部状态" clearable>
        <el-option
          v-for="item in QUALITY_STATUS_OPTIONS"
          :key="item.value"
          :value="item.value"
          :label="item.label"
        />
      </el-select>

      <el-checkbox v-model="overdueOnly">只看逾期</el-checkbox>
    </div>

    <el-table v-loading="props.loading" :data="props.rows" class="issue-table">
      <el-table-column prop="id" label="整改编号" width="128" />
      <el-table-column prop="title" label="问题" min-width="280" show-overflow-tooltip />
      <el-table-column label="来源" width="130">
        <template #default="{ row }: { row: QualityIssueRow }">
          {{ QUALITY_SOURCE_LABELS[row.source] }}
        </template>
      </el-table-column>
      <el-table-column label="级别" width="110">
        <template #default="{ row }: { row: QualityIssueRow }">
          <span class="q-tag" :class="QUALITY_LEVEL_TONES[row.level]">
            {{ QUALITY_LEVEL_LABELS[row.level] }}
          </span>
        </template>
      </el-table-column>
      <el-table-column label="责任人" min-width="170">
        <template #default="{ row }: { row: QualityIssueRow }">
          <div class="issue-owner">
            <span class="issue-owner__name">{{ row.owner }}</span>
            <span class="issue-owner__dept">{{ row.department }}</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column prop="foundAt" label="发现时间" width="160" />
      <el-table-column label="截止时间" width="176">
        <template #default="{ row }: { row: QualityIssueRow }">
          <div class="issue-due">
            <span>{{ row.dueAt }}</span>
            <span v-if="row.overdue" class="overdue-tag">已逾期</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="状态" width="110">
        <template #default="{ row }: { row: QualityIssueRow }">
          <span class="q-tag" :class="QUALITY_STATUS_TONES[row.status]">
            {{ QUALITY_STATUS_LABELS[row.status] }}
          </span>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="96" align="right">
        <template #default="{ row }: { row: QualityIssueRow }">
          <el-button link type="primary" @click="emit('detail', row)">整改详情</el-button>
        </template>
      </el-table-column>

      <template #empty>
        <el-empty description="暂无符合条件的整改任务" :image-size="60" />
      </template>
    </el-table>

    <el-pagination
      v-if="props.total > props.pageSize"
      class="issue-panel__pager"
      small
      layout="prev, pager, next, total"
      :current-page="props.pageNum"
      :page-size="props.pageSize"
      :total="props.total"
      @current-change="handlePageChange"
    />
  </section>
</template>

<style scoped lang="scss">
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

.issue-panel {
  margin-top: 16px;
}

.issue-panel__head {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}

.issue-panel__desc {
  margin: 6px 0 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.issue-filter {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  margin-bottom: 14px;
}

.issue-filter__search {
  width: 260px;
}

.issue-filter__select {
  width: 150px;
}

.issue-table :deep(.el-table__cell) {
  vertical-align: middle;
}

.issue-owner {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.issue-owner__name {
  font-size: var(--font-size-sm);
}

.issue-owner__dept {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.issue-due {
  display: flex;
  flex-direction: column;
  gap: 4px;
  align-items: flex-start;
  font-size: var(--font-size-sm);
}

.overdue-tag {
  padding: 1px 6px;
  color: var(--color-danger);
  font-size: 11px;
  background: var(--color-danger-bg);
  border-radius: 4px;
}

.q-tag {
  display: inline-block;
  padding: 1px 8px;
  font-size: 11px;
  line-height: 1.6;
  white-space: nowrap;
  border-radius: 4px;
}

.q-tag.is-danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.q-tag.is-warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.q-tag.is-info {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.q-tag.is-review {
  color: var(--chart-4);
  background: color-mix(in srgb, var(--chart-4) 12%, transparent);
}

.q-tag.is-success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.issue-panel__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 14px;
}
</style>

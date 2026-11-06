<script setup lang="ts">
import type {
  EventListItem,
  EventListQuery,
  EventListRiskLevel,
  EventListStats,
  EventListStatus,
  EventListTriageLevel,
  EventStatusAction,
} from '@/features/emergency-dispatch/event-list/types/event'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ref } from 'vue'
import { useTable } from '@/composables/useTable'
import { closeEvent } from '@/features/emergency-dispatch/event-list/api/event-close-api'
import EventCreateDialog from '@/features/emergency-dispatch/event-list/components/EventCreateDialog.vue'
import EventDetailDrawer from '@/features/emergency-dispatch/event-list/components/EventDetailDrawer.vue'
import EventEditDialog from '@/features/emergency-dispatch/event-list/components/EventEditDialog.vue'
import { advanceEventStatus, fetchEventListPage, voidEvent } from '@/shared/api/event-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

type Tone = 'red' | 'orange' | 'blue' | 'gray' | 'green'
type ActionKind = 'advance' | 'close' | 'void'

interface Meta {
  label: string
  tone: Tone
}

const STATUS_META: Record<EventListStatus, Meta> = {
  ACCEPTED: { label: '已接警', tone: 'blue' },
  DISPATCHED: { label: '已出车', tone: 'orange' },
  ON_SCENE: { label: '已到场', tone: 'orange' },
  TRANSPORTING: { label: '转运中', tone: 'blue' },
  ARRIVED: { label: '已到院', tone: 'green' },
  CLOSED: { label: '已关闭', tone: 'gray' },
}

const TRIAGE_META: Record<EventListTriageLevel, Meta> = {
  I: { label: 'Ⅰ级', tone: 'red' },
  II: { label: 'Ⅱ级', tone: 'red' },
  III: { label: 'Ⅲ级', tone: 'blue' },
  IV: { label: 'Ⅳ级', tone: 'green' },
}

const RISK_META: Record<EventListRiskLevel, Meta> = {
  HIGH: { label: '高风险', tone: 'red' },
  MEDIUM: { label: '中风险', tone: 'orange' },
  LOW: { label: '低风险', tone: 'blue' },
}

const STATUS_OPTIONS = (Object.keys(STATUS_META) as EventListStatus[]).map((value) => ({
  value,
  label: STATUS_META[value].label,
}))

const RISK_OPTIONS = (Object.keys(RISK_META) as EventListRiskLevel[]).map((value) => ({
  value,
  label: RISK_META[value].label,
}))

const PROGRESS_STEPS = ['接警', '出车', '到场', '转运', '到院']

const STATUS_STEP: Record<EventListStatus, number> = {
  ACCEPTED: 0,
  DISPATCHED: 1,
  ON_SCENE: 2,
  TRANSPORTING: 3,
  ARRIVED: 4,
  CLOSED: 4,
}

/** 当前状态对应的下一个推进动作；已到院后由「关闭」按钮收尾 */
const NEXT_ACTION: Record<EventListStatus, EventStatusAction | null> = {
  ACCEPTED: 'DISPATCH',
  DISPATCHED: 'ARRIVE_SCENE',
  ON_SCENE: 'START_TRANSPORT',
  TRANSPORTING: 'ARRIVE_HOSPITAL',
  ARRIVED: null,
  CLOSED: null,
}

const stats = ref<EventListStats>({
  inProgressCount: 0,
  pendingDispatchCount: 0,
  closedTodayCount: 0,
})
const updatedAt = ref(formatDate(new Date(), 'YYYY-MM-DD HH:mm'))
const createVisible = ref(false)
const editVisible = ref(false)
const editRow = ref<EventListItem | null>(null)
const detailVisible = ref(false)
const detailId = ref<string | null>(null)
const busy = ref<{ id: string; kind: ActionKind } | null>(null)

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
} = useTable<EventListItem, EventListQuery>({
  defaultQuery: { keyword: '', status: '', riskLevel: '' },
  fetchFn: async (params) => {
    const page = await fetchEventListPage(params)
    stats.value = page.stats
    updatedAt.value = formatDate(new Date(), 'YYYY-MM-DD HH:mm')
    return page
  },
})

function statusMeta(row: EventListItem) {
  return STATUS_META[row.status]
}

function triageMeta(row: EventListItem): Meta {
  if (!row.triageLevel) {
    return { label: '—', tone: 'gray' }
  }
  return TRIAGE_META[row.triageLevel]
}

function riskMeta(row: EventListItem) {
  return RISK_META[row.riskLevel]
}

function stageIndex(row: EventListItem) {
  return STATUS_STEP[row.status]
}

function nextAction(row: EventListItem) {
  return NEXT_ACTION[row.status]
}

function dateText(value: string) {
  return formatDate(value, 'YYYY-MM-DD')
}

function timeText(value: string) {
  return formatDate(value, 'HH:mm')
}

function handleCreate() {
  createVisible.value = true
}

async function handleCreated() {
  ElMessage.success('新增急救事件成功（演示）')
  await refresh()
}

function handleDetail(row: EventListItem) {
  detailId.value = row.id
  detailVisible.value = true
}

function handleEdit(row: EventListItem) {
  editRow.value = row
  editVisible.value = true
}

async function handleAdvance(row: EventListItem) {
  const action = NEXT_ACTION[row.status]
  if (!action || busy.value) {
    return
  }
  busy.value = { id: row.id, kind: 'advance' }
  try {
    await advanceEventStatus(row.id, action)
    ElMessage.success('状态推进成功')
    await refresh()
  } catch (error) {
    showActionError(error)
  } finally {
    busy.value = null
  }
}

async function handleClose(row: EventListItem) {
  if (busy.value) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认关闭事件「${row.eventNo}」？关闭后不再允许状态推进。`,
      '关闭事件',
      {
        confirmButtonText: '确认关闭',
        cancelButtonText: '取消',
        type: 'warning',
      },
    )
  } catch {
    return
  }
  if (busy.value) {
    return
  }
  busy.value = { id: row.id, kind: 'close' }
  try {
    await closeEvent(row.id)
    ElMessage.success('关闭成功')
    await refresh()
  } catch (error) {
    showActionError(error)
  } finally {
    busy.value = null
  }
}

async function handleVoid(row: EventListItem) {
  if (busy.value) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认作废事件「${row.eventNo}」？作废后保留痕迹，不再参与推进。`,
      '作废事件',
      { confirmButtonText: '作废', cancelButtonText: '取消', type: 'warning' },
    )
  } catch {
    return
  }
  if (busy.value) {
    return
  }
  busy.value = { id: row.id, kind: 'void' }
  try {
    await voidEvent(row.id)
    ElMessage.success('事件已作废')
    await refresh()
  } catch (error) {
    showActionError(error)
  } finally {
    busy.value = null
  }
}
</script>

<template>
  <section class="feature-page event-page">
    <header class="event-page__head">
      <h1 class="event-page__title">事件列表</h1>
      <span class="event-page__summary">
        共 {{ total }} 条 · 进行中 {{ stats.inProgressCount }} · 待派车
        {{ stats.pendingDispatchCount }} · 今日已关闭 {{ stats.closedTodayCount }} · 更新
        {{ updatedAt }}
      </span>
    </header>

    <div class="event-page__filter">
      <div class="event-filter">
        <el-input
          v-model="query.keyword"
          class="event-filter__input"
          placeholder="主诉关键字"
          clearable
          @input="searchDebounced"
        />
        <el-select
          v-model="query.status"
          class="event-filter__select"
          placeholder="事件状态"
          clearable
          @change="search"
        >
          <el-option
            v-for="item in STATUS_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-select
          v-model="query.riskLevel"
          class="event-filter__select"
          placeholder="风险"
          clearable
          @change="search"
        >
          <el-option
            v-for="item in RISK_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </div>
      <div class="event-filter__actions">
        <el-button type="info" @click="reset"> 重置 </el-button>
        <el-button :loading="loading" @click="refresh"> 刷新 </el-button>
        <el-button type="primary" @click="handleCreate"> 新增急救事件 </el-button>
      </div>
    </div>

    <div v-loading="loading" class="event-page__table">
      <el-table :data="list" row-key="id" border empty-text="暂无事件">
        <el-table-column label="事件编号" min-width="115">
          <template #default="{ row }">
            <div class="event-no">
              <span class="event-no__code">{{ row.eventNo }}</span>
              <span class="event-no__status">{{ statusMeta(row).label }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="chiefComplaint" label="主诉" min-width="140" />
        <el-table-column prop="targetOrgName" label="目标机构" min-width="130" />
        <el-table-column label="分诊" width="76">
          <template #default="{ row }">
            <span class="pill" :class="`pill--${triageMeta(row).tone}`">
              {{ triageMeta(row).label }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="风险" width="88">
          <template #default="{ row }">
            <span class="pill pill--dot" :class="`pill--${riskMeta(row).tone}`">
              {{ riskMeta(row).label }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="呼叫时间" width="96">
          <template #default="{ row }">
            <div class="datetime">
              <span>{{ dateText(row.callTime) }}</span>
              <span>{{ timeText(row.callTime) }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="患者" min-width="120">
          <template #default="{ row }">
            <div v-if="row.patient" class="cell-stack">
              <span>{{ row.patient.name }}</span>
              <span v-if="row.patient.patientNo" class="cell-stack__sub">
                {{ row.patient.patientNo }}
              </span>
            </div>
            <span v-else class="is-empty">—</span>
          </template>
        </el-table-column>
        <el-table-column label="处置进度" min-width="210">
          <template #default="{ row }">
            <div class="progress-track">
              <template v-for="(step, index) in PROGRESS_STEPS" :key="step">
                <span class="progress-step" :class="{ 'is-done': index <= stageIndex(row) }">
                  <span class="progress-step__dot" />
                  <span class="progress-step__label">{{ step }}</span>
                </span>
                <span
                  v-if="index < PROGRESS_STEPS.length - 1"
                  class="progress-line"
                  :class="{ 'is-done': index < stageIndex(row) }"
                />
              </template>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="260" fixed="right">
          <template #default="{ row }">
            <div class="row-actions">
              <el-button link type="primary" :disabled="busy !== null" @click="handleDetail(row)">
                详情
              </el-button>
              <el-button
                v-if="row.status !== 'CLOSED'"
                link
                type="primary"
                :disabled="busy !== null"
                @click="handleEdit(row)"
              >
                修改
              </el-button>
              <el-button
                v-if="nextAction(row)"
                link
                type="primary"
                :loading="busy?.id === row.id && busy?.kind === 'advance'"
                :disabled="busy !== null"
                @click="handleAdvance(row)"
              >
                推进
              </el-button>
              <el-button
                v-if="row.status !== 'CLOSED'"
                link
                type="warning"
                :loading="busy?.id === row.id && busy?.kind === 'close'"
                :disabled="busy !== null"
                @click="handleClose(row)"
              >
                关闭
              </el-button>
              <el-button
                v-if="row.status !== 'CLOSED'"
                link
                type="danger"
                :loading="busy?.id === row.id && busy?.kind === 'void'"
                :disabled="busy !== null"
                @click="handleVoid(row)"
              >
                作废
              </el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>

      <div class="event-page__pager">
        <el-pagination
          background
          layout="total, sizes, prev, pager, next, jumper"
          :total="total"
          :current-page="pageNum"
          :page-size="pageSize"
          :page-sizes="[10, 20, 50]"
          @current-change="handlePageChange"
          @size-change="handlePageSizeChange"
        />
      </div>
    </div>

    <EventCreateDialog v-model="createVisible" @created="handleCreated" />
    <EventEditDialog v-model="editVisible" :row="editRow" @updated="refresh" />
    <EventDetailDrawer v-model="detailVisible" :event-id="detailId" />
  </section>
</template>

<style scoped lang="scss">
.event-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);
}

.event-page__title {
  margin: 0;
  font-size: var(--font-size-xl);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.event-page__summary {
  flex: none;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.event-page__filter {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-lg);
  padding: var(--spacing-md) var(--spacing-lg);
  margin-bottom: var(--spacing-md);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.event-filter {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
}

.event-filter__input {
  width: 150px;
}

.event-filter__select {
  width: 120px;
}

.event-filter__actions {
  display: flex;
  flex: none;
  align-items: center;
  gap: var(--spacing-sm);
}

.event-page__table {
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.event-page__table :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-sm);
}

.event-page__table :deep(.el-table th.el-table__cell) {
  height: 44px;
  padding: 8px 0;
  font-weight: 600;
}

.event-page__table :deep(.el-table td.el-table__cell) {
  padding: 14px 0;
}

.event-page__table :deep(.el-table .cell) {
  padding: 0 12px;
  line-height: 1.5;
  word-break: break-word;
}

.event-page__pager {
  display: flex;
  justify-content: flex-end;
  padding: var(--spacing-md) var(--spacing-lg);
}

.event-no {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.event-no__code {
  font-weight: 600;
  word-break: break-all;
}

.event-no__status {
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.cell-stack {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.cell-stack__sub {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.datetime {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.pill--dot::before {
  width: 5px;
  height: 5px;
  background: currentcolor;
  border-radius: 50%;
  content: '';
}

.pill--red {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.pill--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.pill--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}

.pill--gray {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.pill--green {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.progress-track {
  display: flex;
  align-items: flex-start;
}

.progress-step {
  display: flex;
  flex: none;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}

.progress-step__dot {
  width: 8px;
  height: 8px;
  background: var(--color-border-strong);
  border-radius: 50%;
}

.progress-step__label {
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
  white-space: nowrap;
}

.progress-step.is-done .progress-step__dot {
  background: var(--color-secondary);
}

.progress-step.is-done .progress-step__label {
  color: var(--color-secondary);
}

.progress-line {
  flex: 1;
  min-width: 12px;
  height: 1px;
  margin-top: 4px;
  background: var(--color-border);
}

.progress-line.is-done {
  background: var(--color-secondary);
}

.row-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 var(--spacing-sm);
}

.row-actions :deep(.el-button + .el-button) {
  margin-left: 0;
}

.is-empty {
  color: var(--color-text-placeholder);
}
</style>

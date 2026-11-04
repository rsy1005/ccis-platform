<script setup lang="ts">
import type {
  EventRow,
  EventStage,
  EventStatus,
  RiskLevel,
  TriageLevel,
} from '@/features/emergency-dispatch/event-list/types/event'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { useDebounceFn } from '@/composables/useDebounce'
import { closeEvent } from '@/features/emergency-dispatch/event-list/api/event-close-api'
import EventCreateDialog from '@/features/emergency-dispatch/event-list/components/EventCreateDialog.vue'
import EventDetailDrawer from '@/features/emergency-dispatch/event-list/components/EventDetailDrawer.vue'
import EventEditDialog from '@/features/emergency-dispatch/event-list/components/EventEditDialog.vue'
import { advanceEventStage, voidEvent } from '@/shared/api/event-api'
import { fetchEventList } from '@/shared/api/event-list-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

type Tone = 'red' | 'orange' | 'blue' | 'gray' | 'green'

interface Meta {
  label: string
  tone: Tone
}

const TRIAGE_META: Record<TriageLevel, Meta> = {
  I: { label: 'Ⅰ级', tone: 'red' },
  II: { label: 'Ⅱ级', tone: 'red' },
  III: { label: 'Ⅲ级', tone: 'blue' },
}

const STAGE_META: Record<EventStage, Meta> = {
  received: { label: '接警', tone: 'blue' },
  dispatched: { label: '出车', tone: 'orange' },
  on_scene: { label: '到场', tone: 'orange' },
  transferring: { label: '转运', tone: 'blue' },
  arrived: { label: '到院', tone: 'green' },
}

const RISK_META: Record<RiskLevel, Meta> = {
  high: { label: '高风险', tone: 'red' },
  medium: { label: '中风险', tone: 'orange' },
  low: { label: '低风险', tone: 'blue' },
}

const EVENT_STATUS_LABELS: Record<EventStatus, string> = {
  ongoing: '进行中',
  closed: '已关闭',
  voided: '已作废',
}

const TRIAGE_OPTIONS = Object.entries(TRIAGE_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const STAGE_OPTIONS = Object.entries(STAGE_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const RISK_OPTIONS = Object.entries(RISK_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const PROGRESS_STEPS = ['接警', '出车', '到场', '转运', '到院']

const STAGE_STEP: Record<EventStage, number> = {
  received: 0,
  dispatched: 1,
  on_scene: 2,
  transferring: 3,
  arrived: 4,
}

const query = ref({ keyword: '', triage: '', stage: '', risk: '' })
const appliedKeyword = ref('')
const events = ref<EventRow[]>([])
const loading = ref(false)
const updatedAt = ref(formatDate(new Date(), 'YYYY-MM-DD HH:mm'))
const createVisible = ref(false)
const detailVisible = ref(false)
const editVisible = ref(false)
const currentRow = ref<EventRow | null>(null)
const detailId = ref<number | null>(null)

const applyKeyword = useDebounceFn(() => {
  appliedKeyword.value = query.value.keyword.trim()
}, 300)

const filteredRows = computed(() =>
  events.value.filter((row) => {
    if (appliedKeyword.value && !row.eventNo.includes(appliedKeyword.value)) {
      return false
    }
    if (query.value.triage && row.triageLevel !== query.value.triage) {
      return false
    }
    if (query.value.stage && row.stage !== query.value.stage) {
      return false
    }
    if (query.value.risk && row.riskLevel !== query.value.risk) {
      return false
    }
    return true
  }),
)

const ongoingCount = computed(
  () => filteredRows.value.filter((row) => row.status === 'ongoing').length,
)

onMounted(() => {
  void load()
})

async function load() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    events.value = await fetchEventList()
    updatedAt.value = formatDate(new Date(), 'YYYY-MM-DD HH:mm')
  } finally {
    loading.value = false
  }
}

function resetQuery() {
  query.value = { keyword: '', triage: '', stage: '', risk: '' }
  appliedKeyword.value = ''
}

function triageMeta(row: EventRow) {
  return TRIAGE_META[row.triageLevel]
}

function stageMeta(row: EventRow) {
  return STAGE_META[row.stage]
}

function riskMeta(row: EventRow) {
  return RISK_META[row.riskLevel]
}

function stageIndex(row: EventRow) {
  return STAGE_STEP[row.stage]
}

function statusLabel(status: EventStatus) {
  return EVENT_STATUS_LABELS[status]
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
  await load()
}

function handleDetail(row: EventRow) {
  detailId.value = row.id
  detailVisible.value = true
}

function handleEdit(row: EventRow) {
  currentRow.value = row
  editVisible.value = true
}

async function handleUpdated() {
  await load()
}

async function handleAdvance(row: EventRow) {
  await advanceEventStage(row.id)
  ElMessage.success('状态已推进（演示）')
  await load()
}

async function handleClose(row: EventRow) {
  try {
    await ElMessageBox.confirm(`确认关闭事件「${row.eventNo}」？关闭后不再接受推进。`, '关闭事件', {
      confirmButtonText: '确认关闭',
      cancelButtonText: '取消',
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await closeEvent(row.id)
    row.status = 'closed'
    updatedAt.value = formatDate(new Date(), 'YYYY-MM-DD HH:mm')
    ElMessage.success('事件已关闭')
  } catch (error) {
    showActionError(error)
  }
}

async function handleVoid(row: EventRow) {
  try {
    await ElMessageBox.confirm(
      `确认作废事件「${row.eventNo}」？作废后保留痕迹，不再参与推进。`,
      '作废事件',
      { confirmButtonText: '作废', cancelButtonText: '取消', type: 'warning' },
    )
  } catch {
    return
  }
  try {
    await voidEvent(row.id)
    ElMessage.success('事件已作废')
    await load()
  } catch (error) {
    showActionError(error)
  }
}
</script>

<template>
  <section class="feature-page event-page">
    <header class="event-page__head">
      <h1 class="event-page__title">事件列表</h1>
      <span class="event-page__summary">
        共 {{ filteredRows.length }} 条 · 本页进行中 {{ ongoingCount }} · 更新 {{ updatedAt }}
      </span>
    </header>

    <div class="event-page__filter">
      <div class="event-filter">
        <el-input
          v-model="query.keyword"
          class="event-filter__input"
          placeholder="事件编号"
          clearable
          @input="applyKeyword"
        />
        <el-select v-model="query.triage" class="event-filter__select" placeholder="分诊" clearable>
          <el-option
            v-for="item in TRIAGE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-select v-model="query.stage" class="event-filter__select" placeholder="阶段" clearable>
          <el-option
            v-for="item in STAGE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-select v-model="query.risk" class="event-filter__select" placeholder="风险" clearable>
          <el-option
            v-for="item in RISK_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-button link type="info" @click="resetQuery"> 重置 </el-button>
      </div>
      <div class="event-filter__actions">
        <el-button :loading="loading" @click="load"> 刷新 </el-button>
        <el-button type="primary" @click="handleCreate"> 新增急救事件 </el-button>
      </div>
    </div>

    <div v-loading="loading" class="event-page__table">
      <el-table :data="filteredRows" row-key="id" border empty-text="暂无事件">
        <el-table-column label="事件编号" min-width="115">
          <template #default="{ row }">
            <div class="event-no">
              <span class="event-no__code">{{ row.eventNo }}</span>
              <span class="event-no__status">{{ statusLabel(row.status) }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="主诉/拟诊" min-width="100">
          <template #default="{ row }">
            <div class="cell-stack">
              <span>{{ row.chiefComplaint }}</span>
              <span v-if="row.provisionalDiagnosis" class="cell-stack__sub">
                {{ row.provisionalDiagnosis }}
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="address" label="现场地址" min-width="105" />
        <el-table-column prop="organizationName" label="受理机构" min-width="105" />
        <el-table-column label="分诊" width="76">
          <template #default="{ row }">
            <span class="pill" :class="`pill--${triageMeta(row).tone}`">
              {{ triageMeta(row).label }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="阶段" width="82">
          <template #default="{ row }">
            <span class="pill pill--dot" :class="`pill--${stageMeta(row).tone}`">
              {{ stageMeta(row).label }}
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
        <el-table-column label="发生时间" width="96">
          <template #default="{ row }">
            <div class="datetime">
              <span>{{ dateText(row.occurredAt) }}</span>
              <span>{{ timeText(row.occurredAt) }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="预计到院" width="96">
          <template #default="{ row }">
            <div v-if="row.expectedArrivalAt" class="datetime">
              <span>{{ dateText(row.expectedArrivalAt) }}</span>
              <span>{{ timeText(row.expectedArrivalAt) }}</span>
            </div>
            <span v-else class="is-empty">—</span>
          </template>
        </el-table-column>
        <el-table-column label="患者" min-width="120">
          <template #default="{ row }">
            <div v-if="row.patientName" class="cell-stack">
              <span>{{ row.patientName }}</span>
              <span v-if="row.patientNo" class="cell-stack__sub">{{ row.patientNo }}</span>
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
        <el-table-column label="操作" width="340" fixed="right">
          <template #default="{ row }">
            <div class="row-actions">
              <el-button link type="primary" @click="handleDetail(row)"> 详情 </el-button>
              <el-button
                v-if="row.status === 'ongoing' && row.stage !== 'arrived'"
                link
                type="primary"
                @click="handleAdvance(row)"
              >
                推进
              </el-button>
              <el-button
                v-if="row.status === 'ongoing'"
                link
                type="primary"
                @click="handleEdit(row)"
              >
                编辑
              </el-button>
              <el-button
                v-if="row.status === 'ongoing'"
                link
                type="warning"
                @click="handleClose(row)"
              >
                关闭
              </el-button>
              <el-button
                v-if="row.status === 'ongoing'"
                link
                type="danger"
                @click="handleVoid(row)"
              >
                作废
              </el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <EventCreateDialog v-model="createVisible" @created="handleCreated" />
    <EventDetailDrawer v-model="detailVisible" :event-id="detailId" />
    <EventEditDialog v-model="editVisible" :row="currentRow" @updated="handleUpdated" />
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

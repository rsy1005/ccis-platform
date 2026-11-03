<script setup lang="ts">
import type { ClinicalTag, PatientTag } from '@/features/handover-center/types/handover-patient'
import type { HandoverUnit, ShiftCode } from '@/features/handover-center/types/handover-unit'
import type {
  HandoverSettings,
  LedgerPatient,
  PatientHandoverRecord,
  SpecialCandidate,
  UnitStats,
} from '@/shared/api/handover-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import {
  currentShiftWindow,
  getShiftWindow,
  isBefore,
  isWithin,
} from '@/composables/useShiftWindow'
import { SPECIAL_TAG_LABELS } from '@/features/handover-center/constants/special-patient-rules'
import {
  CLINICAL_TAG_LABELS,
  CLINICAL_TAGS,
} from '@/features/handover-center/types/handover-patient'
import { HANDOVER_UNITS } from '@/features/handover-center/types/handover-unit'
import {
  addPatientEvent,
  batchSpecialPatients,
  fetchHandoverSettings,
  fetchLedgerPatient,
  fetchLedgerPatients,
  fetchLedgerStats,
  fetchPatientHandoverRecords,
  fetchPendingAdmits,
  fetchSpecialCandidates,
  findHandoverPatientByEmergencyId,
  handoverBusinessDate,
  pendingAdmitAction,
} from '@/shared/api/handover-api'
import { usePermissionStore } from '@/stores/permission-store'
import LedgerStatsBar from './components/LedgerStatsBar.vue'
import LedgerToolbar from './components/LedgerToolbar.vue'
import PatientBedCard from './components/PatientBedCard.vue'
import PatientDetailDrawer from './components/PatientDetailDrawer.vue'
import PatientImportDialog from './components/PatientImportDialog.vue'
import PendingAdmitPool from './components/PendingAdmitPool.vue'
import SpecialCandidateBar from './components/SpecialCandidateBar.vue'
import TransferUnitDialog from './components/TransferUnitDialog.vue'

type LedgerFilter = 'ALL' | 'EXISTING' | 'ADMITTED' | 'LEFT'
type PatientActionKind = 'TRANSFER' | 'DISCHARGE' | 'TRANSFER_DEPT' | 'DEATH' | 'EICU' | 'RESCUE'

interface LocalActionLog {
  id: string
  patientId: string
  patientName: string
  label: string
  at: string
}

const FILTER_LABELS: Record<LedgerFilter, string> = {
  ALL: '全部在区',
  EXISTING: '原有人数',
  ADMITTED: '新入人数',
  LEFT: '离开人数',
}

const DESTINATION_BY_UNIT: Record<HandoverUnit, string> = {
  RESCUE: 'DST_RESCUE',
  OBSERVE: 'DST_OBSERVE',
  FEVER: 'DST_TRANSFER',
  EICU: 'DST_EICU',
}

const route = useRoute()
const router = useRouter()
const permission = usePermissionStore()
const { label: unitLabel } = useDict('handover_unit')

const unit = ref<HandoverUnit>(resolveUnit(route.query.unit))
const businessDate = ref(handoverBusinessDate)
const shift = ref<ShiftCode>(currentShiftWindow().shiftCode)
const filter = ref<LedgerFilter>('ALL')

const stats = ref<UnitStats | null>(null)
const settings = ref<HandoverSettings | null>(null)
const patients = ref<LedgerPatient[]>([])
const pending = ref<LedgerPatient[]>([])
const candidates = ref<SpecialCandidate[]>([])
const careFilter = ref<ClinicalTag | ''>('')

const selectionMode = ref(false)
const selectedIds = ref<string[]>([])

const recordsVisible = ref(false)
const recordsLoading = ref(false)
const recordsPatient = ref<LedgerPatient | null>(null)
const records = ref<PatientHandoverRecord[]>([])

const careTagOptions = computed(() =>
  CLINICAL_TAGS.map((tag) => ({ value: tag, label: CLINICAL_TAG_LABELS[tag] })),
)

const statsLoading = ref(false)
const settingsLoading = ref(false)
const patientsLoading = ref(false)
const pendingLoading = ref(false)
const candidatesLoading = ref(false)
const actionLoading = ref(false)
const detailLoading = ref(false)

const drawerVisible = ref(false)
const importVisible = ref(false)
const activePatient = ref<LedgerPatient | null>(null)
const highlightId = ref('')
const logs = ref<LocalActionLog[]>([])

const transferVisible = ref(false)
const transferPatient = ref<LedgerPatient | null>(null)
const transferTarget = ref<HandoverUnit | ''>('')

const canFillDoctor = permission.has('handover:fill:doctor')
const canManageTags =
  permission.has('handover:fill:doctor') || permission.has('handover:fill:nurse')

const beds = computed(() => (settings.value ? settings.value.unitBeds[unit.value] : 0))
const shiftWindow = computed(() => getShiftWindow(businessDate.value, shift.value))

const pendingPatients = computed(() => pending.value)

const visiblePatients = computed(() => {
  const inUnit = patients.value.filter((patient) => patient.status === 'IN_UNIT')
  const byCare = careFilter.value
    ? inUnit.filter((patient) => patient.careTags.includes(careFilter.value as ClinicalTag))
    : inUnit
  if (filter.value === 'EXISTING') {
    return byCare.filter((patient) => isBefore(patient.admittedAt, shiftWindow.value))
  }
  if (filter.value === 'ADMITTED') {
    return byCare.filter((patient) => isWithin(patient.admittedAt, shiftWindow.value))
  }
  if (filter.value === 'LEFT') {
    return []
  }
  return byCare
})

const transferOptions = computed(() =>
  HANDOVER_UNITS.filter((item) => item !== transferPatient.value?.unit),
)

watch(unit, () => {
  filter.value = 'ALL'
  careFilter.value = ''
  selectedIds.value = []
  void reload()
})

watch([businessDate, shift], () => {
  filter.value = 'ALL'
  void loadStats()
})

onMounted(async () => {
  await loadSettings()
  await reload()
  const id = resolveQuery(route.query.patientId)
  if (id) {
    await openInitialPatient(id)
  }
})

function resolveQuery(value: unknown): string {
  if (Array.isArray(value)) {
    return String(value[0] ?? '')
  }
  return value ? String(value) : ''
}

function resolveUnit(value: unknown): HandoverUnit {
  const raw = Array.isArray(value) ? value[0] : value
  return HANDOVER_UNITS.includes(raw as HandoverUnit) ? (raw as HandoverUnit) : 'RESCUE'
}

async function loadSettings() {
  settingsLoading.value = true
  try {
    settings.value = await fetchHandoverSettings()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '交班设置加载失败')
  } finally {
    settingsLoading.value = false
  }
}

async function loadStats() {
  statsLoading.value = true
  try {
    stats.value = await fetchLedgerStats(unit.value, businessDate.value, shift.value)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '台账统计加载失败')
  } finally {
    statsLoading.value = false
  }
}

async function loadPatients() {
  patientsLoading.value = true
  try {
    patients.value = await fetchLedgerPatients(unit.value, businessDate.value, shift.value)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '在区患者加载失败')
  } finally {
    patientsLoading.value = false
  }
}

async function loadPending() {
  pendingLoading.value = true
  try {
    pending.value = await fetchPendingAdmits(unit.value)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '待入区患者加载失败')
  } finally {
    pendingLoading.value = false
  }
}

async function loadCandidates() {
  candidatesLoading.value = true
  try {
    candidates.value = await fetchSpecialCandidates(unit.value)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '特殊患者候选加载失败')
  } finally {
    candidatesLoading.value = false
  }
}

async function reload() {
  await Promise.all([loadStats(), loadPatients(), loadPending(), loadCandidates()])
}

async function refreshAll() {
  await Promise.all([loadStats(), loadPatients(), loadPending(), loadCandidates()])
}

function openPatient(patient: LedgerPatient) {
  activePatient.value = patient
  highlightId.value = patient.id
  drawerVisible.value = true
  void refreshActivePatient(patient.id)
}

async function refreshActivePatient(id: string) {
  detailLoading.value = true
  try {
    const latest = await fetchLedgerPatient(id)
    if (latest) {
      activePatient.value = latest
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '患者详情加载失败')
  } finally {
    detailLoading.value = false
  }
}

async function openInitialPatient(id: string) {
  detailLoading.value = true
  try {
    const patient = await fetchLedgerPatient(id)
    if (patient) {
      openPatient(patient)
      return
    }
    const fallback = findHandoverPatientByEmergencyId(Number(id))
    if (fallback) {
      openPatient(fallback)
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '患者详情加载失败')
  } finally {
    detailLoading.value = false
  }
}

function pushLog(patient: LedgerPatient, label: string) {
  logs.value.unshift({
    id: `log-${Date.now()}-${logs.value.length}`,
    patientId: patient.id,
    patientName: patient.name,
    label,
    at: new Date().toISOString(),
  })
}

type PendingAdmitActionLike = 'CONFIRM' | 'HOLD' | 'RETURN_ER' | 'TRANSFER_OTHER'

const PENDING_ACTION_LABELS_LOCAL: Record<PendingAdmitActionLike, string> = {
  CONFIRM: '确认入区',
  HOLD: '暂缓',
  RETURN_ER: '退回急诊',
  TRANSFER_OTHER: '转其他单元',
}

async function handlePendingAction(
  action: PendingAdmitActionLike,
  patient: LedgerPatient,
  payload?: { unit?: HandoverUnit; reason?: string },
) {
  await runPendingAction(action, patient, payload)
}

async function runPendingAction(
  action: PendingAdmitActionLike,
  patient: LedgerPatient,
  payload?: { unit?: HandoverUnit; reason?: string },
) {
  if (actionLoading.value) {
    return
  }
  actionLoading.value = true
  try {
    const updated = await pendingAdmitAction(patient.id, action, payload)
    pushLog(updated, PENDING_ACTION_LABELS_LOCAL[action])
    ElMessage.success(`${patient.name} 已${PENDING_ACTION_LABELS_LOCAL[action]}`)
    await refreshAll()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '待入区处置失败')
  } finally {
    actionLoading.value = false
  }
}

function handleAction(kind: PatientActionKind, patient: LedgerPatient) {
  if (kind === 'TRANSFER') {
    transferPatient.value = patient
    transferTarget.value = ''
    transferVisible.value = true
    return
  }
  void runAction(patient, kind)
}

function confirmTransfer() {
  const patient = transferPatient.value
  if (!patient) {
    return
  }
  if (!transferTarget.value) {
    ElMessage.warning('请选择目标单元')
    return
  }
  transferVisible.value = false
  void runAction(patient, 'TRANSFER', transferTarget.value)
}

function actionText(kind: PatientActionKind) {
  if (kind === 'DISCHARGE') {
    return '离院'
  }
  if (kind === 'DEATH') {
    return '死亡'
  }
  if (kind === 'TRANSFER_DEPT') {
    return '转科'
  }
  if (kind === 'EICU') {
    return '转 EICU'
  }
  if (kind === 'RESCUE') {
    return '转抢救区'
  }
  return '转入其他单元'
}

async function applyAction(patient: LedgerPatient, kind: PatientActionKind, target?: HandoverUnit) {
  if (kind === 'DISCHARGE') {
    await addPatientEvent(patient.id, { type: 'DISCHARGE', destination: 'DST_DISCHARGE' })
    return '离院'
  }
  if (kind === 'DEATH') {
    await addPatientEvent(patient.id, { type: 'DEATH', destination: 'DST_DEATH' })
    return '死亡'
  }
  if (kind === 'TRANSFER_DEPT') {
    await addPatientEvent(patient.id, { type: 'TRANSFER_DEPT', destination: 'DST_WARD' })
    return '转科'
  }
  const targetUnit = kind === 'EICU' ? 'EICU' : kind === 'RESCUE' ? 'RESCUE' : target
  if (!targetUnit) {
    throw new Error('缺少目标单元')
  }
  await addPatientEvent(patient.id, {
    type: 'TRANSFER_OUT',
    destination: DESTINATION_BY_UNIT[targetUnit],
    targetUnit,
  })
  await addPatientEvent(patient.id, { type: 'TRANSFER_IN', targetUnit })
  return `转入${unitLabel(targetUnit)}`
}

async function runAction(patient: LedgerPatient, kind: PatientActionKind, target?: HandoverUnit) {
  if (actionLoading.value) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认对 ${patient.name}（${patient.bedNo}）执行「${actionText(kind)}」？`,
      '操作确认',
      { type: 'warning', confirmButtonText: '确认', cancelButtonText: '取消' },
    )
  } catch {
    return
  }
  actionLoading.value = true
  try {
    const label = await applyAction(patient, kind, target)
    pushLog(patient, label)
    ElMessage.success(`${label}成功`)
    await refreshAll()
    if (activePatient.value?.id === patient.id) {
      await refreshActivePatient(patient.id)
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : `${actionText(kind)}失败`)
  } finally {
    actionLoading.value = false
  }
}

async function handleTagAdd(tag: PatientTag) {
  if (!activePatient.value) {
    return
  }
  await changeTag(activePatient.value, tag, 'TAG_ADD')
}

async function handleTagRemove(tag: PatientTag) {
  if (!activePatient.value) {
    return
  }
  await changeTag(activePatient.value, tag, 'TAG_REMOVE')
}

async function changeTag(patient: LedgerPatient, tag: PatientTag, type: 'TAG_ADD' | 'TAG_REMOVE') {
  actionLoading.value = true
  try {
    await addPatientEvent(patient.id, { type, tag })
    const tagText = SPECIAL_TAG_LABELS[tag] ?? tag
    pushLog(patient, type === 'TAG_ADD' ? `添加标签：${tagText}` : `移除标签：${tagText}`)
    ElMessage.success(type === 'TAG_ADD' ? '标签已添加' : '标签已移除')
    await loadPatients()
    await refreshActivePatient(patient.id)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '标签更新失败')
  } finally {
    actionLoading.value = false
  }
}

async function openSpecial(patient: LedgerPatient) {
  await router.push({ name: 'handover-special', params: { patientId: patient.id } })
}

async function openCandidate(patientId: string) {
  await router.push({ name: 'handover-special', params: { patientId } })
}

async function batchAddSpecial(patientIds: string[]) {
  if (!patientIds.length) {
    return
  }
  try {
    const result = await batchSpecialPatients(patientIds, unit.value, shift.value)
    ElMessage.success(`已纳入 ${result.added} 位特殊患者`)
    await refreshAll()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '批量纳入失败')
  }
}

function toggleSelectionMode() {
  selectionMode.value = !selectionMode.value
  selectedIds.value = []
}

function toggleSelect(patient: LedgerPatient) {
  const index = selectedIds.value.indexOf(patient.id)
  if (index >= 0) {
    selectedIds.value.splice(index, 1)
    return
  }
  selectedIds.value.push(patient.id)
}

async function bringToWorkbench() {
  if (!selectedIds.value.length) {
    ElMessage.warning('请先勾选患者')
    return
  }
  await router.push({
    name: 'handover',
    query: {
      unit: unit.value,
      shift: shift.value,
      ids: selectedIds.value.join(','),
    },
  })
}

async function openRecords(patient: LedgerPatient) {
  recordsPatient.value = patient
  recordsVisible.value = true
  recordsLoading.value = true
  try {
    records.value = await fetchPatientHandoverRecords(patient.id)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '交班记录加载失败')
  } finally {
    recordsLoading.value = false
  }
}

async function openRecordSheet(sheetId: string) {
  recordsVisible.value = false
  await router.push({ name: 'handover-shift', params: { sheetId } })
}

function handleImported() {
  void refreshAll()
}

function selectFilter(next: LedgerFilter) {
  filter.value = next
}
</script>

<template>
  <section class="feature-page patient-ledger">
    <LedgerToolbar
      v-model:unit="unit"
      v-model:business-date="businessDate"
      v-model:shift="shift"
      :loading="statsLoading || patientsLoading || settingsLoading"
      :can-import="canFillDoctor"
      @refresh="refreshAll"
      @import="importVisible = true"
    />

    <LedgerStatsBar
      :stats="stats"
      :beds="beds"
      :filter="filter"
      :loading="statsLoading"
      @select="selectFilter"
    />

    <SpecialCandidateBar
      :candidates="candidates"
      :loading="candidatesLoading"
      @open="openCandidate"
      @batch-add="batchAddSpecial"
    />

    <PendingAdmitPool
      :patients="pendingPatients"
      :loading="pendingLoading"
      :unit="unit"
      @action="handlePendingAction"
    />

    <section class="pl-card pl-board">
      <header class="pl-board__head">
        <span class="pl-board__title">在区患者</span>
        <span class="pl-board__hint">
          {{ FILTER_LABELS[filter] }} · {{ visiblePatients.length }} 人
        </span>
        <span class="pl-board__spacer" />
        <el-select v-model="careFilter" class="pl-board__care" placeholder="关注标签筛选" clearable>
          <el-option label="全部关注标签" value="" />
          <el-option
            v-for="item in careTagOptions"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-button
          size="small"
          :type="selectionMode ? 'primary' : 'default'"
          @click="toggleSelectionMode"
        >
          {{ selectionMode ? '退出选择' : '选择患者' }}
        </el-button>
        <el-button
          v-if="selectionMode"
          size="small"
          type="primary"
          :disabled="!selectedIds.length"
          @click="bringToWorkbench"
        >
          带入工作台（{{ selectedIds.length }}）
        </el-button>
      </header>
      <div v-if="filter !== 'LEFT'" v-loading="patientsLoading" class="pl-grid">
        <PatientBedCard
          v-for="patient in visiblePatients"
          :key="patient.id"
          :patient="patient"
          :highlight="patient.id === highlightId"
          :selectable="selectionMode"
          :selected="selectedIds.includes(patient.id)"
          @open="openPatient"
          @action="handleAction"
          @toggle-select="toggleSelect"
          @record="openRecords"
        />
        <el-empty
          v-if="!patientsLoading && !visiblePatients.length"
          class="pl-grid__empty"
          description="该单元暂无在区患者"
          :image-size="80"
        />
      </div>
      <el-empty
        v-else
        description="本班离开患者已归档，可在交班单离开明细中查看"
        :image-size="80"
      />
    </section>

    <PatientDetailDrawer
      v-model="drawerVisible"
      :patient="activePatient"
      :logs="logs"
      :can-special="canFillDoctor"
      :can-manage-tags="canManageTags"
      @special="openSpecial"
      @action="handleAction"
      @tag-add="handleTagAdd"
      @tag-remove="handleTagRemove"
    />

    <PatientImportDialog v-model="importVisible" :unit="unit" @imported="handleImported" />

    <TransferUnitDialog
      v-model="transferVisible"
      v-model:target="transferTarget"
      :patient="transferPatient"
      :options="transferOptions"
      :loading="actionLoading"
      @confirm="confirmTransfer"
    />

    <el-dialog v-model="recordsVisible" class="records-dialog" title="交班记录" width="560px">
      <header class="records-dialog__head">
        <span>{{ recordsPatient?.bedNo }} · {{ recordsPatient?.name }}</span>
        <span class="records-dialog__hint">{{ records.length }} 条历史交接</span>
      </header>
      <div v-loading="recordsLoading" class="records-dialog__body">
        <article v-for="record in records" :key="record.sheetId" class="records-item">
          <div class="records-item__title">
            <span>{{ record.businessDate }} · {{ record.shiftCode }}</span>
            <el-tag size="small" type="info" effect="plain">{{ record.status }}</el-tag>
          </div>
          <div class="records-item__meta">
            <span>医生 {{ record.doctorSignature || '未签' }}</span>
            <span>护理 {{ record.nurseSignature || '未签' }}</span>
            <span v-if="record.receivedBy">签收 {{ record.receivedBy }}</span>
          </div>
          <div v-if="record.note" class="records-item__note">{{ record.note }}</div>
          <el-button size="small" link type="primary" @click="openRecordSheet(record.sheetId)">
            查看交班单
          </el-button>
        </article>
        <el-empty
          v-if="!recordsLoading && !records.length"
          description="暂无已提交的交班记录"
          :image-size="64"
        />
      </div>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.patient-ledger {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-xl);
}

.pl-card {
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.pl-board {
  padding: var(--spacing-md) var(--spacing-lg) var(--spacing-lg);
}

.pl-board__head {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-md);
}

.pl-board__spacer {
  flex: 1;
}

.pl-board__care {
  width: 156px;
}

.pl-board__title {
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.pl-board__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.pl-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: var(--spacing-md);
  min-height: 120px;
}

.pl-grid__empty {
  grid-column: 1 / -1;
}

.records-dialog__head {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.records-dialog__hint {
  font-size: var(--font-size-xs);
  font-weight: 400;
  color: var(--color-text-secondary);
}

.records-dialog__body {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  max-height: 420px;
  overflow-y: auto;
}

.records-item {
  padding: 8px 10px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.records-item__title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.records-item__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 12px;
  margin-top: 4px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.records-item__note {
  margin-top: 4px;
  font-size: var(--font-size-xs);
  color: var(--color-text);
}
</style>

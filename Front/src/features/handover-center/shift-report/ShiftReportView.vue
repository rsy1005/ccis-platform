<script setup lang="ts">
import type { TemplateField } from '@/features/handover-center/constants/handover-templates'
import type {
  HandoverSettings,
  RolePermission,
} from '@/features/handover-center/types/handover-settings'
import type {
  FieldValue,
  HandoverSheet,
  SectionValue,
} from '@/features/handover-center/types/handover-sheet'
import type {
  FillRole,
  HandoverUnit,
  RoleKey,
} from '@/features/handover-center/types/handover-unit'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { resolveUnitTemplate } from '@/features/handover-center/constants/handover-templates'
import ShiftActionBar from '@/features/handover-center/shift-report/components/ShiftActionBar.vue'
import ShiftMainSections from '@/features/handover-center/shift-report/components/ShiftMainSections.vue'
import ShiftReasonDialog from '@/features/handover-center/shift-report/components/ShiftReasonDialog.vue'
import ShiftRejectDialog from '@/features/handover-center/shift-report/components/ShiftRejectDialog.vue'
import ShiftSectionNav from '@/features/handover-center/shift-report/components/ShiftSectionNav.vue'
import ShiftSheetHeader from '@/features/handover-center/shift-report/components/ShiftSheetHeader.vue'
import ShiftValidationPanel from '@/features/handover-center/shift-report/components/ShiftValidationPanel.vue'
import { DEFAULT_ROLE_PERMISSIONS } from '@/features/handover-center/types/handover-settings'
import {
  fetchHandoverSettings,
  fetchHandoverSheet,
  fetchLedgerPatient,
  lockSheet,
  receiveSheet,
  rejectSheet,
  restoreAutoValue,
  reviewSheet,
  saveSheetSections,
  submitSheet,
} from '@/shared/api/handover-api'
import PageBack from '@/shared/ui/PageBack.vue'
import { useUserStore } from '@/stores/user-store'

interface DiffItem {
  key: string
  sectionKey: string
  text: string
}

interface SpecialPatientRef {
  id: string
  name: string
  bedNo: string
}

interface PendingChange {
  sectionKey: string
  fieldId: string
  previous: FieldValue
}

const REASON_OPTIONS = ['口径调整', '补录', '系统差异']

const ROLE_LABELS: Record<RoleKey, string> = {
  doctor: '医生',
  nurse: '护理',
  headNurse: '护士长',
  receiverDoctor: '接班医师',
}

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const sheetId = computed(() => {
  const raw = route.params.sheetId
  return Array.isArray(raw) ? (raw[0] ?? '') : (raw ?? '')
})

const sheet = ref<HandoverSheet | null>(null)
const settings = ref<HandoverSettings | null>(null)
const sections = ref<Record<string, SectionValue>>({})
const activeRole = ref<RoleKey>('doctor')
const loading = ref(false)
const actionLoading = ref(false)
const specialLoading = ref(false)
const highlightKey = ref('')
const specialPatients = ref<SpecialPatientRef[]>([])

const reasonVisible = ref(false)
const selectedReason = ref('')
const pendingChange = ref<PendingChange | null>(null)

const rejectVisible = ref(false)
const rejectText = ref('')

const template = computed(() => {
  if (!sheet.value) {
    return null
  }
  return resolveUnitTemplate(
    sheet.value.unit,
    configForUnit(sheet.value.unit),
    settings.value?.customFields,
  )
})
const locked = computed(() => sheet.value?.status === 'LOCKED')
const fillRole = computed<FillRole>(() => (activeRole.value === 'nurse' ? 'nurse' : 'doctor'))

/** 视角即权限：当前视角的能力直接读设置页的权限矩阵 */
const rolePermissions = computed(() => settings.value?.permissions ?? DEFAULT_ROLE_PERMISSIONS)
const rolePermission = computed<RolePermission>(() => permissionFor(activeRole.value))
const canFill = computed(() => rolePermission.value.fillDoctor || rolePermission.value.fillNurse)
const canReview = computed(() => rolePermission.value.review)
const canReceive = computed(() => rolePermission.value.receive)
const editable = computed(() => !locked.value && rolePermission.value.fillDoctor)
const canLock = computed(() => {
  if (!canReview.value || !sheet.value) {
    return false
  }
  const requireSign = settings.value?.reviewFlow.requireReceiverDoctorSign ?? true
  return sheet.value.status === (requireSign ? 'RECEIVED' : 'REVIEWED')
})
const roleLabel = computed(() => ROLE_LABELS[activeRole.value])
const issues = computed(() => sheet.value?.validationIssues ?? [])

const navItems = computed(() => {
  const items: { key: string; label: string; severity: 'error' | 'warning' | null }[] = []
  const tpl = template.value
  if (!tpl) {
    return items
  }
  items.push({ key: 'summary', label: '人数汇总', severity: sectionSeverity('summary') })
  for (const section of tpl.sections) {
    items.push({ key: section.key, label: section.title, severity: sectionSeverity(section.key) })
  }
  return items
})

const severityMap = computed<Record<string, 'error' | 'warning' | null>>(() => {
  const map: Record<string, 'error' | 'warning' | null> = {}
  const tpl = template.value
  if (!tpl) {
    return map
  }
  map.summary = sectionSeverity('summary')
  for (const section of tpl.sections) {
    map[section.key] = sectionSeverity(section.key)
  }
  return map
})

const diffs = computed<DiffItem[]>(() => {
  const result: DiffItem[] = []
  const summary = sections.value.summary?.values
  if (!summary) {
    return result
  }
  const admitTotal = sumSection('admitDetail')
  const admitExpected = Number(summary.admitted?.value ?? 0)
  if (admitTotal !== admitExpected) {
    result.push({
      key: 'admitDetail',
      sectionKey: 'admitDetail',
      text: `新入明细合计 ${admitTotal} ≠ 新入总数 ${admitExpected}`,
    })
  }
  const leaveTotal = sumSection('leaveDetail')
  const leaveExpected = Number(summary.left?.value ?? 0)
  if (leaveTotal !== leaveExpected) {
    result.push({
      key: 'leaveDetail',
      sectionKey: 'leaveDetail',
      text: `离开明细合计 ${leaveTotal} ≠ 离开总数 ${leaveExpected}`,
    })
  }
  return result
})

onMounted(() => {
  void load()
})

async function load() {
  if (!sheetId.value) {
    return
  }
  loading.value = true
  try {
    if (!settings.value) {
      settings.value = await fetchHandoverSettings()
    }
    applySheet(await fetchHandoverSheet(sheetId.value))
    void loadSpecialPatients(sheet.value?.specialPatientIds ?? [])
  } catch (error) {
    sheet.value = null
    sections.value = {}
    ElMessage.error(errorMessage(error))
  } finally {
    loading.value = false
  }
}

function configForUnit(unit: HandoverUnit) {
  return settings.value?.fieldTemplates.find((item) => item.unit === unit)
}

function applySheet(data: HandoverSheet) {
  sheet.value = data
  const next = structuredClone(data.sections)
  // 自定义文本字段不在自动汇总里，需要按模板补齐空值，避免输入框拿不到 value
  const tpl = resolveUnitTemplate(data.unit, configForUnit(data.unit), settings.value?.customFields)
  for (const section of tpl.sections) {
    if (section.type !== 'text') {
      continue
    }
    if (!next[section.key]) {
      next[section.key] = { key: section.key, values: {} }
    }
    for (const field of section.fields ?? []) {
      if (!next[section.key].values[field.id]) {
        next[section.key].values[field.id] = { value: '', manual: false }
      }
    }
  }
  sections.value = next
}

function permissionFor(role: RoleKey): RolePermission {
  const list = settings.value?.permissions ?? DEFAULT_ROLE_PERMISSIONS
  const found = list.find((item) => item.role === role)
  if (found) {
    return found
  }
  return {
    role,
    label: role,
    view: true,
    fillDoctor: role === 'doctor',
    fillNurse: role === 'nurse',
    review: role === 'headNurse',
    receive: role === 'receiverDoctor',
    export: true,
    settings: role === 'headNurse',
  }
}

async function loadSpecialPatients(ids: string[]) {
  if (ids.length === 0) {
    specialPatients.value = []
    return
  }
  specialLoading.value = true
  try {
    specialPatients.value = await Promise.all(
      ids.map(async (id) => {
        try {
          const patient = await fetchLedgerPatient(id)
          return { id, name: patient?.name ?? `患者 ${id}`, bedNo: patient?.bedNo ?? '' }
        } catch {
          return { id, name: `患者 ${id}`, bedNo: '' }
        }
      }),
    )
  } finally {
    specialLoading.value = false
  }
}

function sectionSeverity(key: string): 'error' | 'warning' | null {
  if (issues.value.some((issue) => issue.sectionKey === key && issue.severity === 'error')) {
    return 'error'
  }
  if (issues.value.some((issue) => issue.sectionKey === key)) {
    return 'warning'
  }
  return null
}

function sumSection(key: string) {
  const values = sections.value[key]?.values ?? {}
  return Object.values(values).reduce((sum, field) => sum + Number(field.value ?? 0), 0)
}

function findTemplateField(sectionKey: string, fieldId: string): TemplateField | undefined {
  const tpl = template.value
  if (!tpl) {
    return undefined
  }
  if (sectionKey === 'summary') {
    return tpl.summaryFields.find((field) => field.id === fieldId)
  }
  return tpl.sections
    .find((section) => section.key === sectionKey)
    ?.fields
    ?.find((field) => field.id === fieldId)
}

function handleFieldChange(sectionKey: string, fieldId: string, next: number | string | undefined) {
  const field = sections.value[sectionKey]?.values[fieldId]
  if (!field) {
    return
  }
  const meta = findTemplateField(sectionKey, fieldId)
  if (meta?.kind === 'text') {
    field.value = typeof next === 'string' ? next : ''
    field.manual = true
    return
  }
  if (next === undefined || typeof next !== 'number') {
    if (meta?.auto) {
      void restoreField(sectionKey, fieldId)
      return
    }
    field.value = 0
    return
  }
  if (!meta?.auto) {
    field.value = next
    field.manual = false
    field.reason = undefined
    return
  }
  if (next === Number(field.value)) {
    return
  }
  pendingChange.value = { sectionKey, fieldId, previous: { ...field } }
  field.value = next
  field.manual = true
  field.reason = ''
  selectedReason.value = ''
  reasonVisible.value = true
}

function confirmReasonChange() {
  if (!pendingChange.value) {
    return
  }
  if (!selectedReason.value) {
    ElMessage.warning('请选择手改原因')
    return
  }
  const field = sections.value[pendingChange.value.sectionKey]?.values[pendingChange.value.fieldId]
  if (field) {
    field.manual = true
    field.reason = selectedReason.value
  }
  pendingChange.value = null
  reasonVisible.value = false
}

function cancelReasonChange() {
  if (!pendingChange.value) {
    return
  }
  const { sectionKey, fieldId, previous } = pendingChange.value
  const section = sections.value[sectionKey]
  if (section) {
    section.values[fieldId] = previous
  }
  pendingChange.value = null
}

async function restoreField(sectionKey: string, fieldId: string) {
  if (actionLoading.value) {
    return
  }
  actionLoading.value = true
  try {
    applySheet(await restoreAutoValue(sheetId.value, sectionKey, fieldId))
    ElMessage.success('已恢复自动值')
  } catch (error) {
    ElMessage.error(errorMessage(error))
  } finally {
    actionLoading.value = false
  }
}

function locate(sectionKey: string) {
  const target = document.getElementById(`shift-section-${sectionKey}`)
  target?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  highlightKey.value = sectionKey
  window.setTimeout(() => {
    if (highlightKey.value === sectionKey) {
      highlightKey.value = ''
    }
  }, 1600)
}

function openSpecial(patientId: string) {
  void router.push({ name: 'handover-special', params: { patientId } })
}

function signature(): { role: FillRole; name: string } {
  const fallback = fillRole.value === 'doctor' ? '急诊医生' : '责任护士'
  return { role: fillRole.value, name: userStore.profile?.name?.trim() || fallback }
}

async function handleSave(silent = false): Promise<boolean> {
  if (!sheet.value) {
    return false
  }
  actionLoading.value = true
  try {
    await saveSheetSections(sheetId.value, sections.value, signature())
    await load()
    if (!silent) {
      ElMessage.success('草稿已保存')
    }
    return true
  } catch (error) {
    ElMessage.error(errorMessage(error))
    return false
  } finally {
    actionLoading.value = false
  }
}

async function handleSubmit() {
  if (!sheet.value) {
    return
  }
  const saved = await handleSave(true)
  if (!saved) {
    return
  }
  actionLoading.value = true
  try {
    const result = await submitSheet(sheetId.value)
    if (result.ok) {
      ElMessage.success('交班单已提交')
    } else {
      const detail = result.issues.map((issue) => issue.message).join('；')
      ElMessage.error(detail || result.message || '提交失败')
    }
    await load()
  } catch (error) {
    ElMessage.error(errorMessage(error))
  } finally {
    actionLoading.value = false
  }
}

async function handleReview() {
  actionLoading.value = true
  try {
    const result = await reviewSheet(sheetId.value)
    if (result.ok) {
      ElMessage.success('审核通过')
    } else {
      ElMessage.error(result.message ?? '审核失败')
    }
    await load()
  } catch (error) {
    ElMessage.error(errorMessage(error))
  } finally {
    actionLoading.value = false
  }
}

async function handleReceive() {
  actionLoading.value = true
  try {
    const result = await receiveSheet(sheetId.value)
    if (result.ok) {
      ElMessage.success('交班单已签收')
    } else {
      ElMessage.error(result.message ?? '签收失败')
    }
    await load()
  } catch (error) {
    ElMessage.error(errorMessage(error))
  } finally {
    actionLoading.value = false
  }
}

async function handleReject() {
  const reason = rejectText.value.trim()
  if (!reason) {
    ElMessage.warning('请填写退回原因')
    return
  }
  actionLoading.value = true
  try {
    const result = await rejectSheet(sheetId.value, reason)
    if (result.ok) {
      rejectVisible.value = false
      rejectText.value = ''
      ElMessage.success('已退回')
    } else {
      ElMessage.error(result.message ?? '退回失败')
    }
    await load()
  } catch (error) {
    ElMessage.error(errorMessage(error))
  } finally {
    actionLoading.value = false
  }
}

async function handleLock() {
  try {
    await ElMessageBox.confirm('锁定后交班单不可再修改，确认锁定？', '确认锁定', {
      type: 'warning',
      confirmButtonText: '锁定',
      cancelButtonText: '取消',
    })
  } catch {
    return
  }
  actionLoading.value = true
  try {
    const result = await lockSheet(sheetId.value)
    if (result.ok) {
      ElMessage.success('交班单已锁定')
    } else {
      ElMessage.error(result.message ?? '锁定失败')
    }
    await load()
  } catch (error) {
    ElMessage.error(errorMessage(error))
  } finally {
    actionLoading.value = false
  }
}

function errorMessage(error: unknown) {
  return error instanceof Error ? error.message : '操作失败，请稍后重试'
}
</script>

<template>
  <section v-loading="loading || actionLoading" class="feature-page shift-page">
    <PageBack class="shift-page__back" />

    <template v-if="sheet && template">
      <ShiftSheetHeader v-model:role="activeRole" :sheet="sheet" :permissions="rolePermissions" />

      <el-alert
        v-if="settings?.signature.required"
        class="shift-page__sign-tip"
        type="info"
        :closable="false"
        show-icon
        :title="`签名规则：提交前需医生签名，签名有效期 ${settings.signature.validityHours} 小时`"
      />

      <div class="shift-layout">
        <aside class="shift-layout__nav">
          <ShiftSectionNav :items="navItems" :active-key="highlightKey" @select="locate" />
        </aside>

        <ShiftMainSections
          :template="template"
          :sections="sections"
          :editable="editable"
          :role="fillRole"
          :locked="locked"
          :highlight-key="highlightKey"
          :severity-map="severityMap"
          @change="handleFieldChange"
          @restore="restoreField"
        />

        <aside class="shift-layout__aside">
          <ShiftValidationPanel
            :issues="issues"
            :diffs="diffs"
            :special-patients="specialPatients"
            :special-loading="specialLoading"
            @locate="locate"
            @open="openSpecial"
          />
        </aside>
      </div>

      <ShiftActionBar
        :status="sheet.status"
        :locked="locked"
        :role-label="roleLabel"
        :can-fill="canFill"
        :can-review="canReview"
        :can-receive="canReceive"
        :can-lock="canLock"
        :loading="actionLoading"
        @save="handleSave()"
        @submit="handleSubmit"
        @review="handleReview"
        @receive="handleReceive"
        @reject="rejectVisible = true"
        @lock="handleLock"
      />
    </template>

    <el-empty v-else-if="!loading" description="交班单不存在或加载失败" />

    <ShiftReasonDialog
      v-model:visible="reasonVisible"
      v-model:reason="selectedReason"
      :options="REASON_OPTIONS"
      @confirm="confirmReasonChange"
      @cancel="cancelReasonChange"
    />

    <ShiftRejectDialog
      v-model:visible="rejectVisible"
      v-model:reason="rejectText"
      :loading="actionLoading"
      @confirm="handleReject"
    />
  </section>
</template>

<style scoped lang="scss">
.shift-page {
  padding-bottom: 88px;
}

.shift-page__back {
  margin-bottom: var(--spacing-md);
}

.shift-page__sign-tip {
  margin-bottom: var(--spacing-lg);
}

.shift-layout {
  display: grid;
  grid-template-columns: 168px minmax(0, 1fr) 300px;
  gap: var(--spacing-lg);
  align-items: start;
}

.shift-layout__nav {
  position: sticky;
  top: var(--spacing-lg);
}

.shift-layout__aside {
  position: sticky;
  top: var(--spacing-lg);
}

@media (width <= 1366px) {
  .shift-layout {
    grid-template-columns: 150px minmax(0, 1fr) 260px;
  }
}

@media (width <= 1100px) {
  .shift-layout {
    grid-template-columns: minmax(0, 1fr);
  }

  .shift-layout__nav,
  .shift-layout__aside {
    position: static;
  }
}
</style>

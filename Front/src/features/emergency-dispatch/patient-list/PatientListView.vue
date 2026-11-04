<script setup lang="ts">
import type {
  DutyShift,
  Gender,
  PatientIdentityCode,
  PatientRow,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDebounceFn } from '@/composables/useDebounce'
import { useExport } from '@/composables/useExport'
import PatientEditDialog from '@/features/emergency-dispatch/patient-list/components/PatientEditDialog.vue'
import { getUnitTemplate } from '@/features/handover-center/constants/handover-templates'
import { HANDOVER_UNITS } from '@/features/handover-center/types/handover-unit'
import { mockDutyShift } from '@/mocks/patient-mock'
import { admitFromEmergency, findHandoverPatientByEmergencyId } from '@/shared/api/handover-api'
import { fetchPatientListPage } from '@/shared/api/patient-api'
import { usePermissionStore } from '@/stores/permission-store'

type Tone = 'red' | 'orange' | 'blue' | 'gray' | 'green'

interface Meta {
  label: string
  tone: Tone
}

const GENDER_META: Record<Gender, string> = {
  male: '男',
  female: '女',
  unknown: '未知',
}

const STAGE_META: Record<PatientStage, Meta> = {
  pending: { label: '待处理', tone: 'orange' },
  received: { label: '已接收', tone: 'gray' },
  treating: { label: '处理中', tone: 'red' },
  consulting: { label: '会诊中', tone: 'blue' },
  referring: { label: '转诊中', tone: 'orange' },
  transporting: { label: '转运中', tone: 'blue' },
  discharged: { label: '已完成', tone: 'green' },
}

const IDENTITY_META: Record<PatientIdentityCode, Meta> = {
  FORMAL: { label: '正式', tone: 'green' },
  PENDING: { label: '临时待确认', tone: 'orange' },
  LINKED: { label: '已关联正式档案', tone: 'blue' },
}

const IDENTITY_OPTIONS = Object.entries(IDENTITY_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const PATIENT_TYPE_LABEL: Record<string, string> = {
  FORMAL: '正式',
  TEMP: '临时',
}

const REGISTRATION_STATUS_LABEL: Record<string, string> = {
  DRAFT: '草稿',
  SUBMITTED: '已提交',
  CONFIRMED: '已确认',
  CANCELLED: '已取消',
}

const REGISTRATION_CHECK_LABEL: Record<string, string> = {
  UNCHECKED: '未核对',
  CHECKED: '已核对',
}

/** 筛选项使用后端业务状态码 */
const STAGE_FILTER_OPTIONS = [
  { value: 'PENDING', label: '待处理' },
  { value: 'PROCESSING', label: '处理中' },
  { value: 'DONE', label: '已完成' },
]

const router = useRouter()
const { loading: exportLoading, download } = useExport()

const query = ref<{
  keyword: string
  stage: string
  identityStatus: PatientIdentityCode | ''
}>({ keyword: '', stage: '', identityStatus: '' })
const appliedKeyword = ref('')
const patients = ref<PatientRow[]>([])
const pageNum = ref(1)
const pageSize = ref(20)
const total = ref(0)
const loading = ref(false)
const dutyShift = ref<DutyShift | null>(null)
const dutyLoading = ref(false)
const editVisible = ref(false)
const currentRow = ref<PatientRow | null>(null)
const permission = usePermissionStore()
const canAdmitToHandover = permission.has('handover:fill:doctor')
const admitVisible = ref(false)
const admitRow = ref<PatientRow | null>(null)
const admitForm = ref<{ unit: HandoverUnit; source: string; bedNo: string }>({
  unit: 'RESCUE',
  source: '',
  bedNo: '',
})
const admitSources = computed(() => {
  const section = getUnitTemplate(admitForm.value.unit).sections.find(
    (item) => item.key === 'admitDetail',
  )
  return section?.items ?? []
})

const applyKeyword = useDebounceFn(() => {
  appliedKeyword.value = query.value.keyword.trim()
  pageNum.value = 1
  void load()
}, 300)

let loadSeq = 0

onMounted(() => {
  void load()
  void loadDutyShift()
})

async function load() {
  const seq = ++loadSeq
  loading.value = true
  try {
    const page = await fetchPatientListPage({
      keyword: appliedKeyword.value || undefined,
      stage: query.value.stage || undefined,
      identityStatus: query.value.identityStatus || undefined,
      pageNum: pageNum.value,
      pageSize: pageSize.value,
    })
    if (seq !== loadSeq) {
      return
    }
    patients.value = page.list
    total.value = page.total
  } catch {
    if (seq === loadSeq) {
      patients.value = []
      total.value = 0
      ElMessage.error('患者列表加载失败，请稍后重试')
    }
  } finally {
    if (seq === loadSeq) {
      loading.value = false
    }
  }
}

/** 筛选条件变化后回到第一页重新查询 */
function handleFilterChange() {
  pageNum.value = 1
  void load()
}

function handlePageChange(page: number) {
  pageNum.value = page
  void load()
}

function handlePageSizeChange(size: number) {
  pageSize.value = size
  pageNum.value = 1
  void load()
}

async function loadDutyShift() {
  if (dutyLoading.value) {
    return
  }
  dutyLoading.value = true
  try {
    dutyShift.value = await mockDutyShift()
  } finally {
    dutyLoading.value = false
  }
}

function resetQuery() {
  query.value = { keyword: '', stage: '', identityStatus: '' }
  appliedKeyword.value = ''
  pageNum.value = 1
  void load()
}

function genderText(gender: Gender) {
  return GENDER_META[gender]
}

function identityMeta(row: PatientRow): Meta {
  const code = row.identityStatus ?? 'FORMAL'
  return IDENTITY_META[code] ?? { label: code, tone: 'gray' }
}

function patientTypeText(row: PatientRow) {
  const code = row.patientType ?? 'FORMAL'
  return PATIENT_TYPE_LABEL[code] ?? code
}

function registrationStatusText(status: string) {
  return REGISTRATION_STATUS_LABEL[status] ?? status
}

function registrationCheckText(status: string) {
  return REGISTRATION_CHECK_LABEL[status] ?? status
}

/** 交班台账暂只区分男女，未知性别按男处理 */
function handoverGender(gender: Gender): 'male' | 'female' {
  return gender === 'female' ? 'female' : 'male'
}

function stageMeta(row: PatientRow) {
  return STAGE_META[row.stage]
}

function maskPhone(phone: string) {
  return phone.replace(/^(\d{3})\d{4}(\d{4})$/, '$1****$2')
}

function handleShiftChange() {
  ElMessage.info('换班记录为演示功能。')
}

function handleRegister() {
  void router.push({ name: 'patient-register' })
}

function openDetail(row: PatientRow) {
  void router.push({ name: 'patient-detail', params: { id: row.id } })
}

function handleEdit(row: PatientRow) {
  currentRow.value = row
  editVisible.value = true
}

async function handleUpdated() {
  await load()
}

function openAdmitDialog(row: PatientRow) {
  admitRow.value = row
  admitForm.value = { unit: 'RESCUE', source: '', bedNo: row.bedNo ?? '' }
  admitForm.value.source = admitSources.value[0]?.id ?? ''
  admitVisible.value = true
}

function handleAdmitUnitChange() {
  admitForm.value.source = admitSources.value[0]?.id ?? ''
}

async function confirmAdmit() {
  const row = admitRow.value
  if (!row) {
    return
  }
  const unit = admitForm.value.unit
  const existing = findHandoverPatientByEmergencyId(row.id)
  if (existing) {
    ElMessage.info('该患者已在交班台账中')
    admitVisible.value = false
    await router.push({
      path: '/handover/board',
      query: { unit: existing.unit, patientId: existing.id },
    })
    return
  }
  try {
    const patient = await admitFromEmergency(
      {
        patientId: row.id,
        patientNo: row.patientNo,
        name: row.name,
        gender: handoverGender(row.gender),
        age: row.age,
        bedNo: admitForm.value.bedNo,
        chiefComplaint: row.chiefComplaint,
      },
      unit,
      admitForm.value.source,
    )
    ElMessage.success('已纳入交班台账')
    admitVisible.value = false
    await router.push({ path: '/handover/board', query: { unit, patientId: patient.id } })
  } catch {
    ElMessage.warning('纳入交班失败，请稍后重试')
  }
}

async function handleExport() {
  const header = '患者编号,临时编号,姓名,性别,年龄,电话,机构,患者类型,身份状态,阶段,当前登记单'
  const lines = patients.value.map((row) =>
    [
      row.patientNo,
      row.tempNo ?? '',
      row.name,
      genderText(row.gender),
      String(row.age),
      row.phone,
      row.organizationName,
      patientTypeText(row),
      identityMeta(row).label,
      stageMeta(row).label,
      row.currentRegistration?.registrationNo ?? '',
    ].join(','),
  )
  const content = [header, ...lines].join('\n')
  await download(
    async () => new Blob([content], { type: 'text/csv;charset=utf-8' }),
    'patient-list.csv',
  )
}
</script>

<template>
  <section class="feature-page patient-page">
    <div v-loading="dutyLoading" class="duty-bar">
      <span class="duty-badge">
        <span class="duty-badge__dot" />
        当前值班
      </span>
      <div class="duty-doctors">
        <div v-for="doctor in dutyShift?.doctors ?? []" :key="doctor.id" class="duty-doctor">
          <span class="duty-doctor__name">{{ doctor.departmentName }} · {{ doctor.name }}</span>
          <span class="duty-doctor__phone">{{ maskPhone(doctor.phone) }}</span>
        </div>
      </div>
      <div v-if="dutyShift" class="duty-shift">
        <span>班次 {{ dutyShift.startAt }}–{{ dutyShift.endAt }}</span>
        <span class="duty-shift__divider">·</span>
        <el-link type="primary" underline="always" @click="handleShiftChange">换班记录</el-link>
      </div>
    </div>

    <div class="patient-page__filter">
      <div class="patient-filter">
        <el-input
          v-model="query.keyword"
          class="patient-filter__input"
          placeholder="患者编号 / 姓名 / 临时编号"
          clearable
          @input="applyKeyword"
        />
        <el-select
          v-model="query.stage"
          class="patient-filter__select"
          placeholder="阶段"
          clearable
          @change="handleFilterChange"
        >
          <el-option
            v-for="item in STAGE_FILTER_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-select
          v-model="query.identityStatus"
          class="patient-filter__select patient-filter__select--wide"
          placeholder="身份状态"
          clearable
          @change="handleFilterChange"
        >
          <el-option
            v-for="item in IDENTITY_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-button link type="info" @click="resetQuery"> 重置 </el-button>
      </div>
      <div class="patient-filter__actions">
        <span class="patient-page__count">共 {{ total }} 人</span>
        <el-button :loading="loading" @click="load"> 刷新 </el-button>
        <el-button :loading="exportLoading" @click="handleExport"> 导出 </el-button>
        <el-button type="primary" @click="handleRegister"> 院前登记 </el-button>
      </div>
    </div>

    <div v-loading="loading" class="patient-page__table">
      <el-table :data="patients" row-key="id" border empty-text="暂无患者" @row-click="openDetail">
        <el-table-column label="患者编号" min-width="130">
          <template #default="{ row }">
            <div class="patient-no">
              <span>{{ row.patientNo }}</span>
              <span v-if="row.tempNo && row.tempNo !== row.patientNo" class="patient-no__temp">
                {{ row.tempNo }}
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="name" label="姓名" min-width="90" />
        <el-table-column label="性别" width="64">
          <template #default="{ row }">
            {{ genderText(row.gender) }}
          </template>
        </el-table-column>
        <el-table-column label="年龄" width="70">
          <template #default="{ row }">
            {{ row.age }}
          </template>
        </el-table-column>
        <el-table-column prop="phone" label="电话" min-width="120" />
        <el-table-column prop="organizationName" label="机构" min-width="150" />
        <el-table-column label="患者类型" width="90">
          <template #default="{ row }">
            {{ patientTypeText(row) }}
          </template>
        </el-table-column>
        <el-table-column label="身份状态" min-width="130">
          <template #default="{ row }">
            <span class="pill" :class="`pill--${identityMeta(row).tone}`">
              {{ identityMeta(row).label }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="阶段" width="96">
          <template #default="{ row }">
            <span class="pill pill--dot" :class="`pill--${stageMeta(row).tone}`">
              {{ stageMeta(row).label }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="当前登记单" min-width="160">
          <template #default="{ row }">
            <div v-if="row.currentRegistration" class="cell-stack">
              <span>{{ row.currentRegistration.registrationNo }}</span>
              <span class="cell-stack__sub">
                {{ registrationStatusText(row.currentRegistration.status) }} ·
                {{ registrationCheckText(row.currentRegistration.checkStatus) }}
              </span>
            </div>
            <span v-else class="is-empty">—</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <div class="row-actions">
              <el-button link type="primary" @click.stop="openDetail(row)">查看详情</el-button>
              <el-button link type="primary" @click.stop="handleEdit(row)">编辑</el-button>
              <el-button
                v-if="canAdmitToHandover"
                link
                type="primary"
                @click.stop="openAdmitDialog(row)"
              >
                纳入交班
              </el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <div class="patient-page__pagination">
      <el-pagination
        :current-page="pageNum"
        :page-size="pageSize"
        :total="total"
        :page-sizes="[10, 20, 50, 100]"
        layout="total, sizes, prev, pager, next"
        background
        @current-change="handlePageChange"
        @size-change="handlePageSizeChange"
      />
    </div>

    <el-dialog v-model="admitVisible" title="纳入交班" width="420px">
      <el-form label-width="88px">
        <el-form-item label="护理单元">
          <el-select v-model="admitForm.unit" @change="handleAdmitUnitChange">
            <el-option
              v-for="item in HANDOVER_UNITS"
              :key="item"
              :label="getUnitTemplate(item).label"
              :value="item"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="来源项">
          <el-select v-model="admitForm.source">
            <el-option
              v-for="item in admitSources"
              :key="item.id"
              :label="item.label"
              :value="item.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="床号">
          <el-input v-model="admitForm.bedNo" placeholder="请输入床号" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="admitVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmAdmit">确认</el-button>
      </template>
    </el-dialog>

    <PatientEditDialog v-model="editVisible" :row="currentRow" @updated="handleUpdated" />
  </section>
</template>

<style scoped lang="scss">
.patient-page__count {
  flex: none;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.duty-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-md) 28px;
  padding: 10px var(--spacing-lg);
  margin-bottom: var(--spacing-md);
  background: var(--color-bg-active);
  border: 1px solid var(--color-primary-light);
  border-radius: var(--border-radius-lg);
}

.duty-badge {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-on-primary);
  background: var(--color-primary);
  border-radius: var(--border-radius-base);
}

.duty-badge__dot {
  width: 6px;
  height: 6px;
  background: currentcolor;
  border-radius: 50%;
}

.duty-doctors {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-md) 36px;
}

.duty-doctor {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.duty-doctor__name {
  font-size: var(--font-size-base);
  font-weight: 500;
  line-height: 1.4;
  color: var(--color-text);
}

.duty-doctor__phone {
  font-size: var(--font-size-sm);
  line-height: 1.4;
  color: var(--color-secondary);
}

.duty-shift {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  margin-left: auto;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.duty-shift__divider {
  color: var(--color-text-placeholder);
}

.patient-page__filter {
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

.patient-filter {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
}

.patient-filter__input {
  width: 220px;
}

.patient-filter__select {
  width: 120px;
}

.patient-filter__select--wide {
  width: 170px;
}

.patient-filter__actions {
  display: flex;
  flex: none;
  align-items: center;
  gap: var(--spacing-sm);
}

.patient-page__table {
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.patient-page__table :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-sm);
}

.patient-page__table :deep(.el-table th.el-table__cell) {
  height: 44px;
  padding: 8px 0;
  font-weight: 600;
}

.patient-page__table :deep(.el-table td.el-table__cell) {
  padding: 14px 0;
}

.patient-page__table :deep(.el-table .cell) {
  padding: 0 12px;
  line-height: 1.5;
  word-break: break-word;
}

.patient-page__table :deep(.el-table__row) {
  cursor: pointer;
}

.patient-no {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-weight: 600;
  word-break: break-all;
}

.patient-no__temp {
  font-size: var(--font-size-xs);
  font-weight: 400;
  color: var(--color-text-secondary);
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

.patient-page__pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: var(--spacing-md);
}

.row-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 var(--spacing-sm);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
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

.is-empty {
  color: var(--color-text-placeholder);
}
</style>

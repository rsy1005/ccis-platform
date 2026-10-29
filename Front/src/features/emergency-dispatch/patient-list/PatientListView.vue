<script setup lang="ts">
import type {
  DutyShift,
  Gender,
  PatientRow,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useDebounceFn } from '@/composables/useDebounce'
import { useExport } from '@/composables/useExport'
import { mockDutyShift, mockPatientList } from '@/mocks/patient-mock'
import { formatDate } from '@/utils/format-date'

type Tone = 'red' | 'orange' | 'blue' | 'gray' | 'green'

interface Meta {
  label: string
  tone: Tone
}

const GENDER_META: Record<Gender, string> = {
  male: '男',
  female: '女',
}

const STAGE_META: Record<PatientStage, Meta> = {
  pending: { label: '待治', tone: 'orange' },
  received: { label: '已接收', tone: 'gray' },
  treating: { label: '在治', tone: 'red' },
  consulting: { label: '会诊中', tone: 'blue' },
  referring: { label: '转诊中', tone: 'orange' },
  transporting: { label: '转运中', tone: 'blue' },
  discharged: { label: '出院', tone: 'green' },
}

const STAGE_OPTIONS = Object.entries(STAGE_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const router = useRouter()
const { loading: exportLoading, download } = useExport()

const query = ref({ keyword: '', stage: '', organization: '', department: '' })
const appliedKeyword = ref('')
const patients = ref<PatientRow[]>([])
const loading = ref(false)
const dutyShift = ref<DutyShift | null>(null)
const dutyLoading = ref(false)

const applyKeyword = useDebounceFn(() => {
  appliedKeyword.value = query.value.keyword.trim()
}, 300)

const filteredRows = computed(() =>
  patients.value.filter((row) => {
    if (appliedKeyword.value) {
      const keyword = appliedKeyword.value
      const hit =
        row.patientNo.includes(keyword) || row.name.includes(keyword) || row.phone.includes(keyword)
      if (!hit) {
        return false
      }
    }
    if (query.value.stage && row.stage !== query.value.stage) {
      return false
    }
    if (query.value.organization && row.organizationName !== query.value.organization) {
      return false
    }
    if (query.value.department && row.departmentName !== query.value.department) {
      return false
    }
    return true
  }),
)

const organizationOptions = computed(() => [
  ...new Set(patients.value.map((row) => row.organizationName)),
])

const departmentOptions = computed(() => {
  const source = query.value.organization
    ? patients.value.filter((row) => row.organizationName === query.value.organization)
    : patients.value
  return [...new Set(source.map((row) => row.departmentName))]
})

watch(
  () => query.value.organization,
  () => {
    if (query.value.department && !departmentOptions.value.includes(query.value.department)) {
      query.value.department = ''
    }
  },
)

onMounted(() => {
  void load()
  void loadDutyShift()
})

async function load() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    patients.value = await mockPatientList()
  } finally {
    loading.value = false
  }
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
  query.value = { keyword: '', stage: '', organization: '', department: '' }
  appliedKeyword.value = ''
}

function genderText(gender: Gender) {
  return GENDER_META[gender]
}

function stageMeta(row: PatientRow) {
  return STAGE_META[row.stage]
}

function createdAtText(value: string) {
  return formatDate(value, 'YYYY-MM-DD HH:mm')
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

async function handleExport() {
  const header = '患者编号,姓名,性别,年龄,电话,机构,科室,床位,主诉,关联事件,阶段,建档时间'
  const lines = filteredRows.value.map((row) =>
    [
      row.patientNo,
      row.name,
      genderText(row.gender),
      String(row.age),
      row.phone,
      row.organizationName,
      row.departmentName,
      row.bedNo ?? '',
      row.chiefComplaint,
      row.relatedEventNo ?? '',
      stageMeta(row).label,
      createdAtText(row.createdAt),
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
    <header class="patient-page__head">
      <h1 class="patient-page__title">患者列表</h1>
      <span class="patient-page__count">共 {{ filteredRows.length }} 人</span>
    </header>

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
          placeholder="患者编号 / 姓名 / 电话"
          clearable
          @input="applyKeyword"
        />
        <el-select
          v-model="query.organization"
          class="patient-filter__select patient-filter__select--wide"
          placeholder="机构"
          clearable
        >
          <el-option v-for="item in organizationOptions" :key="item" :label="item" :value="item" />
        </el-select>
        <el-select
          v-model="query.department"
          class="patient-filter__select"
          placeholder="科室"
          clearable
        >
          <el-option v-for="item in departmentOptions" :key="item" :label="item" :value="item" />
        </el-select>
        <el-select
          v-model="query.stage"
          class="patient-filter__select"
          placeholder="阶段"
          clearable
        >
          <el-option
            v-for="item in STAGE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-button link type="info" @click="resetQuery"> 重置 </el-button>
      </div>
      <div class="patient-filter__actions">
        <el-button :loading="loading" @click="load"> 刷新 </el-button>
        <el-button :loading="exportLoading" @click="handleExport"> 导出 </el-button>
        <el-button type="primary" @click="handleRegister"> 院前登记 </el-button>
      </div>
    </div>

    <div v-loading="loading" class="patient-page__table">
      <el-table
        :data="filteredRows"
        row-key="id"
        border
        empty-text="暂无患者"
        @row-click="openDetail"
      >
        <el-table-column label="患者编号" min-width="130">
          <template #default="{ row }">
            <span class="patient-no">{{ row.patientNo }}</span>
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
        <el-table-column prop="departmentName" label="科室" min-width="120" />
        <el-table-column label="床位" width="90">
          <template #default="{ row }">
            <span v-if="row.bedNo">{{ row.bedNo }}</span>
            <span v-else class="is-empty">—</span>
          </template>
        </el-table-column>
        <el-table-column prop="chiefComplaint" label="主诉" min-width="140" />
        <el-table-column label="关联事件" min-width="130">
          <template #default="{ row }">
            <span v-if="row.relatedEventNo" class="event-link">{{ row.relatedEventNo }}</span>
            <span v-else class="is-empty">—</span>
          </template>
        </el-table-column>
        <el-table-column label="阶段" width="96">
          <template #default="{ row }">
            <span class="pill pill--dot" :class="`pill--${stageMeta(row).tone}`">
              {{ stageMeta(row).label }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="建档时间" min-width="140">
          <template #default="{ row }">
            <span class="datetime">{{ createdAtText(row.createdAt) }}</span>
          </template>
        </el-table-column>
      </el-table>
    </div>
  </section>
</template>

<style scoped lang="scss">
.patient-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);
}

.patient-page__title {
  margin: 0;
  font-size: var(--font-size-xl);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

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
  font-weight: 600;
  word-break: break-all;
}

.event-link {
  color: var(--color-secondary);
  word-break: break-all;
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

.datetime {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
  white-space: nowrap;
}

.is-empty {
  color: var(--color-text-placeholder);
}
</style>

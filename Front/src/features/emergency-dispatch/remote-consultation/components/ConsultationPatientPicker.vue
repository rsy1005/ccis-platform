<script setup lang="ts">
import type {
  PatientRow,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { computed, ref, watch } from 'vue'
import { useDebounceFn } from '@/composables/useDebounce'
import { fetchPatientListPage } from '@/shared/api/patient-api'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  select: [patient: PatientRow]
}>()

const STATUS_LABELS: Record<PatientStage, string> = {
  pending: '待诊',
  received: '已接收',
  treating: '在治',
  consulting: '会诊中',
  referring: '转诊中',
  transporting: '转运中',
  discharged: '已出院',
}

// 患者演示数据暂无来源字段，统一按手动登记展示。
const SOURCE_LABEL = '手动登记'

const patients = ref<PatientRow[]>([])
const loading = ref(false)
const keyword = ref('')
const appliedKeyword = ref('')

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const filteredPatients = computed(() => {
  const value = appliedKeyword.value
  if (!value) {
    return patients.value
  }
  return patients.value.filter(
    (patient) =>
      patient.name.includes(value) ||
      patient.patientNo.includes(value) ||
      patient.chiefComplaint.includes(value),
  )
})

const applyKeyword = useDebounceFn(() => {
  appliedKeyword.value = keyword.value.trim()
}, 300)

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    keyword.value = ''
    appliedKeyword.value = ''
    void loadPatients()
  },
)

async function loadPatients() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    const page = await fetchPatientListPage({ pageNum: 1, pageSize: 100 })
    patients.value = page.list
  } finally {
    loading.value = false
  }
}

function genderText(gender: PatientRow['gender']) {
  return gender === 'female' ? '女' : '男'
}

function ageText(age: number) {
  return age > 0 ? String(age) : '—'
}

function statusText(stage: PatientStage) {
  return STATUS_LABELS[stage]
}

function handleSelect(patient: PatientRow) {
  emit('select', patient)
}
</script>

<template>
  <el-dialog
    v-model="visible"
    class="consultation-picker"
    title="选择患者发起会诊"
    width="1120px"
    :close-on-click-modal="false"
  >
    <el-input
      v-model="keyword"
      class="consultation-picker__search"
      placeholder="姓名、编号、主诉"
      clearable
      @input="applyKeyword"
    />

    <el-table
      v-loading="loading"
      :data="filteredPatients"
      row-key="id"
      height="440"
      empty-text="暂无可选患者"
    >
      <el-table-column label="患者" min-width="190">
        <template #default="{ row }">
          <div class="picker-patient">
            <span class="picker-patient__name">{{ row.name }}</span>
            <span class="picker-patient__no">{{ row.patientNo }}</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="所属机构 / 科室" min-width="240">
        <template #default="{ row }">
          <div class="picker-org">
            <span>{{ row.organizationName || '—' }}</span>
            <span class="picker-org__dept">{{ row.departmentName || '—' }}</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="年龄 / 性别" width="140">
        <template #default="{ row }">
          {{ ageText(row.age) }} / {{ genderText(row.gender) }}
        </template>
      </el-table-column>
      <el-table-column label="主诉" min-width="160" show-overflow-tooltip>
        <template #default="{ row }"> 症状：{{ row.chiefComplaint }} </template>
      </el-table-column>
      <el-table-column label="来源" width="120">
        <template #default> {{ SOURCE_LABEL }} </template>
      </el-table-column>
      <el-table-column label="状态" width="100">
        <template #default="{ row }">
          {{ statusText(row.stage) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="120">
        <template #default="{ row }">
          <el-button type="primary" size="small" @click="handleSelect(row)"> 发起会诊 </el-button>
        </template>
      </el-table-column>
    </el-table>
  </el-dialog>
</template>

<style scoped lang="scss">
.consultation-picker__search {
  width: 360px;
  max-width: 100%;
  margin-bottom: var(--spacing-md);
}

.consultation-picker :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-container);
  --el-table-row-hover-bg-color: var(--color-bg-muted);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-base);
}

.consultation-picker :deep(.el-table th.el-table__cell) {
  height: 48px;
  padding: 10px 0;
  font-weight: 600;
}

.consultation-picker :deep(.el-table td.el-table__cell) {
  padding: 12px 0;
}

.consultation-picker :deep(.el-table .cell) {
  padding: 0 14px;
  line-height: 1.5;
}

.picker-patient,
.picker-org {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.picker-patient__name {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.picker-patient__no,
.picker-org__dept {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>

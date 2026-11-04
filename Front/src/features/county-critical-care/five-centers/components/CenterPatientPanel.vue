<script setup lang="ts">
import type {
  CenterPatient,
  CenterPatientFilter,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import type {
  DutyShift,
  Gender,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { Search } from '@element-plus/icons-vue'
import { computed, ref } from 'vue'
import { useDebounceFn } from '@/composables/useDebounce'
import { formatDate } from '@/utils/format-date'

type DisplayMode = 'card' | 'table'

type TagType = 'primary' | 'success' | 'warning' | 'danger' | 'info'

interface StageMeta {
  label: string
  tag: TagType
}

const props = defineProps<{
  duty: DutyShift | null
  list: CenterPatient[]
  total: number
  pageNum: number
  pageSize: number
  loading: boolean
  displayMode: DisplayMode
}>()

const emit = defineEmits<{
  filterChange: [filter: CenterPatientFilter]
  pageChange: [page: number]
}>()

const GENDER_TEXT: Record<Gender, string> = {
  male: '男',
  female: '女',
  unknown: '未知',
}

const STAGE_META: Record<PatientStage, StageMeta> = {
  pending: { label: '待治', tag: 'warning' },
  received: { label: '已接收', tag: 'info' },
  treating: { label: '在治', tag: 'danger' },
  consulting: { label: '会诊中', tag: 'primary' },
  referring: { label: '转诊中', tag: 'warning' },
  transporting: { label: '转运中', tag: 'primary' },
  discharged: { label: '出院', tag: 'success' },
}

const STAGE_OPTIONS = (Object.keys(STAGE_META) as PatientStage[]).map((key) => ({
  key,
  label: STAGE_META[key].label,
}))

const keyword = ref('')
const stage = ref<PatientStage | ''>('')

const hasDuty = computed(() => (props.duty?.doctors.length ?? 0) > 0)

function emitFilter() {
  emit('filterChange', { keyword: keyword.value.trim(), stage: stage.value })
}

const applyKeyword = useDebounceFn(emitFilter, 300)

function handleStageChange() {
  emitFilter()
}

function handlePageChange(page: number) {
  emit('pageChange', page)
}

function stageText(row: CenterPatient) {
  return STAGE_META[row.stage].label
}

function stageTag(row: CenterPatient) {
  return STAGE_META[row.stage].tag
}

function genderText(row: CenterPatient) {
  return GENDER_TEXT[row.gender]
}

function joinedAtText(row: CenterPatient) {
  return formatDate(row.joinedAt, 'YYYY-MM-DD HH:mm')
}

function maskPhone(phone: string) {
  return phone.replace(/^(\d{3})\d{4}(\d{4})$/, '$1****$2')
}
</script>

<template>
  <section class="fc-patients">
    <header class="fc-patients__head">
      <h2 class="fc-patients__title">患者列表</h2>
      <span class="fc-patients__count">在管 {{ total }} 人</span>
    </header>

    <div v-loading="loading" class="fc-patients__body">
      <div class="fc-patient-filter">
        <el-input
          v-model="keyword"
          class="fc-patient-filter__search"
          placeholder="姓名、编号、主诉"
          clearable
          @input="applyKeyword"
          @clear="emitFilter"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-select
          v-model="stage"
          class="fc-patient-filter__stage"
          placeholder="全部阶段"
          clearable
          @change="handleStageChange"
        >
          <el-option
            v-for="item in STAGE_OPTIONS"
            :key="item.key"
            :label="item.label"
            :value="item.key"
          />
        </el-select>
      </div>

      <div v-if="hasDuty" class="duty-bar">
        <span class="duty-badge">
          <span class="duty-badge__dot" />
          当前值班
        </span>
        <div class="duty-bar__doctors">
          <span v-for="doctor in duty?.doctors" :key="doctor.id" class="duty-bar__doctor">
            {{ doctor.departmentName }} · {{ doctor.name }}
            <em class="duty-bar__phone">{{ maskPhone(doctor.phone) }}</em>
          </span>
        </div>
        <span v-if="duty" class="duty-bar__shift">班次 {{ duty.startAt }}–{{ duty.endAt }}</span>
      </div>

      <template v-if="displayMode === 'table'">
        <el-table :data="list" row-key="id" border empty-text="当前中心暂无在管患者">
          <el-table-column prop="patientNo" label="患者编号" min-width="140" fixed="left" />
          <el-table-column prop="name" label="姓名" min-width="90" />
          <el-table-column label="性别" width="64" align="center">
            <template #default="{ row }">
              {{ genderText(row) }}
            </template>
          </el-table-column>
          <el-table-column prop="age" label="年龄" width="70" align="center" />
          <el-table-column
            prop="chiefComplaint"
            label="主诉"
            min-width="200"
            show-overflow-tooltip
          />
          <el-table-column label="阶段" width="96" align="center">
            <template #default="{ row }">
              <el-tag :type="stageTag(row)" size="small">
                {{ stageText(row) }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="床位" width="90" align="center">
            <template #default="{ row }">
              <span v-if="row.bedNo">{{ row.bedNo }}</span>
              <span v-else class="is-empty">—</span>
            </template>
          </el-table-column>
          <el-table-column
            prop="dutyDoctorName"
            label="对应值班医生"
            min-width="110"
            align="center"
          />
          <el-table-column label="入组时间" min-width="150">
            <template #default="{ row }">
              {{ joinedAtText(row) }}
            </template>
          </el-table-column>
        </el-table>
      </template>

      <div v-else class="patient-cards">
        <article v-for="row in list" :key="row.id" class="patient-card">
          <header class="patient-card__head">
            <span class="patient-card__name">{{ row.name }}</span>
            <span class="patient-card__meta">{{ genderText(row) }} · {{ row.age }} 岁</span>
            <el-tag :type="stageTag(row)" size="small">
              {{ stageText(row) }}
            </el-tag>
          </header>
          <p class="patient-card__complaint" :title="row.chiefComplaint">
            {{ row.chiefComplaint }}
          </p>
          <footer class="patient-card__foot">
            <span>床位：{{ row.bedNo ?? '—' }}</span>
            <span>值班医生：{{ row.dutyDoctorName }}</span>
            <span>{{ joinedAtText(row) }}</span>
          </footer>
        </article>
        <el-empty
          v-if="list.length === 0"
          class="patient-cards__empty"
          description="当前中心暂无在管患者"
          :image-size="72"
        />
      </div>

      <div class="fc-patient-pager">
        <el-pagination
          layout="total, prev, pager, next"
          :current-page="pageNum"
          :page-size="pageSize"
          :total="total"
          @current-change="handlePageChange"
        />
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.fc-patients__head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: var(--spacing-md);
}

.fc-patients__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.fc-patients__count {
  font-size: var(--font-size-sm);
  color: var(--el-text-color-secondary);
}

.fc-patients__body {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
}

.fc-patient-filter {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.fc-patient-filter__search {
  width: 260px;
}

.fc-patient-filter__stage {
  width: 150px;
}

.fc-patient-pager {
  display: flex;
  justify-content: flex-end;
}

.duty-bar {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--spacing-md);
  padding: 10px var(--spacing-lg);
  background: var(--el-color-primary-light-9);
  border-radius: var(--border-radius-base);

  &__doctors {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: var(--spacing-lg);
    flex: 1;
  }

  &__doctor {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
  }

  &__phone {
    margin-left: 6px;
    font-style: normal;
    color: var(--el-text-color-secondary);
  }

  &__shift {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }
}

.duty-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--el-color-primary);

  &__dot {
    width: 8px;
    height: 8px;
    background: var(--el-color-success);
    border-radius: 50%;
  }
}

.is-empty {
  color: var(--el-text-color-placeholder);
}

.patient-cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: var(--spacing-md);
}

.patient-card {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  padding: var(--spacing-lg);
  background: var(--el-fill-color-lighter);
  border-radius: var(--border-radius-base);

  &__head {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
  }

  &__name {
    font-size: var(--font-size-base);
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  &__meta {
    flex: 1;
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }

  &__complaint {
    margin: 0;
    font-size: var(--font-size-sm);
    line-height: 1.5;
    color: var(--el-text-color-regular);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  &__foot {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-sm) var(--spacing-md);
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.patient-cards__empty {
  grid-column: 1 / -1;
}
</style>

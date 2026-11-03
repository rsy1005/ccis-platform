<script setup lang="ts">
import type {
  PatientRow,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { computed, ref, watch } from 'vue'
import { mockPatientList } from '@/mocks/patient-mock'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'
import { isTemporaryPatientNo } from '@/utils/patient-no'

const props = defineProps<{
  modelValue: boolean
  /** 当前临时患者 */
  temporaryPatient: PatientRow
  /** 已关联的正式患者；有值时进入更正模式 */
  currentPatient?: PatientRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  confirm: [patient: PatientRow, reason: string]
}>()

const STAGE_LABELS: Record<PatientStage, string> = {
  pending: '待治',
  received: '已接收',
  treating: '在治',
  consulting: '会诊中',
  referring: '转诊中',
  transporting: '转运中',
  discharged: '出院',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const keyword = ref('')
const searched = ref(false)
const result = ref<PatientRow | null>(null)
const verified = ref(false)
const correctionReason = ref('')
const loading = ref(false)
const formalRows = ref<PatientRow[]>([])

/** 已有关联时进入更正模式，需要填写更正原因。 */
const isCorrect = computed(() => Boolean(props.currentPatient))

/** 患者号与就诊号都相同才视为没有变化，允许更正到同一患者的其他就诊。 */
const sameAsCurrent = computed(
  () =>
    Boolean(props.currentPatient) &&
    result.value?.patientNo === props.currentPatient?.patientNo &&
    (result.value?.relatedEventNo ?? null) === (props.currentPatient?.relatedEventNo ?? null),
)

const canConfirm = computed(
  () =>
    result.value !== null &&
    verified.value &&
    !sameAsCurrent.value &&
    (!isCorrect.value || correctionReason.value.trim().length > 0),
)

watch(
  () => props.modelValue,
  (value) => {
    if (!value) {
      return
    }
    const current = props.currentPatient
    keyword.value = current?.patientNo ?? ''
    searched.value = Boolean(current)
    result.value = current ? { ...current } : null
    verified.value = false
    correctionReason.value = ''
  },
)

// 修改查询条件后，上一次的结果不再可信
watch(
  keyword,
  () => {
    searched.value = false
    result.value = null
    verified.value = false
    correctionReason.value = ''
  },
  { flush: 'sync' },
)

async function loadFormalRows() {
  if (formalRows.value.length === 0) {
    const rows = await mockPatientList()
    formalRows.value = rows.filter((row) => !isTemporaryPatientNo(row.patientNo))
  }
  return formalRows.value
}

/** 按医院患者号或就诊号（关联事件号）精确查找正式档案。 */
async function search() {
  const key = keyword.value.trim().toUpperCase()
  if (!key) {
    return
  }
  loading.value = true
  try {
    const rows = await loadFormalRows()
    result.value =
      rows.find(
        (row) =>
          row.patientNo.toUpperCase() === key || (row.relatedEventNo ?? '').toUpperCase() === key,
      ) ?? null
    searched.value = true
  } finally {
    loading.value = false
  }
}

function stageText(stage: PatientStage) {
  return STAGE_LABELS[stage]
}

function handleConfirm() {
  if (!canConfirm.value || !result.value) {
    return
  }
  emit('confirm', result.value, correctionReason.value.trim())
  visible.value = false
}
</script>

<template>
  <el-dialog
    v-model="visible"
    class="associate-dialog"
    :title="isCorrect ? '更正关联' : '身份核对'"
    width="880px"
    :close-on-click-modal="false"
  >
    <div class="identity-check">
      <section class="identity-check__side identity-check__side--temp">
        <h3 class="identity-check__title">临时身份</h3>
        <dl class="identity-check__list">
          <div>
            <dt>临时编号</dt>
            <dd>{{ temporaryPatient.patientNo }}</dd>
          </div>
          <div>
            <dt>临时姓名</dt>
            <dd>{{ temporaryPatient.name || '临时患者' }}</dd>
          </div>
        </dl>

        <h4 class="identity-check__subtitle">本次救治信息</h4>
        <dl class="identity-check__list">
          <div>
            <dt>建档时间</dt>
            <dd>{{ formatDate(temporaryPatient.createdAt, 'YYYY-MM-DD HH:mm') }}</dd>
          </div>
          <div>
            <dt>救治机构</dt>
            <dd>{{ temporaryPatient.organizationName || '—' }}</dd>
          </div>
          <div>
            <dt>救治科室</dt>
            <dd>{{ temporaryPatient.departmentName || '—' }}</dd>
          </div>
          <div>
            <dt>当前阶段</dt>
            <dd>{{ stageText(temporaryPatient.stage) }}</dd>
          </div>
          <div>
            <dt>主诉</dt>
            <dd>{{ temporaryPatient.chiefComplaint || '—' }}</dd>
          </div>
          <div>
            <dt>关联事件</dt>
            <dd>{{ temporaryPatient.relatedEventNo || '—' }}</dd>
          </div>
        </dl>

        <p class="identity-check__note">
          关联仅变更身份信息，本次救治的体征、会诊、转运与交接记录继续保留，无需重新填写。
        </p>
      </section>

      <section class="identity-check__side">
        <h3 class="identity-check__title">正式档案</h3>
        <div v-if="currentPatient" class="identity-check__current">
          <span class="identity-check__current-label">当前关联</span>
          <span class="identity-check__current-name">{{ currentPatient.name }}</span>
          <span class="identity-check__current-no">{{ currentPatient.patientNo }}</span>
        </div>
        <div class="identity-check__search">
          <el-input
            v-model="keyword"
            placeholder="输入医院患者号或就诊号"
            clearable
            @keyup.enter="search"
          />
          <el-button type="primary" :loading="loading" :disabled="!keyword.trim()" @click="search">
            查询
          </el-button>
        </div>

        <div v-if="result" class="identity-check__result">
          <div class="identity-check__result-head">
            <span class="identity-check__result-name">{{ result.name }}</span>
            <span class="identity-badge identity-badge--formal">正式患者</span>
          </div>
          <dl class="identity-check__list">
            <div>
              <dt>患者号</dt>
              <dd>{{ result.patientNo }}</dd>
            </div>
            <div>
              <dt>性别</dt>
              <dd>{{ formatGender(result.gender) }}</dd>
            </div>
            <div>
              <dt>年龄</dt>
              <dd>{{ result.age }} 岁</dd>
            </div>
            <div>
              <dt>就诊号</dt>
              <dd>{{ result.relatedEventNo || '—' }}</dd>
            </div>
          </dl>

          <h4 class="identity-check__subtitle">本次就诊</h4>
          <dl class="identity-check__list">
            <div>
              <dt>就诊时间</dt>
              <dd>{{ formatDate(result.createdAt, 'YYYY-MM-DD HH:mm') }}</dd>
            </div>
            <div>
              <dt>就诊机构</dt>
              <dd>{{ result.organizationName || '—' }}</dd>
            </div>
            <div>
              <dt>就诊科室</dt>
              <dd>{{ result.departmentName || '—' }}</dd>
            </div>
            <div>
              <dt>主诉</dt>
              <dd>{{ result.chiefComplaint || '—' }}</dd>
            </div>
          </dl>

          <p v-if="sameAsCurrent" class="identity-check__same">
            所选档案与当前关联一致，请重新查询其他正式档案。
          </p>

          <div v-if="isCorrect" class="identity-check__reason">
            <span class="identity-check__reason-label">更正原因 <em>*</em></span>
            <el-input
              v-model="correctionReason"
              type="textarea"
              :rows="2"
              maxlength="100"
              show-word-limit
              placeholder="请填写更正原因"
            />
          </div>

          <el-checkbox v-model="verified" class="identity-check__verify">
            已核对双方为同一患者
          </el-checkbox>
        </div>

        <el-empty
          v-else-if="searched && !loading"
          description="未找到匹配的正式档案，请核对编号"
          :image-size="80"
        />
        <p v-else class="identity-check__placeholder">
          输入医院患者号或就诊号后查询正式档案，核对姓名、性别、年龄与本次就诊信息。
        </p>
      </section>
    </div>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :disabled="!canConfirm" @click="handleConfirm">
        {{ isCorrect ? '确认更正' : '确认关联' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.identity-check {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: var(--spacing-lg);
}

.identity-check__side {
  min-width: 0;
  padding: var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.identity-check__side--temp {
  background: var(--color-warning-bg);
  border-color: var(--color-warning);
}

.identity-check__title {
  margin: 0 0 var(--spacing-md);
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.identity-check__subtitle {
  margin: var(--spacing-lg) 0 var(--spacing-sm);
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.identity-check__list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  margin: 0;
}

.identity-check__list > div {
  display: grid;
  grid-template-columns: 76px minmax(0, 1fr);
  gap: var(--spacing-sm);
}

.identity-check__list dt {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.identity-check__list dd {
  margin: 0;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text);
  word-break: break-word;
}

.identity-check__note {
  padding-top: var(--spacing-md);
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-xs);
  line-height: 1.7;
  color: var(--color-text-secondary);
  border-top: 1px dashed var(--color-border);
}

.identity-check__current {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: var(--spacing-sm);
  padding: var(--spacing-sm) var(--spacing-md);
  margin-bottom: var(--spacing-md);
  background: var(--color-bg-active);
  border-radius: var(--border-radius-sm);
}

.identity-check__current-label {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.identity-check__current-name {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.identity-check__current-no {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.identity-check__search {
  display: flex;
  gap: var(--spacing-sm);
}

.identity-check__result {
  margin-top: var(--spacing-md);
}

.identity-check__result-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-md);
}

.identity-check__result-name {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.identity-check__same {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-warning);
}

.identity-check__reason {
  margin-top: var(--spacing-md);
}

.identity-check__reason-label {
  display: block;
  margin-bottom: var(--spacing-xs);
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.identity-check__reason-label em {
  font-style: normal;
  color: var(--color-danger);
}

.identity-check__verify {
  margin-top: var(--spacing-md);
}

.identity-check__placeholder {
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.7;
  color: var(--color-text-secondary);
}

.identity-badge {
  flex: none;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.identity-badge--formal {
  color: var(--color-success);
  background: var(--color-success-bg);
}

@media (width <= 900px) {
  .identity-check {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>

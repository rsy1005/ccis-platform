<script setup lang="ts">
import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'
import type { LedgerPatient, PendingAdmitAction } from '@/shared/api/handover-api'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'
import { useDict } from '@/composables/useDict'
import { HANDOVER_UNITS } from '@/features/handover-center/types/handover-unit'
import { formatDate } from '@/utils/format-date'

type TagType = 'primary' | 'success' | 'info' | 'warning' | 'danger'

const props = defineProps<{
  patients: LedgerPatient[]
  loading: boolean
  unit: HandoverUnit
}>()

const emit = defineEmits<{
  action: [
    action: PendingAdmitAction,
    patient: LedgerPatient,
    payload?: { unit?: HandoverUnit; reason?: string },
  ]
}>()

const { label: severityLabel, color: severityColor } = useDict('patient_severity')
const { label: unitLabel } = useDict('handover_unit')

const TONE_MAP: Record<string, TagType> = {
  red: 'danger',
  orange: 'warning',
  green: 'success',
  gray: 'info',
}

const transferVisible = ref(false)
const transferPatient = ref<LedgerPatient | null>(null)
const transferUnit = ref<HandoverUnit | ''>('')

const transferOptions = computed(() => HANDOVER_UNITS.filter((item) => item !== props.unit))

function tagType(patient: LedgerPatient): TagType {
  return TONE_MAP[severityColor(patient.severity) ?? ''] ?? 'info'
}

function timeText(value: string) {
  return formatDate(value, 'MM-DD HH:mm')
}

function openTransfer(patient: LedgerPatient) {
  transferPatient.value = patient
  transferUnit.value = ''
  transferVisible.value = true
}

function confirmTransfer() {
  const patient = transferPatient.value
  if (!patient) {
    return
  }
  if (!transferUnit.value) {
    ElMessage.warning('请选择目标单元')
    return
  }
  transferVisible.value = false
  emit('action', 'TRANSFER_OTHER', patient, { unit: transferUnit.value, reason: '转其他单元' })
}
</script>

<template>
  <section v-loading="props.loading" class="pending-pool">
    <header class="pending-pool__head">
      <span class="pending-pool__title">待入区</span>
      <span class="pending-pool__hint">
        共 {{ props.patients.length }} 人等待处置：确认 / 暂缓 / 退回急诊 / 转其他单元
      </span>
    </header>
    <div v-if="props.patients.length" class="pending-pool__list">
      <article v-for="patient in props.patients" :key="patient.id" class="pending-card">
        <div class="pending-card__top">
          <span class="pending-card__name">{{ patient.name }}</span>
          <el-tag size="small" :type="tagType(patient)" effect="light">
            {{ severityLabel(patient.severity) }}
          </el-tag>
        </div>
        <div class="pending-card__meta">
          <span>{{ patient.gender === 'male' ? '男' : '女' }} · {{ patient.age }} 岁</span>
          <span>登记号 {{ patient.regNo }}</span>
          <span>到达 {{ timeText(patient.admittedAt) }}</span>
        </div>
        <div class="pending-card__diag">{{ patient.diagnosis.join('、') }}</div>
        <div class="pending-card__actions">
          <el-button size="small" type="primary" @click="emit('action', 'CONFIRM', patient)">
            确认入区
          </el-button>
          <el-button size="small" @click="emit('action', 'HOLD', patient, { reason: '暂缓观察' })">
            暂缓
          </el-button>
          <el-button
            size="small"
            @click="emit('action', 'RETURN_ER', patient, { reason: '退回急诊' })"
          >
            退回急诊
          </el-button>
          <el-button size="small" text @click="openTransfer(patient)"> 转其他单元 </el-button>
        </div>
      </article>
    </div>
    <el-empty v-else-if="!props.loading" description="暂无待入区患者" :image-size="64" />

    <el-dialog v-model="transferVisible" title="转其他单元" width="420px">
      <el-form label-width="80px">
        <el-form-item label="患者">
          <span>{{ transferPatient?.name }}（{{ transferPatient?.bedNo }}）</span>
        </el-form-item>
        <el-form-item label="目标单元">
          <el-select
            v-model="transferUnit"
            placeholder="请选择目标单元"
            class="pending-dialog__select"
          >
            <el-option
              v-for="item in transferOptions"
              :key="item"
              :label="unitLabel(item)"
              :value="item"
            />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="transferVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmTransfer"> 确认转入 </el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.pending-pool {
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.pending-pool__head {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
}

.pending-pool__title {
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.pending-pool__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.pending-pool__list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: var(--spacing-sm);
}

.pending-card {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 10px 12px;
  background: var(--color-warning-bg);
  border: 1px solid var(--color-border);
  border-left: 3px solid var(--color-warning);
  border-radius: var(--border-radius-base);
}

.pending-card__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-xs);
}

.pending-card__name {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.pending-card__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 2px 10px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.pending-card__diag {
  overflow: hidden;
  font-size: var(--font-size-xs);
  color: var(--color-text);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pending-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-xs);
  margin-top: 2px;

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}

.pending-dialog__select {
  width: 100%;
}
</style>

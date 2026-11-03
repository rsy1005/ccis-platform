<script setup lang="ts">
import type { LedgerPatient } from '@/shared/api/handover-api'
import { MoreFilled } from '@element-plus/icons-vue'
import { useDict } from '@/composables/useDict'
import { SPECIAL_TAG_LABELS } from '@/features/handover-center/constants/special-patient-rules'
import { formatDate } from '@/utils/format-date'

type TagType = 'primary' | 'success' | 'info' | 'warning' | 'danger'
type PatientActionKind = 'TRANSFER' | 'DISCHARGE' | 'TRANSFER_DEPT' | 'DEATH' | 'EICU' | 'RESCUE'

const props = defineProps<{
  patient: LedgerPatient
  highlight: boolean
  selectable?: boolean
  selected?: boolean
}>()

const emit = defineEmits<{
  open: [patient: LedgerPatient]
  action: [kind: PatientActionKind, patient: LedgerPatient]
  toggleSelect: [patient: LedgerPatient]
  record: [patient: LedgerPatient]
}>()

const { label: severityLabel, color: severityColor } = useDict('patient_severity')
const { label: careTagLabel, color: careTagColor } = useDict('handover_clinical_tag')

const TONE_MAP: Record<string, TagType> = {
  red: 'danger',
  orange: 'warning',
  green: 'success',
  gray: 'info',
}

const EXTRA_TAG_LABELS: Record<string, string> = {
  PRONE: '俯卧位通气',
  BIS: 'BIS 监测',
  NICOM: 'NICOM 监测',
  RESTRAINT: '保护性约束',
  TRANSFUSION: '输血',
}

function tagType(patient: LedgerPatient): TagType {
  return TONE_MAP[severityColor(patient.severity) ?? ''] ?? 'info'
}

function careType(tag: string): TagType {
  const color = careTagColor(tag) ?? ''
  if (color === 'red') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'purple') {
    return 'info'
  }
  if (color === 'cyan') {
    return 'success'
  }
  return 'primary'
}

function tagLabel(tag: string) {
  return EXTRA_TAG_LABELS[tag] ?? SPECIAL_TAG_LABELS[tag] ?? tag
}

function regNoText(regNo: string) {
  return regNo.slice(-6)
}

function timeText(value: string) {
  return formatDate(value, 'MM-DD HH:mm')
}

function action(kind: PatientActionKind) {
  emit('action', kind, props.patient)
}
</script>

<template>
  <article
    class="bed-card"
    :class="{
      'bed-card--critical': props.patient.severity === 'CRITICAL',
      'is-highlight': props.highlight,
    }"
    @click="emit('open', props.patient)"
  >
    <header class="bed-card__head">
      <el-checkbox
        v-if="props.selectable"
        class="bed-card__check"
        :model-value="Boolean(props.selected)"
        @click.stop
        @change="emit('toggleSelect', props.patient)"
      />
      <span class="bed-card__bed">{{ props.patient.bedNo }}</span>
      <el-dropdown trigger="hover" @click.stop>
        <span class="bed-card__menu" @click.stop>
          <el-icon><MoreFilled /></el-icon>
        </span>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item @click.stop="action('TRANSFER')"> 转入其他单元 </el-dropdown-item>
            <el-dropdown-item @click.stop="action('EICU')"> 转 EICU </el-dropdown-item>
            <el-dropdown-item @click.stop="action('RESCUE')"> 转抢救区 </el-dropdown-item>
            <el-dropdown-item @click.stop="action('TRANSFER_DEPT')"> 转科 </el-dropdown-item>
            <el-dropdown-item @click.stop="action('DISCHARGE')"> 离院 </el-dropdown-item>
            <el-dropdown-item divided @click.stop="action('DEATH')"> 死亡 </el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </header>

    <div class="bed-card__name">
      {{ props.patient.name }}
      <span class="bed-card__basic">
        {{ props.patient.gender === 'male' ? '男' : '女' }} · {{ props.patient.age }} 岁
      </span>
    </div>

    <div class="bed-card__meta">
      <span>登记号 …{{ regNoText(props.patient.regNo) }}</span>
      <span>入区 {{ timeText(props.patient.admittedAt) }}</span>
    </div>

    <div class="bed-card__diag">首诊断：{{ props.patient.diagnosis[0] ?? '待明确' }}</div>

    <div class="bed-card__care">
      <el-tag
        v-for="tag in props.patient.careTags"
        :key="tag"
        size="small"
        :type="careType(tag)"
        effect="plain"
      >
        {{ careTagLabel(tag) }}
      </el-tag>
    </div>

    <div class="bed-card__tags">
      <el-tag size="small" :type="tagType(props.patient)" effect="light">
        {{ severityLabel(props.patient.severity) }}
      </el-tag>
      <span v-for="tag in props.patient.tags" :key="tag" class="tag-chip">
        {{ tagLabel(tag) }}
      </span>
    </div>

    <div v-if="props.patient.allergy" class="bed-card__note bed-card__note--danger">
      过敏：{{ props.patient.allergy }}
    </div>
    <div v-if="props.patient.lastShiftNote" class="bed-card__note">
      上一班：{{ props.patient.lastShiftNote }}
    </div>

    <footer class="bed-card__foot">
      <span v-if="props.patient.handoverSignature" class="bed-card__sign">
        已签 {{ props.patient.handoverSignature.name }}
      </span>
      <span v-else class="bed-card__sign bed-card__sign--none">未签名</span>
      <el-button size="small" link type="primary" @click.stop="emit('record', props.patient)">
        交班记录
      </el-button>
    </footer>
  </article>
</template>

<style scoped lang="scss">
.bed-card {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  padding: 10px 12px;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-left: 3px solid var(--color-border-strong);
  border-radius: var(--border-radius-base);
  transition:
    box-shadow 0.15s,
    border-color 0.15s;
}

.bed-card:hover {
  border-color: var(--color-primary-light);
  box-shadow: var(--shadow-sm);
}

.bed-card--critical {
  border-left-color: var(--color-danger);
  background: var(--color-danger-bg);
}

.bed-card.is-highlight {
  outline: 2px solid var(--color-primary);
  outline-offset: 1px;
}

.bed-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-xs);
}

.bed-card__bed {
  padding: 1px 8px;
  font-size: var(--font-size-xs);
  font-weight: 600;
  color: var(--color-on-primary);
  background: var(--color-secondary);
  border-radius: var(--border-radius-sm);
}

.bed-card__menu {
  display: inline-flex;
  padding: 2px;
  color: var(--color-text-secondary);
  cursor: pointer;
}

.bed-card__name {
  display: flex;
  align-items: baseline;
  gap: 8px;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.bed-card__basic {
  font-size: var(--font-size-xs);
  font-weight: 400;
  color: var(--color-text-secondary);
}

.bed-card__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 2px 10px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.bed-card__diag {
  overflow: hidden;
  font-size: var(--font-size-xs);
  color: var(--color-text);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.bed-card__check {
  margin-right: 2px;
}

.bed-card__care {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.bed-card__note {
  overflow: hidden;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.bed-card__note--danger {
  color: var(--color-danger);
}

.bed-card__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-xs);
  padding-top: 4px;
  border-top: 1px dashed var(--color-border-light);
}

.bed-card__sign {
  font-size: var(--font-size-xs);
  color: var(--color-success);
}

.bed-card__sign--none {
  color: var(--color-text-placeholder);
}

.bed-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 2px;
}

.tag-chip {
  padding: 1px 6px;
  font-size: var(--font-size-xs);
  color: var(--color-secondary);
  background: var(--color-primary-soft);
  border-radius: var(--border-radius-sm);
}
</style>

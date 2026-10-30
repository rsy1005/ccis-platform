<script setup lang="ts">
import type { PatientTag } from '@/features/handover-center/types/handover-patient'
import type { LedgerPatient } from '@/shared/api/handover-api'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'
import { useDict } from '@/composables/useDict'
import { getUnitTemplate } from '@/features/handover-center/constants/handover-templates'
import { SPECIAL_TAG_LABELS } from '@/features/handover-center/constants/special-patient-rules'
import { PATIENT_TAGS } from '@/features/handover-center/types/handover-patient'
import { formatDate } from '@/utils/format-date'

type TagType = 'primary' | 'success' | 'info' | 'warning' | 'danger'
type PatientActionKind = 'TRANSFER' | 'DISCHARGE' | 'TRANSFER_DEPT' | 'DEATH' | 'EICU' | 'RESCUE'

interface LocalActionLog {
  id: string
  patientId: string
  patientName: string
  label: string
  at: string
}

const props = defineProps<{
  patient: LedgerPatient | null
  logs: LocalActionLog[]
  canSpecial: boolean
  canManageTags: boolean
}>()

const emit = defineEmits<{
  special: [patient: LedgerPatient]
  action: [kind: PatientActionKind, patient: LedgerPatient]
  tagAdd: [tag: PatientTag]
  tagRemove: [tag: PatientTag]
}>()

const visible = defineModel<boolean>({ required: true })

const { label: severityLabel, color: severityColor } = useDict('patient_severity')
const { label: unitLabel } = useDict('handover_unit')
const { label: careTagLabel } = useDict('handover_clinical_tag')

const tagToAdd = ref<PatientTag | ''>('')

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

const patientLogs = computed(() =>
  props.patient ? props.logs.filter((log) => log.patientId === props.patient?.id) : [],
)

const availableTags = computed<PatientTag[]>(() => {
  if (!props.patient) {
    return []
  }
  return PATIENT_TAGS.filter((tag) => !props.patient?.tags.includes(tag))
})

function tagType(patient: LedgerPatient): TagType {
  return TONE_MAP[severityColor(patient.severity) ?? ''] ?? 'info'
}

function tagLabel(tag: string) {
  return EXTRA_TAG_LABELS[tag] ?? SPECIAL_TAG_LABELS[tag] ?? tag
}

function sourceLabel(patient: LedgerPatient) {
  const section = getUnitTemplate(patient.unit).sections.find((item) => item.key === 'admitDetail')
  return section?.items?.find((item) => item.id === patient.source)?.label ?? patient.source
}

function timeText(value: string) {
  return formatDate(value, 'MM-DD HH:mm')
}

function handleAddTag() {
  if (!tagToAdd.value) {
    ElMessage.warning('请选择要添加的标签')
    return
  }
  emit('tagAdd', tagToAdd.value)
  tagToAdd.value = ''
}
</script>

<template>
  <el-drawer
    v-model="visible"
    :title="props.patient ? `${props.patient.name} · ${props.patient.bedNo}` : '患者详情'"
    size="520px"
  >
    <div v-if="props.patient" class="detail">
      <section class="detail__section">
        <header class="detail__head">
          <span class="detail__title">基础信息</span>
          <el-tag size="small" :type="tagType(props.patient)" effect="light">
            {{ severityLabel(props.patient.severity) }}
          </el-tag>
        </header>
        <dl class="detail__grid">
          <div class="detail__item">
            <dt>性别 / 年龄</dt>
            <dd>
              {{ props.patient.gender === 'male' ? '男' : '女' }} · {{ props.patient.age }} 岁
            </dd>
          </div>
          <div class="detail__item">
            <dt>登记号</dt>
            <dd>{{ props.patient.regNo }}</dd>
          </div>
          <div class="detail__item">
            <dt>所在单元</dt>
            <dd>
              {{ unitLabel(props.patient.unit) }}
              <span v-if="props.patient.zone"> · {{ props.patient.zone }} 区</span>
            </dd>
          </div>
          <div class="detail__item">
            <dt>入区时间</dt>
            <dd>{{ timeText(props.patient.admittedAt) }}</dd>
          </div>
          <div class="detail__item">
            <dt>入区来源</dt>
            <dd>{{ sourceLabel(props.patient) }}</dd>
          </div>
          <div class="detail__item">
            <dt>首诊断</dt>
            <dd>{{ props.patient.diagnosis[0] ?? '待明确' }}</dd>
          </div>
        </dl>
        <div class="detail__diag">
          <span class="detail__diag-label">诊断：</span>
          {{ props.patient.diagnosis.join('、') }}
        </div>
      </section>

      <section class="detail__section">
        <header class="detail__head">
          <span class="detail__title">快捷动作</span>
        </header>
        <div class="detail__actions">
          <el-button
            v-if="props.canSpecial"
            size="small"
            type="primary"
            plain
            @click="emit('special', props.patient)"
          >
            特殊患者病情卡
          </el-button>
          <el-button size="small" @click="emit('action', 'TRANSFER', props.patient)">
            转入其他单元
          </el-button>
          <el-button size="small" @click="emit('action', 'EICU', props.patient)">
            转 EICU
          </el-button>
          <el-button size="small" @click="emit('action', 'RESCUE', props.patient)">
            转抢救区
          </el-button>
          <el-button size="small" @click="emit('action', 'TRANSFER_DEPT', props.patient)">
            转科
          </el-button>
          <el-button size="small" @click="emit('action', 'DISCHARGE', props.patient)">
            离院
          </el-button>
          <el-button
            size="small"
            type="danger"
            plain
            @click="emit('action', 'DEATH', props.patient)"
          >
            死亡
          </el-button>
        </div>
      </section>

      <section class="detail__section">
        <header class="detail__head">
          <span class="detail__title">交班签名与上一班备注</span>
        </header>
        <dl class="detail__grid">
          <div class="detail__item">
            <dt>最近签名</dt>
            <dd>
              <span v-if="props.patient.handoverSignature" class="detail__sign">
                {{ props.patient.handoverSignature.name }} ·
                {{ timeText(props.patient.handoverSignature.at) }}
              </span>
              <span v-else class="detail__empty">未签名</span>
            </dd>
          </div>
          <div class="detail__item">
            <dt>过敏史</dt>
            <dd>{{ props.patient.allergy || '无' }}</dd>
          </div>
        </dl>
        <div v-if="props.patient.lastShiftNote" class="detail__note">
          上一班：{{ props.patient.lastShiftNote }}
        </div>
        <div v-if="props.patient.careTags.length" class="detail__tags">
          <el-tag
            v-for="tag in props.patient.careTags"
            :key="tag"
            size="small"
            type="warning"
            effect="plain"
          >
            {{ careTagLabel(tag) }}
          </el-tag>
        </div>
      </section>

      <section class="detail__section">
        <header class="detail__head">
          <span class="detail__title">标签管理</span>
          <span class="detail__hint">标签驱动交班计数与特殊患者规则</span>
        </header>
        <div class="detail__tags">
          <el-tag
            v-for="tag in props.patient.tags"
            :key="tag"
            size="small"
            effect="plain"
            :closable="props.canManageTags"
            @close="emit('tagRemove', tag)"
          >
            {{ tagLabel(tag) }}
          </el-tag>
          <span v-if="!props.patient.tags.length" class="detail__empty">暂无标签</span>
        </div>
        <div v-if="props.canManageTags" class="detail__tag-add">
          <el-select
            v-model="tagToAdd"
            size="small"
            placeholder="选择标签"
            class="detail__tag-select"
          >
            <el-option
              v-for="tag in availableTags"
              :key="tag"
              :label="tagLabel(tag)"
              :value="tag"
            />
          </el-select>
          <el-button size="small" type="primary" plain @click="handleAddTag"> 添加 </el-button>
        </div>
      </section>

      <section class="detail__section">
        <header class="detail__head">
          <span class="detail__title">事件时间线</span>
        </header>
        <el-timeline v-if="patientLogs.length" class="detail__timeline">
          <el-timeline-item
            v-for="log in patientLogs"
            :key="log.id"
            :timestamp="timeText(log.at)"
            placement="top"
          >
            {{ log.label }}
          </el-timeline-item>
        </el-timeline>
        <p v-else class="detail__empty">暂无事件记录，以下为患者基础信息</p>
      </section>
    </div>
  </el-drawer>
</template>

<style scoped lang="scss">
.detail {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.detail__section {
  padding-bottom: var(--spacing-md);
  border-bottom: 1px solid var(--color-border-light);
}

.detail__head {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
}

.detail__title {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.detail__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.detail__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-sm) var(--spacing-md);
  margin: 0;
}

.detail__sign {
  color: var(--color-success);
}

.detail__note {
  margin-top: var(--spacing-sm);
  padding: 6px 8px;
  font-size: var(--font-size-xs);
  color: var(--color-text);
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-sm);
}

.detail__item dt {
  margin-bottom: 2px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.detail__item dd {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--color-text);
}

.detail__diag {
  margin-top: var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text);
}

.detail__diag-label {
  color: var(--color-text-secondary);
}

.detail__actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-xs);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}

.detail__tags {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-xs);
  margin-bottom: var(--spacing-sm);
}

.detail__tag-add {
  display: flex;
  gap: var(--spacing-xs);
}

.detail__tag-select {
  width: 200px;
}

.detail__timeline {
  padding-left: 4px;
}

.detail__empty {
  margin: 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>

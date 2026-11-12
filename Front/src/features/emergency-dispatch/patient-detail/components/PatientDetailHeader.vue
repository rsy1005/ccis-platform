<script setup lang="ts">
import type {
  Gender,
  PatientRow,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { computed } from 'vue'
import CrisisStatusTag from '@/shared/ui/CrisisStatusTag.vue'
import { isTemporaryPatientNo } from '@/utils/patient-no'

type Tone = 'red' | 'orange' | 'blue' | 'gray' | 'green'

interface StageMeta {
  label: string
  tone: Tone
}

const props = defineProps<{
  patient: PatientRow
  /** 交班单元名称；为空时不展示交班入口 */
  unitLabel?: string
  /** 已关联的正式患者；为空表示尚未关联 */
  associatedPatient?: PatientRow | null
  /** 关联/更正记录条数 */
  associationCount?: number
  /** 是否具备更正关联权限 */
  canCorrect?: boolean
  /** 危机等级 1~4；后端暂未提供字段，就绪后由父组件透传，未传时该行不展示（预留扩展位） */
  crisisLevel?: number | null
}>()

const emit = defineEmits<{
  (e: 'handover'): void
  (e: 'associate'): void
  (e: 'correct'): void
  (e: 'viewRecords'): void
}>()

const STAGE_META: Record<PatientStage, StageMeta> = {
  pending: { label: '待治', tone: 'orange' },
  received: { label: '已接收', tone: 'gray' },
  treating: { label: '在治', tone: 'red' },
  consulting: { label: '会诊中', tone: 'blue' },
  referring: { label: '转诊中', tone: 'orange' },
  transporting: { label: '转运中', tone: 'blue' },
  discharged: { label: '出院', tone: 'green' },
}

const GENDER_LABELS: Record<Gender, string> = {
  male: '男',
  female: '女',
  unknown: '未知',
}

/** 关联后展示正式身份，本次救治数据仍沿用原临时记录。 */
const displayPatient = computed(() => props.associatedPatient ?? props.patient)

/** 关联后保留原始临时编号。 */
const originalTemporaryNo = computed(() => (props.associatedPatient ? props.patient.patientNo : ''))

/** 未关联正式患者的临时患者，身份仍待确认。 */
const isTemporary = computed(
  () => !props.associatedPatient && isTemporaryPatientNo(props.patient.patientNo),
)

const identityLabel = computed(() => (isTemporary.value ? '身份待确认' : '正式患者'))

function genderText(gender: Gender) {
  return GENDER_LABELS[gender]
}

function stageMeta(stage: PatientStage) {
  return STAGE_META[stage]
}
</script>

<template>
  <header class="detail-head">
    <div class="detail-head__main">
      <div class="detail-head__identity">
        <h1 class="detail-head__name">{{ displayPatient.name }}</h1>
        <span
          class="identity-badge"
          :class="isTemporary ? 'identity-badge--pending' : 'identity-badge--formal'"
        >
          {{ identityLabel }}
        </span>
        <el-button v-if="isTemporary" size="small" type="primary" plain @click="emit('associate')">
          关联正式患者
        </el-button>
        <template v-else>
          <el-button v-if="canCorrect" size="small" plain @click="emit('correct')">
            更正关联
          </el-button>
          <el-button
            v-if="(associationCount ?? 0) > 0"
            link
            type="primary"
            size="small"
            @click="emit('viewRecords')"
          >
            查看关联记录
          </el-button>
        </template>
        <span v-if="originalTemporaryNo" class="detail-head__original-no">
          原临时编号 {{ originalTemporaryNo }}
        </span>
      </div>
      <p class="detail-head__meta">
        {{ displayPatient.patientNo }} · {{ genderText(displayPatient.gender) }} ·
        {{ displayPatient.age }} 岁 · {{ displayPatient.phone || '—' }}
      </p>
      <p class="detail-head__complaint">{{ patient.chiefComplaint || '—' }}</p>
      <div v-if="unitLabel" class="detail-head__handover">
        <el-button link type="primary" @click="emit('handover')">查看交班</el-button>
        <span class="detail-head__unit">所在单元：{{ unitLabel }}</span>
      </div>
    </div>
    <dl class="detail-head__facts">
      <div>
        <dt>机构</dt>
        <dd>{{ patient.organizationName || '—' }}</dd>
      </div>
      <div>
        <dt>科室</dt>
        <dd>{{ patient.departmentName || '—' }}</dd>
      </div>
      <div>
        <dt>床位</dt>
        <dd>{{ patient.bedNo || '未分配' }}</dd>
      </div>
      <div>
        <dt>阶段</dt>
        <dd>
          <span class="pill pill--dot" :class="`pill--${stageMeta(patient.stage).tone}`">
            {{ stageMeta(patient.stage).label }}
          </span>
        </dd>
      </div>
      <!-- 危机状态：本地映射展示，后端字段就绪后透传 crisisLevel 即可，展示组件零改动 -->
      <div v-if="props.crisisLevel != null">
        <dt>危机</dt>
        <dd>
          <CrisisStatusTag :level="props.crisisLevel" />
        </dd>
      </div>
    </dl>
  </header>
</template>

<style scoped lang="scss">
.detail-head {
  display: flex;
  justify-content: space-between;
  gap: var(--spacing-xl);
  padding-bottom: var(--spacing-xl);
  border-bottom: 1px solid var(--color-border);
}

.detail-head__main {
  min-width: 0;
}

.detail-head__identity {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
}

.detail-head__name {
  margin: 0;
  font-size: 24px;
  font-weight: 600;
  line-height: 1.3;
  color: var(--color-text);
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

.identity-badge--pending {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.identity-badge--formal {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.detail-head__original-no {
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  line-height: 1.5;
  color: var(--color-text-secondary);
  background: var(--color-bg-active);
  border-radius: var(--border-radius-sm);
}

.detail-head__meta {
  margin: var(--spacing-sm) 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.detail-head__complaint {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-base);
  line-height: 1.6;
  color: var(--color-text);
}

.detail-head__handover {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  margin-top: var(--spacing-md);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.detail-head__facts {
  display: grid;
  flex: none;
  grid-template-columns: repeat(2, minmax(110px, auto));
  gap: var(--spacing-md) 56px;
  margin: 0;
}

.detail-head__facts dt {
  font-size: var(--font-size-sm);
  color: var(--color-text-placeholder);
}

.detail-head__facts dd {
  margin: 4px 0 0;
  font-size: var(--font-size-base);
  color: var(--color-text);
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

@media (width <= 900px) {
  .detail-head {
    flex-direction: column;
  }
}
</style>

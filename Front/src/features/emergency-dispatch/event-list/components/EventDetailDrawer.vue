<script setup lang="ts">
import type { EventRow } from '@/features/emergency-dispatch/event-list/types/event'
import { computed, ref, watch } from 'vue'
import { fetchEventDetail } from '@/shared/api/event-api'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
  eventId: number | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const STAGE_LABEL: Record<string, string> = {
  received: '接警',
  dispatched: '出车',
  on_scene: '到场',
  transferring: '转运',
  arrived: '到院',
  closed: '关闭',
  voided: '作废',
}

const STATUS_LABEL: Record<string, string> = {
  draft: '草稿',
  ongoing: '进行中',
  closed: '已关闭',
  voided: '已作废',
}

const TRIAGE_LABEL: Record<string, string> = { I: 'Ⅰ级', II: 'Ⅱ级', III: 'Ⅲ级' }
const RISK_LABEL: Record<string, string> = { high: '高风险', medium: '中风险', low: '低风险' }

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const detail = ref<EventRow | null>(null)
const loading = ref(false)
const row = computed(() => detail.value)

watch(
  () => props.modelValue,
  (open) => {
    if (open && props.eventId != null) {
      void loadDetail(props.eventId)
    } else if (!open) {
      detail.value = null
    }
  },
)

async function loadDetail(id: number) {
  loading.value = true
  try {
    detail.value = await fetchEventDetail(id)
  } catch (err) {
    detail.value = null
    console.warn('[EventDetail] 加载详情失败', err)
  } finally {
    loading.value = false
  }
}

function timeText(value: string) {
  return formatDate(value, 'YYYY-MM-DD HH:mm:ss')
}

const statusText = computed(() =>
  detail.value ? (STATUS_LABEL[detail.value.status] ?? detail.value.status) : '',
)
const triageText = computed(() => (detail.value ? TRIAGE_LABEL[detail.value.triageLevel] : ''))
const diagnosisText = computed(() => detail.value?.provisionalDiagnosis || '—')
const arrivalText = computed(() =>
  detail.value?.expectedArrivalAt ? timeText(detail.value.expectedArrivalAt) : '—',
)
const patientText = computed(() => {
  const item = detail.value
  return item?.patientName ? `${item.patientName}（${item.patientNo}）` : '—'
})
</script>

<template>
  <el-drawer v-model="visible" v-loading="loading" title="事件详情" size="520px">
    <template v-if="row">
      <el-descriptions :column="1" border>
        <el-descriptions-item label="事件编号">{{ row.eventNo }}</el-descriptions-item>
        <el-descriptions-item label="状态">{{ statusText }}</el-descriptions-item>
        <el-descriptions-item label="主诉">{{ row.chiefComplaint }}</el-descriptions-item>
        <el-descriptions-item label="拟诊">{{ diagnosisText }}</el-descriptions-item>
        <el-descriptions-item label="现场地址">{{ row.address }}</el-descriptions-item>
        <el-descriptions-item label="受理机构">{{ row.organizationName }}</el-descriptions-item>
        <el-descriptions-item label="分诊">{{ triageText }}</el-descriptions-item>
        <el-descriptions-item label="阶段">{{ STAGE_LABEL[row.stage] }}</el-descriptions-item>
        <el-descriptions-item label="风险">{{ RISK_LABEL[row.riskLevel] }}</el-descriptions-item>
        <el-descriptions-item label="发生时间">{{ timeText(row.occurredAt) }}</el-descriptions-item>
        <el-descriptions-item label="预计到院">{{ arrivalText }}</el-descriptions-item>
        <el-descriptions-item label="患者">{{ patientText }}</el-descriptions-item>
      </el-descriptions>

      <div class="detail-timeline">
        <h3 class="detail-timeline__title">处置时间线</h3>
        <div v-if="row.timeline.length" class="detail-timeline__list">
          <div v-for="(item, index) in row.timeline" :key="index" class="timeline-node">
            <span class="timeline-node__dot" />
            <div class="timeline-node__body">
              <span class="timeline-node__stage">{{ STAGE_LABEL[item.stage] ?? item.stage }}</span>
              <span class="timeline-node__content">{{ item.content }}</span>
              <span class="timeline-node__time">{{ timeText(item.occurredAt) }}</span>
            </div>
          </div>
        </div>
        <p v-else class="detail-timeline__empty">暂无时间线记录</p>
      </div>
    </template>
    <el-empty v-else-if="!loading" description="暂无事件" />
  </el-drawer>
</template>

<style scoped lang="scss">
.detail-timeline {
  margin-top: var(--spacing-lg);

  &__title {
    margin: 0 0 var(--spacing-md);
    font-size: var(--font-size-base);
    font-weight: 600;
    color: var(--color-text);
  }

  &__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
  }

  &__empty {
    margin: 0;
    font-size: var(--font-size-sm);
    color: var(--color-text-secondary);
  }
}

.timeline-node {
  display: flex;
  gap: var(--spacing-sm);

  &__dot {
    flex: none;
    width: 8px;
    height: 8px;
    margin-top: 5px;
    background: var(--color-secondary);
    border-radius: 50%;
  }

  &__body {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  &__stage {
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--color-text);
  }

  &__content {
    font-size: var(--font-size-sm);
    color: var(--color-text-secondary);
  }

  &__time {
    font-size: var(--font-size-xs);
    color: var(--color-text-placeholder);
  }
}
</style>

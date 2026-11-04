<script setup lang="ts">
import type { EventDetail } from '@/features/emergency-dispatch/event-list/types/event'
import { computed, ref, watch } from 'vue'
import { fetchEventDetail } from '@/shared/api/event-api'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
  eventId: number | string | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const STATUS_LABEL: Record<string, string> = {
  ACCEPTED: '已接警',
  DISPATCHED: '已出车',
  ON_SCENE: '已到场',
  TRANSPORTING: '转运中',
  ARRIVED: '已到院',
  CLOSED: '已关闭',
}

const RISK_LABEL: Record<string, string> = {
  HIGH: '高风险',
  MEDIUM: '中风险',
  LOW: '低风险',
}

const TRIAGE_LABEL: Record<string, string> = {
  I: 'Ⅰ级',
  II: 'Ⅱ级',
  III: 'Ⅲ级',
  IV: 'Ⅳ级',
}

const GENDER_LABEL: Record<string, string> = {
  MALE: '男',
  FEMALE: '女',
  UNKNOWN: '未知',
}

const TASK_STATUS_LABEL: Record<string, string> = {
  PENDING: '待派车',
  DISPATCHED: '已派车',
  ON_SCENE: '已到场',
  TRANSPORTING: '转运中',
  ARRIVED: '已到院',
  COMPLETED: '已完成',
  CANCELLED: '已取消',
}

const AMBULANCE_STATUS_LABEL: Record<string, string> = {
  STANDBY: '待命',
  DISPATCHED: '已派车',
  ON_SCENE: '已到场',
  RETURNING: '返程中',
  OFFLINE: '离线',
  MAINTENANCE: '维修中',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const detail = ref<EventDetail | null>(null)
const loading = ref(false)

const row = computed(() => detail.value)
const patient = computed(() => detail.value?.patient ?? null)
const dispatchTask = computed(() => detail.value?.latestDispatchTask ?? null)
const ambulance = computed(() => detail.value?.ambulance ?? null)

const statusText = computed(() => label(STATUS_LABEL, detail.value?.status))
const riskText = computed(() => label(RISK_LABEL, detail.value?.riskLevel))
const triageText = computed(() => label(TRIAGE_LABEL, detail.value?.triageLevel))
const patientStageText = computed(() => label(STATUS_LABEL, patient.value?.stage))
const patientGenderText = computed(() => label(GENDER_LABEL, patient.value?.gender))
const taskStatusText = computed(() => label(TASK_STATUS_LABEL, dispatchTask.value?.status))
const ambulanceStatusText = computed(() => label(AMBULANCE_STATUS_LABEL, ambulance.value?.status))
const locationText = computed(() => {
  const location = ambulance.value?.lastLocation
  if (!location || location.longitude === null || location.latitude === null) {
    return '—'
  }
  return `${location.longitude.toFixed(6)}, ${location.latitude.toFixed(6)}`
})
const patientNoText = computed(() => patient.value?.patientNo || '—')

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

async function loadDetail(id: number | string) {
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

function label(labels: Record<string, string>, value: string | null | undefined) {
  if (!value) {
    return '—'
  }
  return labels[value] ?? value
}

function timeText(value: string | null | undefined) {
  return value ? formatDate(value, 'YYYY-MM-DD HH:mm:ss') : '—'
}
</script>

<template>
  <el-drawer v-model="visible" v-loading="loading" title="事件详情" size="560px">
    <template v-if="row">
      <el-descriptions :column="1" border>
        <el-descriptions-item label="事件编号">{{ row.eventNo }}</el-descriptions-item>
        <el-descriptions-item label="状态">{{ statusText }}</el-descriptions-item>
        <el-descriptions-item label="主诉">{{ row.chiefComplaint }}</el-descriptions-item>
        <el-descriptions-item label="现场地址">{{ row.address }}</el-descriptions-item>
        <el-descriptions-item label="呼叫时间">{{ timeText(row.callTime) }}</el-descriptions-item>
        <el-descriptions-item label="发生时间">{{ timeText(row.occurredAt) }}</el-descriptions-item>
        <el-descriptions-item label="分诊">{{ triageText }}</el-descriptions-item>
        <el-descriptions-item label="风险">{{ riskText }}</el-descriptions-item>
        <el-descriptions-item label="目标机构">{{ row.targetOrgId || '—' }}</el-descriptions-item>
        <el-descriptions-item label="目标科室">{{ row.targetDeptId || '—' }}</el-descriptions-item>
        <el-descriptions-item label="版本">{{ row.version }}</el-descriptions-item>
        <el-descriptions-item label="更新时间">{{ timeText(row.updatedAt) }}</el-descriptions-item>
      </el-descriptions>

      <section class="detail-section">
        <h3 class="detail-section__title">患者信息</h3>
        <el-descriptions v-if="patient" :column="1" border>
          <el-descriptions-item label="姓名">{{ patient.name }}</el-descriptions-item>
          <el-descriptions-item label="患者编号">{{ patientNoText }}</el-descriptions-item>
          <el-descriptions-item label="性别">{{ patientGenderText }}</el-descriptions-item>
          <el-descriptions-item label="年龄">
            {{ patient.age === null ? '—' : `${patient.age} 岁` }}
          </el-descriptions-item>
          <el-descriptions-item label="患者阶段">{{ patientStageText }}</el-descriptions-item>
          <el-descriptions-item label="数据来源">
            {{ patient.sourceSystem || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="同步时间">
            {{ timeText(patient.syncedAt) }}
          </el-descriptions-item>
          <el-descriptions-item label="数据权限">
            <el-tag v-if="patient.readOnly" type="info" effect="plain">只读</el-tag>
            <span v-else>可编辑</span>
          </el-descriptions-item>
        </el-descriptions>
        <p v-else class="detail-section__empty">未绑定患者</p>
      </section>

      <section class="detail-section">
        <h3 class="detail-section__title">最新调度任务</h3>
        <el-descriptions v-if="dispatchTask" :column="1" border>
          <el-descriptions-item label="任务号">
            {{ dispatchTask.taskNo }}
          </el-descriptions-item>
          <el-descriptions-item label="120 任务号">
            {{ dispatchTask.extTaskNo || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="任务状态">{{ taskStatusText }}</el-descriptions-item>
          <el-descriptions-item label="救护车 ID">
            {{ dispatchTask.ambulanceId || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="派车时间">
            {{ timeText(dispatchTask.dispatchedAt) }}
          </el-descriptions-item>
        </el-descriptions>
        <p v-else class="detail-section__empty">暂无调度任务</p>
      </section>

      <section class="detail-section">
        <h3 class="detail-section__title">执行车辆</h3>
        <el-descriptions v-if="ambulance" :column="1" border>
          <el-descriptions-item label="车辆编号">{{ ambulance.vehicleCode }}</el-descriptions-item>
          <el-descriptions-item label="车牌号">{{ ambulance.plateNo }}</el-descriptions-item>
          <el-descriptions-item label="车辆状态">{{ ambulanceStatusText }}</el-descriptions-item>
          <el-descriptions-item label="最新定位">{{ locationText }}</el-descriptions-item>
          <el-descriptions-item label="定位时间">
            {{ timeText(ambulance.lastLocation.locatedAt) }}
          </el-descriptions-item>
        </el-descriptions>
        <p v-else class="detail-section__empty">暂无执行车辆</p>
      </section>
    </template>
    <el-empty v-else-if="!loading" description="暂无事件" />
  </el-drawer>
</template>

<style scoped lang="scss">
.detail-section {
  margin-top: var(--spacing-lg);

  &__title {
    margin: 0 0 var(--spacing-md);
    font-size: var(--font-size-base);
    font-weight: 600;
    color: var(--color-text);
  }

  &__empty {
    margin: 0;
    font-size: var(--font-size-sm);
    color: var(--color-text-secondary);
  }
}
</style>

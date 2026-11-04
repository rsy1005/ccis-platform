<script setup lang="ts">
import type { AmbulanceDetail } from '@/features/emergency-dispatch/dispatch-list/api/vehicle-detail-api'
import { computed, ref, watch } from 'vue'
import { fetchVehicleDetail } from '@/features/emergency-dispatch/dispatch-list/api/vehicle-detail-api'
import {
  evaluateStatusTimeout,
  statusTimeoutText,
} from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  vehicleId: number | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const STATUS_LABEL: Record<string, string> = {
  standby: '待命',
  dispatched: '出警中',
  on_scene: '现场处置',
  returning: '返程途中',
  offline: '离线',
  maintenance: '维保',
}

const TASK_STATUS_LABEL: Record<string, string> = {
  PENDING: '待派车',
  DISPATCHED: '已派车',
  ON_SCENE: '已到场',
  TRANSPORTING: '转运中',
  ARRIVE_HOSPITAL: '已到院',
  COMPLETED: '已完成',
}

const SHIFT_TYPE_LABEL: Record<string, string> = {
  DAY: '白班',
  NIGHT: '夜班',
  MIDDLE: '中班',
  FULL: '全天',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const detail = ref<AmbulanceDetail | null>(null)
const loading = ref(false)

watch(
  () => props.modelValue,
  (open) => {
    if (open && props.vehicleId != null) {
      void loadDetail(props.vehicleId)
    } else if (!open) {
      detail.value = null
    }
  },
)

async function loadDetail(id: number) {
  loading.value = true
  try {
    detail.value = await fetchVehicleDetail(id)
  } catch (error) {
    detail.value = null
    showActionError(error)
  } finally {
    loading.value = false
  }
}

const statusText = computed(() =>
  detail.value ? (STATUS_LABEL[detail.value.status] ?? detail.value.status) : '',
)
const sinceText = computed(() =>
  detail.value?.statusSince ? formatDate(detail.value.statusSince, 'YYYY-MM-DD HH:mm') : '—',
)
const crewText = computed(() =>
  detail.value?.crewNames.length ? detail.value.crewNames.join(' / ') : '—',
)
const timeoutText = computed(() => {
  if (!detail.value) {
    return ''
  }
  const info = evaluateStatusTimeout(detail.value.status, detail.value.statusSince)
  return info.isTimeout ? statusTimeoutText(info) : ''
})
const syncText = computed(() => {
  if (!detail.value) {
    return '—'
  }
  if (detail.value.syncStatus === 'FAILED') {
    return '同步失败，展示旧数据'
  }
  const at = formatDate(detail.value.syncedAt, 'MM-DD HH:mm')
  return at ? `已于 ${at} 同步` : '—'
})

function taskStatusText(status: string) {
  return TASK_STATUS_LABEL[status] ?? status
}

function shiftTypeText(type: string) {
  return SHIFT_TYPE_LABEL[type] ?? type
}
</script>

<template>
  <el-drawer v-model="visible" v-loading="loading" title="车辆详情" size="480px">
    <template v-if="detail">
      <el-descriptions :column="1" border>
        <el-descriptions-item label="车牌">{{ detail.plateNo }}</el-descriptions-item>
        <el-descriptions-item label="车辆编号">{{ detail.vehicleCode }}</el-descriptions-item>
        <el-descriptions-item label="车辆类型">{{ detail.vehicleType || '—' }}</el-descriptions-item>
        <el-descriptions-item label="车辆型号">{{ detail.model || '—' }}</el-descriptions-item>
        <el-descriptions-item label="当前状态">{{ statusText }}</el-descriptions-item>
        <el-descriptions-item label="在线状态">
          {{ detail.online ? '在线' : '离线' }}
        </el-descriptions-item>
        <el-descriptions-item label="状态开始时间">{{ sinceText }}</el-descriptions-item>
        <el-descriptions-item v-if="timeoutText" label="超时提醒">
          <span class="ambulance-detail__timeout">{{ timeoutText }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="所属机构">{{ detail.organizationName }}</el-descriptions-item>
        <el-descriptions-item label="当班司机">
          {{ detail.currentDriverName || '—' }}
        </el-descriptions-item>
        <el-descriptions-item label="随车班组">{{ crewText }}</el-descriptions-item>
        <el-descriptions-item label="关联事件">{{ detail.taskNo || '—' }}</el-descriptions-item>
        <el-descriptions-item label="数据同步">{{ syncText }}</el-descriptions-item>
      </el-descriptions>

      <section v-if="detail.currentTask" class="detail-section">
        <h3 class="detail-section__title">当前调度任务</h3>
        <el-descriptions :column="2" border size="small">
          <el-descriptions-item label="任务号">
            {{ detail.currentTask.taskNo }}
          </el-descriptions-item>
          <el-descriptions-item label="任务状态">
            {{ taskStatusText(detail.currentTask.status) }}
          </el-descriptions-item>
          <el-descriptions-item label="事件号" :span="2">
            {{ detail.currentTask.eventNo || '—' }}
          </el-descriptions-item>
        </el-descriptions>
      </section>

      <section v-if="detail.eventSummary" class="detail-section">
        <h3 class="detail-section__title">关联事件</h3>
        <el-descriptions :column="2" border size="small">
          <el-descriptions-item label="事件号">
            {{ detail.eventSummary.eventNo }}
          </el-descriptions-item>
          <el-descriptions-item label="风险等级">
            {{ detail.eventSummary.riskLevel }}
          </el-descriptions-item>
          <el-descriptions-item label="主诉" :span="2">
            {{ detail.eventSummary.chiefComplaint || '—' }}
          </el-descriptions-item>
        </el-descriptions>
      </section>

      <section v-if="detail.lastLocation" class="detail-section">
        <h3 class="detail-section__title">最新定位</h3>
        <el-descriptions :column="1" border size="small">
          <el-descriptions-item label="经纬度">
            {{ detail.lastLocation.longitude }}, {{ detail.lastLocation.latitude }}
          </el-descriptions-item>
          <el-descriptions-item label="定位时间">
            {{ formatDate(detail.lastLocation.locatedAt) }}
          </el-descriptions-item>
        </el-descriptions>
      </section>

      <section v-if="detail.todayShifts.length" class="detail-section">
        <h3 class="detail-section__title">当日班组</h3>
        <ul class="detail-list">
          <li v-for="shift in detail.todayShifts" :key="shift.id">
            {{ shiftTypeText(shift.shiftType) }}：{{ formatDate(shift.startAt, 'HH:mm') }} -
            {{ formatDate(shift.endAt, 'HH:mm') }}
          </li>
        </ul>
      </section>

      <section v-if="detail.devices.length" class="detail-section">
        <h3 class="detail-section__title">车载设备</h3>
        <ul class="detail-list">
          <li v-for="device in detail.devices" :key="device.id">
            {{ device.deviceCode }} · {{ device.deviceType }}
            <span :class="device.online ? 'is-online' : 'is-offline'">
              {{ device.online ? '在线' : '离线' }}
            </span>
          </li>
        </ul>
      </section>
    </template>
    <el-empty v-else-if="!loading" description="暂无车辆" />
  </el-drawer>
</template>

<style scoped lang="scss">
.ambulance-detail__timeout {
  font-weight: 600;
  color: var(--color-danger);
}

.detail-section {
  margin-top: var(--spacing-lg);
}

.detail-section__title {
  margin: 0 0 var(--spacing-sm);
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.detail-list {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding-left: 18px;
  margin: 0;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text);
}

.is-online {
  margin-left: 6px;
  font-size: var(--font-size-xs);
  color: var(--color-success);
}

.is-offline {
  margin-left: 6px;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}
</style>

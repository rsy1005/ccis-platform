<script setup lang="ts">
import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import { computed, ref, watch } from 'vue'
import {
  evaluateStatusTimeout,
  statusTimeoutText,
} from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import { fetchAmbulanceDetail } from '@/shared/api/ambulance-api'
import { formatDate } from '@/utils/format-date'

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
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const detail = ref<AmbulanceRow | null>(null)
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
    detail.value = await fetchAmbulanceDetail(id)
  } catch (err) {
    detail.value = null
    console.warn('[AmbulanceDetail] 加载详情失败', err)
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
</script>

<template>
  <el-drawer v-model="visible" v-loading="loading" title="车辆详情" size="440px">
    <template v-if="detail">
      <el-descriptions :column="1" border>
        <el-descriptions-item label="车牌">{{ detail.plateNo }}</el-descriptions-item>
        <el-descriptions-item label="车辆编号">{{ detail.vehicleCode }}</el-descriptions-item>
        <el-descriptions-item label="当前状态">{{ statusText }}</el-descriptions-item>
        <el-descriptions-item label="状态开始时间">{{ sinceText }}</el-descriptions-item>
        <el-descriptions-item v-if="timeoutText" label="超时提醒">
          <span class="ambulance-detail__timeout">{{ timeoutText }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="所属单位">{{ detail.organizationName }}</el-descriptions-item>
        <el-descriptions-item label="绑定医院">{{ detail.hospitalName }}</el-descriptions-item>
        <el-descriptions-item label="随车班组">{{ crewText }}</el-descriptions-item>
        <el-descriptions-item label="关联事件">{{ detail.taskNo ?? '—' }}</el-descriptions-item>
      </el-descriptions>
    </template>
    <el-empty v-else-if="!loading" description="暂无车辆" />
  </el-drawer>
</template>

<style scoped lang="scss">
.ambulance-detail__timeout {
  font-weight: 600;
  color: var(--color-danger);
}
</style>

<script setup lang="ts">
import type { VehicleLocation } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type {
  RealtimeVehicle,
  VehicleTrackPoint,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, ref, watch } from 'vue'
import { fetchVehicleTrack } from '@/features/emergency-dispatch/realtime-dispatch/api/vehicle-track-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  vehicle: RealtimeVehicle | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const track = ref<VehicleTrackPoint[]>([])
const latestLocation = ref<VehicleLocation | null>(null)
const range = ref<[string, string] | null>(null)
const loading = ref(false)

const title = computed(() => (props.vehicle ? `${props.vehicle.plateNo} · 轨迹回放` : '轨迹回放'))

/** 默认查询最近两小时，避免一次拉取全量轨迹。 */
function defaultRange(): [string, string] {
  const end = new Date()
  const start = new Date(end.getTime() - 2 * 60 * 60 * 1000)
  return [formatDate(start), formatDate(end)]
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    track.value = []
    latestLocation.value = null
    if (props.vehicle) {
      range.value = defaultRange()
      void loadTrack()
    }
  },
)

async function loadTrack() {
  if (!props.vehicle) {
    return
  }
  loading.value = true
  try {
    const [startTime, endTime] = range.value ?? []
    const result = await fetchVehicleTrack(props.vehicle.id, {
      startTime,
      endTime,
      maxPoints: 500,
    })
    track.value = result.points
    latestLocation.value = result.latestLocation
  } catch (error) {
    track.value = []
    latestLocation.value = null
    showActionError(error)
  } finally {
    loading.value = false
  }
}

function timeText(point: VehicleTrackPoint) {
  return formatDate(point.time, 'HH:mm:ss')
}
</script>

<template>
  <el-dialog v-model="visible" :title="title" width="560px" :close-on-click-modal="false">
    <div class="track-filter">
      <el-date-picker
        v-model="range"
        type="datetimerange"
        value-format="YYYY-MM-DD HH:mm:ss"
        start-placeholder="开始时间"
        end-placeholder="结束时间"
        :clearable="false"
      />
      <el-button type="primary" :loading="loading" @click="loadTrack">查询</el-button>
    </div>

    <p v-if="latestLocation" class="track-latest">
      最新定位：{{ latestLocation.longitude }}, {{ latestLocation.latitude }} ·
      {{ formatDate(latestLocation.locatedAt, 'MM-DD HH:mm:ss') }}
    </p>

    <div v-loading="loading" class="track-list">
      <div v-for="(point, index) in track" :key="index" class="track-item">
        <span class="track-item__index">{{ index + 1 }}</span>
        <span class="track-item__time">{{ timeText(point) }}</span>
        <span class="track-item__coord">{{ point.lng }}, {{ point.lat }}</span>
      </div>
      <el-empty v-if="!loading && track.length === 0" description="暂无轨迹数据" :image-size="60" />
    </div>
    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.track-filter {
  display: flex;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-md);
}

.track-filter :deep(.el-date-editor) {
  flex: 1;
  min-width: 0;
}

.track-latest {
  margin: 0 0 var(--spacing-sm);
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.track-list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  min-height: 120px;
}

.track-item {
  display: grid;
  grid-template-columns: 28px 90px 1fr;
  gap: var(--spacing-sm);
  align-items: center;
  padding: 8px 12px;
  font-size: var(--font-size-sm);
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-sm);
}

.track-item__index {
  color: var(--color-text-placeholder);
  font-variant-numeric: tabular-nums;
}

.track-item__time {
  color: var(--color-text-secondary);
  font-variant-numeric: tabular-nums;
}

.track-item__coord {
  color: var(--color-text);
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}
</style>

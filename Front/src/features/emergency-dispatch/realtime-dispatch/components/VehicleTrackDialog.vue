<script setup lang="ts">
import type {
  RealtimeVehicle,
  VehicleTrackPoint,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, ref, watch } from 'vue'
import { mockFetchVehicleTrack } from '@/mocks/realtime-dispatch-mock'
import { formatDate } from '@/utils/format-date'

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
const loading = ref(false)

const title = computed(() => (props.vehicle ? `${props.vehicle.plateNo} · 轨迹回放` : '轨迹回放'))

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    track.value = []
    if (props.vehicle) {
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
    track.value = await mockFetchVehicleTrack(props.vehicle.id)
  } finally {
    loading.value = false
  }
}

function timeText(point: VehicleTrackPoint) {
  return formatDate(point.time, 'HH:mm:ss')
}
</script>

<template>
  <el-dialog v-model="visible" :title="title" width="480px" :close-on-click-modal="false">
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

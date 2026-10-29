<script setup lang="ts">
import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type {
  RealtimeVehicle,
  StatusTone,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDebounceFn } from '@/composables/useDebounce'
import RealtimeMapPanel from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeMapPanel.vue'
import RealtimeTaskCard from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeTaskCard.vue'
import RealtimeVehicleItem from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeVehicleItem.vue'
import VehicleCabinDialog from '@/features/emergency-dispatch/realtime-dispatch/components/VehicleCabinDialog.vue'
import { mockRealtimeVehicleList } from '@/mocks/realtime-dispatch-mock'
import { formatDate } from '@/utils/format-date'

interface StatusMeta {
  label: string
  tone: StatusTone
}

const STATUS_META: Record<AmbulanceStatus, StatusMeta> = {
  standby: { label: '待命', tone: 'gray' },
  dispatched: { label: '出警中', tone: 'orange' },
  on_scene: { label: '现场处置', tone: 'red' },
  returning: { label: '返程途中', tone: 'blue' },
}

const ACTIVE_STATUSES: AmbulanceStatus[] = ['dispatched', 'on_scene']

const STATUS_OPTIONS = (Object.keys(STATUS_META) as AmbulanceStatus[]).map((value) => ({
  value,
  label: STATUS_META[value].label,
}))

const router = useRouter()

const vehicles = ref<RealtimeVehicle[]>([])
const loading = ref(false)
const selectedId = ref<number | null>(null)
const keyword = ref('')
const appliedKeyword = ref('')
const statusFilter = ref<AmbulanceStatus | ''>('')
const gpsUpdatedAt = ref(formatDate(new Date(), 'HH:mm'))
const cabinVisible = ref(false)
const cabinVehicle = ref<RealtimeVehicle | null>(null)

const applyKeyword = useDebounceFn(() => {
  appliedKeyword.value = keyword.value.trim()
}, 300)

const activeVehicles = computed(() =>
  vehicles.value.filter((vehicle) => ACTIVE_STATUSES.includes(vehicle.status)),
)

const filteredVehicles = computed(() =>
  vehicles.value.filter((vehicle) => {
    if (
      appliedKeyword.value &&
      !vehicle.plateNo.toLowerCase().includes(appliedKeyword.value.toLowerCase())
    ) {
      return false
    }
    if (statusFilter.value && vehicle.status !== statusFilter.value) {
      return false
    }
    return true
  }),
)

const gpsVehicleCount = computed(
  () => vehicles.value.filter((vehicle) => vehicle.location !== null).length,
)

onMounted(() => {
  void load()
})

async function load() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    vehicles.value = await mockRealtimeVehicleList()
    if (!vehicles.value.some((vehicle) => vehicle.id === selectedId.value)) {
      const first = vehicles.value.find((vehicle) => vehicle.taskNo !== null) ?? vehicles.value[0]
      selectedId.value = first?.id ?? null
    }
    gpsUpdatedAt.value = formatDate(new Date(), 'HH:mm')
  } finally {
    loading.value = false
  }
}

function statusMeta(vehicle: RealtimeVehicle) {
  return STATUS_META[vehicle.status]
}

function selectVehicle(id: number) {
  selectedId.value = id
}

function handleViewCabin(vehicle: RealtimeVehicle) {
  cabinVehicle.value = vehicle
  cabinVisible.value = true
}

function handleConsult() {
  void router.push({ name: 'consultations' })
}

function handleOpenIntake() {
  void router.push({ name: 'patient-register', hash: '#sync' })
}

function handleSceneRegister() {
  void router.push({ name: 'patient-register', hash: '#scene' })
}
</script>

<template>
  <section class="feature-page realtime-page">
    <aside class="realtime-page__dispatch">
      <header class="column-head">
        <h2 class="column-head__title">当前出警车辆信息</h2>
        <span class="count-badge">{{ activeVehicles.length }}</span>
      </header>

      <div v-loading="loading" class="dispatch-list">
        <RealtimeTaskCard
          v-for="vehicle in activeVehicles"
          :key="vehicle.id"
          :vehicle="vehicle"
          :status-label="statusMeta(vehicle).label"
          :status-tone="statusMeta(vehicle).tone"
          :active="vehicle.id === selectedId"
          @select="selectVehicle(vehicle.id)"
          @consult="handleConsult"
          @view-cabin="handleViewCabin(vehicle)"
        />

        <el-empty
          v-if="!loading && activeVehicles.length === 0"
          class="column-empty"
          description="暂无出警车辆"
          :image-size="64"
        />
      </div>

      <footer class="dispatch-actions">
        <el-button type="primary" @click="handleOpenIntake"> 120 信息接入 </el-button>
        <el-button @click="handleSceneRegister"> 现场会诊登记 </el-button>
      </footer>
    </aside>

    <aside class="realtime-page__monitor">
      <header class="column-head">
        <h2 class="column-head__title">车辆监控</h2>
        <span class="count-pill">{{ filteredVehicles.length }} 辆</span>
      </header>

      <div class="monitor-filter">
        <el-input
          v-model="keyword"
          class="monitor-filter__input"
          placeholder="搜索车牌"
          clearable
          @input="applyKeyword"
        />
        <el-select
          v-model="statusFilter"
          class="monitor-filter__select"
          placeholder="全部状态"
          clearable
        >
          <el-option
            v-for="item in STATUS_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </div>

      <div v-loading="loading" class="vehicle-list">
        <RealtimeVehicleItem
          v-for="vehicle in filteredVehicles"
          :key="vehicle.id"
          :vehicle="vehicle"
          :status-label="statusMeta(vehicle).label"
          :active="vehicle.id === selectedId"
          @select="selectVehicle(vehicle.id)"
        />

        <el-empty
          v-if="!loading && filteredVehicles.length === 0"
          class="column-empty"
          description="暂无匹配车辆"
          :image-size="64"
        />
      </div>
    </aside>

    <RealtimeMapPanel
      class="realtime-page__map"
      :vehicle-count="gpsVehicleCount"
      :updated-at="gpsUpdatedAt"
    />

    <VehicleCabinDialog v-model="cabinVisible" :vehicle="cabinVehicle" @consult="handleConsult" />
  </section>
</template>

<style scoped lang="scss">
.realtime-page {
  display: grid;
  grid-template-rows: minmax(0, 1fr);
  grid-template-columns: minmax(300px, 1fr) minmax(250px, 0.85fr) minmax(0, 2.6fr);
  gap: var(--spacing-md);
  height: 100%;
  min-height: 560px;
}

.realtime-page__dispatch,
.realtime-page__monitor {
  display: flex;
  flex-direction: column;
  min-width: 0;
  min-height: 0;
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.column-head {
  display: flex;
  flex: none;
  align-items: center;
  gap: var(--spacing-sm);
  padding: 14px 16px 12px;
}

.column-head__title {
  margin: 0;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.count-badge,
.count-pill {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  height: 20px;
  padding: 0 7px;
  font-size: var(--font-size-xs);
  font-weight: 600;
  line-height: 1;
  color: var(--color-text-inverse);
  background: var(--color-warning);
  border-radius: 10px;
}

.dispatch-list {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 10px;
  min-height: 0;
  padding: 0 14px 14px;
  overflow-y: auto;
}

.dispatch-actions {
  display: grid;
  flex: none;
  grid-template-columns: 1.1fr 1fr;
  gap: 10px;
  padding: 12px 14px;
  border-top: 1px solid var(--color-border-light);
}

.dispatch-actions :deep(.el-button) {
  width: 100%;
  margin-left: 0;
}

.monitor-filter {
  display: flex;
  flex: none;
  flex-direction: column;
  gap: 10px;
  padding: 0 14px 12px;
}

.monitor-filter__input,
.monitor-filter__select {
  width: 100%;
}

.vehicle-list {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 8px;
  min-height: 0;
  padding: 0 12px 12px;
  overflow-y: auto;
}

.realtime-page__map {
  min-width: 0;
  min-height: 0;
}

.column-empty {
  margin-top: 24px;
}
</style>

<script setup lang="ts">
import type { BedBoundDevice, BedDetail } from '@/shared/api/bed-overview-api'
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import { fetchBedDetail, fetchBedDevices } from '@/shared/api/bed-overview-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  bedId: string | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const { label: bedStatusLabel, color: bedStatusColor } = useDict('bed_status')
const { label: deviceStatusLabel, color: deviceStatusColor } = useDict('device_status')
const router = useRouter()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const detail = ref<BedDetail | null>(null)
const devices = ref<BedBoundDevice[]>([])
const loading = ref(false)
const deviceLoading = ref(false)

const GENDER_LABELS: Record<string, string> = {
  MALE: '男',
  FEMALE: '女',
}

/** GET /beds/{id}，详情不复用列表行数据。 */
async function loadDetail() {
  if (!props.bedId) {
    return
  }
  loading.value = true
  try {
    detail.value = await fetchBedDetail(props.bedId)
  } catch (error) {
    detail.value = null
    showActionError(error)
  } finally {
    loading.value = false
  }
}

/** GET /beds/{id}/devices，绑定设备单独请求。 */
async function loadDevices() {
  if (!props.bedId) {
    return
  }
  deviceLoading.value = true
  try {
    devices.value = await fetchBedDevices(props.bedId)
  } catch (error) {
    devices.value = []
    showActionError(error)
  } finally {
    deviceLoading.value = false
  }
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    detail.value = null
    devices.value = []
    void loadDetail()
    void loadDevices()
  },
)

function elTagType(color?: string) {
  if (color === 'red') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'green') {
    return 'success'
  }
  if (color === 'blue') {
    return 'primary'
  }
  return 'info'
}

const vitalItems = computed(() => {
  const vitals = detail.value?.vitals
  if (!vitals) {
    return []
  }
  return [
    { key: 'HR', label: '心率', value: `${vitals.hr} bpm` },
    { key: 'SpO2', label: '血氧', value: `${vitals.spo2}%` },
    { key: 'RR', label: '呼吸', value: `${vitals.rr} /分` },
    { key: 'NIBP', label: '血压', value: `${vitals.nibp} mmHg` },
    { key: 'TEMP', label: '体温', value: `${vitals.temp} ℃` },
  ]
})

function goMonitor() {
  if (!detail.value) {
    return
  }
  visible.value = false
  void router.push({
    name: 'critical-grassroots-bed-monitor',
    params: { feedId: detail.value.id },
  })
}
</script>

<template>
  <el-dialog
    v-model="visible"
    :title="`床位监护详情 · ${detail?.bedNo ?? ''}`"
    width="640px"
    :close-on-click-modal="false"
  >
    <div v-loading="loading" class="bed-monitor-detail">
      <template v-if="detail">
        <section class="bm-info">
          <div class="bm-info__row">
            <span class="bm-info__label">所属机构</span>
            <span class="bm-info__value">{{ detail.hospital }}</span>
          </div>
          <div class="bm-info__row">
            <span class="bm-info__label">科室 / 床位</span>
            <span class="bm-info__value">{{ detail.deptName }} · {{ detail.bedNo }}</span>
          </div>
          <div class="bm-info__row">
            <span class="bm-info__label">床位状态</span>
            <el-tag :type="elTagType(bedStatusColor(detail.status))" size="small" effect="light">
              {{ bedStatusLabel(detail.status) ?? detail.status }}
            </el-tag>
          </div>
          <div class="bm-info__row">
            <span class="bm-info__label">患者</span>
            <span v-if="detail.patient" class="bm-info__value">
              {{ detail.patient.name }} · {{ GENDER_LABELS[detail.patient.gender] }} ·
              {{ detail.patient.age }} 岁 · {{ detail.patient.diagnosis }}
            </span>
            <span v-else class="bm-info__value bm-info__value--muted">暂无在床患者</span>
          </div>
        </section>

        <section class="bm-section">
          <header class="bm-section__header">
            <h3>摄像头</h3>
            <el-tag :type="detail.camera.online ? 'success' : 'info'" size="small" effect="plain">
              {{ detail.camera.online ? '在线' : '离线' }}
            </el-tag>
          </header>
          <div class="bm-camera">
            <div class="bm-camera__frame">
              <span class="bm-camera__name">{{ detail.camera.cameraName }}</span>
              <code class="bm-camera__url">{{ detail.camera.playUrl }}</code>
            </div>
          </div>
        </section>

        <section class="bm-section">
          <header class="bm-section__header">
            <h3>当前体征</h3>
            <span v-if="detail.vitals" class="bm-section__meta">
              {{ detail.vitals.updatedAt }} 更新
            </span>
          </header>
          <div v-if="vitalItems.length" class="bm-vitals">
            <div v-for="item in vitalItems" :key="item.key" class="bm-vitals__item">
              <span class="bm-vitals__label">{{ item.key }}</span>
              <span class="bm-vitals__value">{{ item.value }}</span>
              <span class="bm-vitals__name">{{ item.label }}</span>
            </div>
          </div>
          <el-empty v-else description="该床位暂无实时体征" :image-size="60" />
        </section>

        <section class="bm-section">
          <header class="bm-section__header">
            <h3>绑定设备（{{ devices.length }}）</h3>
          </header>
          <div v-loading="deviceLoading">
            <el-table v-if="devices.length" :data="devices" size="small" stripe>
              <el-table-column prop="code" label="设备编号" width="140" />
              <el-table-column prop="typeLabel" label="类型" width="90" />
              <el-table-column prop="model" label="型号" min-width="150" show-overflow-tooltip />
              <el-table-column label="状态" width="90" align="center">
                <template #default="{ row }">
                  <el-tag
                    :type="elTagType(deviceStatusColor(row.status))"
                    size="small"
                    effect="plain"
                  >
                    {{ deviceStatusLabel(row.status) ?? row.status }}
                  </el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="boundAt" label="绑定时间" width="140" />
            </el-table>
            <el-empty v-else description="该床位暂无绑定设备" :image-size="60" />
          </div>
        </section>
      </template>
      <el-empty v-else-if="!loading" description="床位详情加载失败" />
    </div>

    <template #footer>
      <el-button type="primary" :disabled="!detail" @click="goMonitor">进入床位监护</el-button>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.bed-monitor-detail {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  min-height: 200px;
  max-height: 68vh;
  overflow-y: auto;
}

.bm-info {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: var(--spacing-md);
  border-radius: var(--border-radius-base);
  background: var(--el-fill-color-light);
  border-left: 4px solid var(--el-color-primary);

  &__row {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    font-size: var(--font-size-sm);
  }

  &__label {
    min-width: 76px;
    color: var(--el-text-color-secondary);
    flex-shrink: 0;
  }

  &__value {
    color: var(--el-text-color-primary);
    font-weight: 500;

    &--muted {
      color: var(--el-text-color-placeholder);
      font-weight: 400;
    }
  }
}

.bm-section {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);

  &__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);

    h3 {
      margin: 0;
      font-size: var(--font-size-base);
      font-weight: 600;
    }
  }

  &__meta {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.bm-camera {
  &__frame {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 16px;
    border-radius: var(--border-radius-base);
    background: #0f172a;
    color: #e2e8f0;
  }

  &__name {
    font-size: var(--font-size-sm);
    font-weight: 600;
  }

  &__url {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 11px;
    color: #93c5fd;
    word-break: break-all;
  }
}

.bm-vitals {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 8px;

  &__item {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 8px 4px;
    border-radius: 8px;
    background: var(--el-color-primary-light-9);
  }

  &__label {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  &__value {
    margin-top: 2px;
    font-size: var(--font-size-sm);
    font-weight: 700;
    color: var(--el-color-primary);
  }

  &__name {
    font-size: 10px;
    color: var(--el-text-color-placeholder);
  }
}
</style>

<script setup lang="ts">
import type { DeviceDetail } from '@/shared/api/bedside-devices-api'
import { computed, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import {
  COLLECTION_STATUS_LABELS,
  COLLECTION_STATUS_TAG_TYPES,
  EXT_SOURCE_LABELS,
  SYNC_STATUS_LABELS,
} from '@/features/county-critical-care/bedside-devices/bedside-device-display'
import { fetchDeviceDetail } from '@/shared/api/bedside-devices-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  deviceId: string | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const { label: statusLabel, color: statusColor } = useDict('device_status')

const loading = ref(false)
const detail = ref<DeviceDetail | null>(null)

/** GET /devices/{id}，详情独立于列表请求。 */
async function loadDetail() {
  if (!props.deviceId) {
    return
  }
  loading.value = true
  try {
    detail.value = await fetchDeviceDetail(props.deviceId)
  } catch (error) {
    detail.value = null
    showActionError(error)
  } finally {
    loading.value = false
  }
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    detail.value = null
    void loadDetail()
  },
)

const statusClass = computed(() =>
  detail.value ? `detail-header--${detail.value.status.toLowerCase()}` : '',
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

const infoRows = computed(() => {
  const row = detail.value
  if (!row) {
    return []
  }
  const bindInfo =
    [row.boundDept, row.bedNo, row.patientName].filter(Boolean).join(' · ') || '未绑定'
  return [
    { label: '设备类型', value: `${row.typeLabel} · ${row.model}` },
    { label: '所属科室', value: row.orgDept },
    { label: '绑定信息', value: bindInfo },
    { label: '镜像来源', value: `${EXT_SOURCE_LABELS[row.extSource]}（${row.extId}）` },
    { label: '同步信息', value: `${SYNC_STATUS_LABELS[row.syncStatus]} · ${row.syncedAt}` },
  ]
})
</script>

<template>
  <el-dialog
    v-model="visible"
    :title="`设备详情 · ${detail?.code ?? ''}`"
    width="620px"
    :close-on-click-modal="false"
  >
    <div v-loading="loading" class="device-detail">
      <template v-if="detail">
        <section class="detail-header" :class="statusClass">
          <div v-for="row in infoRows" :key="row.label" class="detail-header__row">
            <span class="detail-header__label">{{ row.label }}</span>
            <span class="detail-header__value">{{ row.value }}</span>
          </div>
          <div class="detail-header__row">
            <span class="detail-header__label">当前状态</span>
            <span class="detail-header__status">
              <el-tag :type="elTagType(statusColor(detail.status))" size="small" effect="dark">
                {{ statusLabel(detail.status) ?? detail.status }}
              </el-tag>
              <el-tag
                :type="COLLECTION_STATUS_TAG_TYPES[detail.collectionStatus]"
                size="small"
                effect="plain"
              >
                采集：{{ COLLECTION_STATUS_LABELS[detail.collectionStatus] }}
              </el-tag>
            </span>
          </div>
        </section>
      </template>
      <el-empty v-else-if="!loading" description="设备详情加载失败" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.device-detail {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  min-height: 160px;
  max-height: 68vh;
  overflow-y: auto;
}

.detail-header {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: var(--spacing-md);
  background: var(--el-fill-color-light);
  border-radius: var(--border-radius-base);
  border-left: 4px solid var(--el-text-color-placeholder);

  &--in_use {
    border-left-color: var(--el-color-success);
  }

  &--bound {
    border-left-color: var(--el-color-primary);
  }

  &--maintenance {
    border-left-color: var(--el-color-danger);
  }

  &__row {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    font-size: var(--font-size-sm);
  }

  &__label {
    min-width: 72px;
    color: var(--el-text-color-secondary);
    flex-shrink: 0;
  }

  &__value {
    color: var(--el-text-color-primary);
    font-weight: 500;
    word-break: break-all;
  }

  &__status {
    display: inline-flex;
    gap: 6px;
  }
}
</style>

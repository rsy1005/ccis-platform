<script setup lang="ts">
import type { DeviceRow, DeviceUseRecord } from '@/shared/api/bedside-devices-api'
import { computed, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { fetchDeviceRecords } from '@/shared/api/bedside-devices-api'

const props = defineProps<{
  modelValue: boolean
  row: DeviceRow | null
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
const records = ref<DeviceUseRecord[]>([])

watch(
  () => props.modelValue,
  async (opened) => {
    if (!opened || !props.row) {
      return
    }
    loading.value = true
    try {
      records.value = await fetchDeviceRecords(props.row.id)
    } finally {
      loading.value = false
    }
  },
)

const infoBlock = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  return {
    type: `${row.type} · ${row.model}`,
    dept: row.orgDept,
    status: row.status,
  }
})

const statusClass = computed(() => {
  const row = props.row
  if (!row) {
    return ''
  }
  return `detail-header--${row.status.toLowerCase()}`
})

function recordStatusClass(s: DeviceUseRecord['status']) {
  return {
    'detail-record--active': s === 'IN_USE',
    'detail-record--ok': s === 'RETURNED_OK',
    'detail-record--abnormal': s === 'RETURNED_ABNORMAL',
  }
}

function recordStatusLabel(s: DeviceUseRecord['status']) {
  if (s === 'IN_USE') {
    return '使用中'
  }
  if (s === 'RETURNED_OK') {
    return '正常归还'
  }
  return '异常归还'
}
</script>

<template>
  <el-dialog
    v-model="visible"
    :title="`设备详情 · ${row?.code ?? ''}`"
    width="560px"
    :close-on-click-modal="false"
  >
    <section v-if="infoBlock" class="detail-header" :class="statusClass">
      <div class="detail-header__row">
        <span class="detail-header__label">设备类型</span>
        <span class="detail-header__value">{{ infoBlock.type }}</span>
      </div>
      <div class="detail-header__row">
        <span class="detail-header__label">所属科室</span>
        <span class="detail-header__value">{{ infoBlock.dept }}</span>
      </div>
      <div class="detail-header__row">
        <span class="detail-header__label">当前状态</span>
        <span class="detail-header__status">
          <el-tag
            :color="statusColor(infoBlock.status) ?? ''" :type="
              (statusColor(infoBlock.status) ?? '') === 'green'
                ? 'success'
                : (statusColor(infoBlock.status) ?? '') === 'red'
                  ? 'danger'
                  : (statusColor(infoBlock.status) ?? '') === 'blue'
                    ? 'primary'
                    : 'info'
            " size="small" effect="dark"
          >
            {{ statusLabel(infoBlock.status) ?? infoBlock.status }}
          </el-tag>
        </span>
      </div>
    </section>

    <section class="detail-records">
      <div class="detail-records__title">使用记录（最近 3 次）</div>
      <div v-loading="loading" class="detail-timeline">
        <div
          v-for="rec in records"
          :key="rec.id"
          class="detail-record"
          :class="recordStatusClass(rec.status)"
        >
          <span class="detail-record__dot" />
          <div class="detail-record__body">
            <div class="detail-record__head">
              <span class="detail-record__status">{{ recordStatusLabel(rec.status) }}</span>
              <span class="detail-record__time">
                {{ rec.startTime }}
                <template v-if="rec.endTime"> — {{ rec.endTime }}</template>
              </span>
            </div>
            <div class="detail-record__desc">
              {{ rec.doctorName }}
              <template v-if="rec.bedNo"> · {{ rec.bedNo }}</template>
              <template v-if="rec.duration"> · {{ rec.duration }}</template>
              <template v-if="rec.remark"> · <em>{{ rec.remark }}</em></template>
            </div>
          </div>
        </div>
        <el-empty v-if="!loading && records.length === 0" description="暂无使用记录" />
      </div>
    </section>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.detail-header {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: var(--spacing-md);
  margin-bottom: var(--spacing-lg);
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
  }

  &__status {
    display: inline-flex;
  }
}

.detail-records {
  &__title {
    margin-bottom: var(--spacing-sm);
    font-size: var(--font-size-base);
    font-weight: 600;
  }
}

.detail-timeline {
  display: flex;
  flex-direction: column;
  gap: 0;
  max-height: 320px;
  overflow-y: auto;
}

.detail-record {
  display: flex;
  gap: var(--spacing-md);
  padding: var(--spacing-sm) 0;
  border-bottom: 1px solid var(--el-border-color-lighter);

  &:last-child {
    border-bottom: none;
  }

  &__dot {
    flex-shrink: 0;
    width: 10px;
    height: 10px;
    margin-top: 6px;
    border-radius: 50%;
    background: var(--el-text-color-placeholder);
  }

  &__body {
    flex: 1;
    min-width: 0;
  }

  &__head {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
  }

  &__status {
    font-size: var(--font-size-sm);
    font-weight: 600;
  }

  &__time {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__desc {
    margin-top: 2px;
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);

    em {
      font-style: normal;
      color: var(--el-color-warning);
    }
  }

  &.detail-record--active {
    .detail-record__dot,
    .detail-record__status {
      color: var(--el-color-success);
    }
    .detail-record__dot {
      background: var(--el-color-success);
      animation: dot-pulse 1.6s ease-in-out infinite;
    }
  }

  &.detail-record--ok {
    .detail-record__dot,
    .detail-record__status {
      color: var(--el-color-success);
    }
    .detail-record__dot {
      background: var(--el-color-success);
    }
  }

  &.detail-record--abnormal {
    .detail-record__dot,
    .detail-record__status {
      color: var(--el-color-warning);
    }
    .detail-record__dot {
      background: var(--el-color-warning);
    }
  }
}

@keyframes dot-pulse {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.3;
  }
}
</style>

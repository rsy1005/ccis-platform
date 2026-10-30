<script setup lang="ts">
import type { ExternalSystemRow, IntegrationStatus } from '@/shared/api/external-systems-api'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'
import {
  METHOD_LABEL,
  STATUS_META,
} from '@/features/system-config/external-systems/constants/external-system-meta'
import { testIntegration, updateIntegrationStatus } from '@/shared/api/external-systems-api'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
  row: ExternalSystemRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const status = ref<IntegrationStatus>('connected')
const testing = ref(false)

const statusOptions = Object.entries(STATUS_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const info = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  const statusMeta = STATUS_META[row.status]
  return {
    name: row.name,
    vendor: row.vendor,
    method: METHOD_LABEL[row.method] ?? row.method,
    status: statusMeta.label,
    statusTag: statusMeta.tag,
    endpoint: row.endpoint,
    lastSyncAt: row.lastSyncAt ? formatDate(row.lastSyncAt, 'YYYY-MM-DD HH:mm:ss') : '—',
    connectedAt: formatDate(row.connectedAt, 'YYYY-MM-DD'),
    owner: `${row.owner}（${row.ownerPhone}）`,
    remark: row.remark || '—',
  }
})

watch(
  () => props.modelValue,
  (opened) => {
    if (opened && props.row) {
      status.value = props.row.status
    }
  },
)

async function handleSaveStatus() {
  if (!props.row) {
    return
  }
  await updateIntegrationStatus(props.row.id, status.value)
  ElMessage.success('接入状态已更新（演示）')
  emit('updated')
  visible.value = false
}

async function handleTest() {
  if (!props.row) {
    return
  }
  testing.value = true
  try {
    const result = await testIntegration(props.row.id)
    if (result.success) {
      ElMessage.success(`连接正常，响应 ${result.latencyMs}ms`)
    } else {
      ElMessage.error('连接失败，请检查配置')
    }
  } finally {
    testing.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="外部系统接入详情" width="640px">
    <template v-if="info">
      <el-descriptions :column="2" border>
        <el-descriptions-item label="系统名称">{{ info.name }}</el-descriptions-item>
        <el-descriptions-item label="厂商">{{ info.vendor }}</el-descriptions-item>
        <el-descriptions-item label="接入方式">{{ info.method }}</el-descriptions-item>
        <el-descriptions-item label="接入状态">
          <el-tag :type="info.statusTag" effect="light">{{ info.status }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="接口地址" :span="2">{{ info.endpoint }}</el-descriptions-item>
        <el-descriptions-item label="最近同步">{{ info.lastSyncAt }}</el-descriptions-item>
        <el-descriptions-item label="接入时间">{{ info.connectedAt }}</el-descriptions-item>
        <el-descriptions-item label="负责人" :span="2">{{ info.owner }}</el-descriptions-item>
        <el-descriptions-item label="备注" :span="2">{{ info.remark }}</el-descriptions-item>
      </el-descriptions>
    </template>
    <el-empty v-else description="暂无详情" />

    <template #footer>
      <div class="detail-footer">
        <div class="detail-footer__left">
          <el-select v-model="status" class="detail-footer__select" placeholder="接入状态">
            <el-option
              v-for="item in statusOptions"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
          <el-button type="primary" @click="handleSaveStatus"> 保存状态 </el-button>
          <el-button :loading="testing" @click="handleTest"> 连通性测试 </el-button>
        </div>
        <el-button @click="visible = false"> 关闭 </el-button>
      </div>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.detail-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);

  &__left {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
  }

  &__select {
    width: 140px;
  }
}
</style>

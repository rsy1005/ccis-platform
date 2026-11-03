<script setup lang="ts">
import type { RegisterDraftStatus } from '@/features/emergency-dispatch/patient-register/types/registration'
import { computed } from 'vue'

const props = defineProps<{
  status: RegisterDraftStatus
  savedAt: string
  errorMessage?: string
  restorable: boolean
  syncing: boolean
}>()

const emit = defineEmits<{
  restore: []
  discard: []
  retry: []
}>()

const STATUS_LABELS: Record<RegisterDraftStatus, string> = {
  saved: '已保存',
  pending: '待同步',
  failed: '失败',
}

const statusLabel = computed(() => STATUS_LABELS[props.status])

const description = computed(() => {
  if (props.restorable) {
    return props.status === 'failed'
      ? `发现 ${props.savedAt} 暂存的资料，上次同步失败：${props.errorMessage ?? '网络异常'}。`
      : `发现 ${props.savedAt} 暂存的资料（${statusLabel.value}），恢复后可继续录入。`
  }
  if (props.status === 'failed') {
    return `同步失败：${props.errorMessage ?? '网络异常'}。资料已保留在本机，可重试。`
  }
  if (props.status === 'pending') {
    return props.syncing
      ? '正在同步到服务器，请勿关闭页面。'
      : '上次同步未完成，资料已保留在本机，可重新提交。'
  }
  return `资料已于 ${props.savedAt} 暂存在本机，尚未同步到服务器。`
})
</script>

<template>
  <div class="draft-banner" :class="`is-${status}`" role="status">
    <span class="draft-banner__badge">{{ statusLabel }}</span>
    <p class="draft-banner__text">{{ description }}</p>
    <div class="draft-banner__actions">
      <el-button v-if="restorable" type="primary" size="small" @click="emit('restore')">
        恢复资料
      </el-button>
      <el-button
        v-else-if="status === 'failed' || status === 'pending'"
        type="primary"
        size="small"
        :loading="syncing"
        @click="emit('retry')"
      >
        {{ status === 'failed' ? '重试同步' : '继续同步' }}
      </el-button>
      <el-button v-if="!syncing" size="small" @click="emit('discard')">放弃</el-button>
    </div>
  </div>
</template>

<style scoped lang="scss">
.draft-banner {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  padding: 12px 16px;
  margin-top: var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
}

.draft-banner__badge {
  flex: none;
  padding: 2px 10px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  line-height: 1.6;
  color: var(--color-text-inverse);
  border-radius: 999px;
  background: var(--color-info);
}

.draft-banner.is-saved .draft-banner__badge {
  background: var(--color-success);
}

.draft-banner.is-pending .draft-banner__badge {
  background: var(--color-primary);
}

.draft-banner.is-failed {
  background: var(--color-danger-bg);
  border-color: var(--color-danger);
}

.draft-banner.is-failed .draft-banner__badge {
  background: var(--color-danger);
}

.draft-banner__text {
  flex: 1;
  min-width: 0;
  margin: 0;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  color: var(--color-text);
}

.draft-banner__actions {
  display: flex;
  flex: none;
  gap: var(--spacing-sm);
}

.draft-banner__actions :deep(.el-button + .el-button) {
  margin-left: 0;
}
</style>

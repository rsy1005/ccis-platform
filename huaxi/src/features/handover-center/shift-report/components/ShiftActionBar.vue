<script setup lang="ts">
import type { SheetStatus } from '@/features/handover-center/types/handover-unit'

defineProps<{
  status: SheetStatus
  locked: boolean
  roleLabel: string
  canFill: boolean
  canReview: boolean
  canReceive: boolean
  canLock: boolean
  loading: boolean
}>()

const emit = defineEmits<{
  save: []
  submit: []
  review: []
  receive: []
  reject: []
  lock: []
}>()
</script>

<template>
  <footer class="shift-footer">
    <div class="shift-footer__hint">
      <el-tag v-if="locked" type="success" effect="plain">已锁定，不可修改</el-tag>
      <span v-else>当前角色：{{ roleLabel }}，保存时记录角色签名</span>
    </div>
    <div class="shift-footer__actions">
      <el-button v-if="!locked" :loading="loading" @click="emit('save')">保存草稿</el-button>
      <el-button
        v-if="status === 'DRAFT' && canFill"
        type="primary"
        :loading="loading"
        @click="emit('submit')"
      >
        提交
      </el-button>
      <el-button
        v-if="status === 'SUBMITTED' && canReview"
        type="success"
        :loading="loading"
        @click="emit('review')"
      >
        审核通过
      </el-button>
      <el-button
        v-if="status === 'SUBMITTED' && canReview"
        type="danger"
        plain
        :loading="loading"
        @click="emit('reject')"
      >
        退回
      </el-button>
      <el-button
        v-if="canReceive && (status === 'SUBMITTED' || status === 'REVIEWED')"
        type="primary"
        plain
        :loading="loading"
        @click="emit('receive')"
      >
        签收
      </el-button>
      <el-button v-if="canLock" type="warning" :loading="loading" @click="emit('lock')">
        锁定
      </el-button>
    </div>
  </footer>
</template>

<style scoped lang="scss">
.shift-footer {
  position: sticky;
  bottom: 0;
  z-index: 5;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-lg);
  padding: var(--spacing-md) var(--spacing-lg);
  margin-top: var(--spacing-lg);
  background: var(--color-bg-container);
  border-top: 1px solid var(--color-border);
  box-shadow: var(--shadow-base);
}

.shift-footer__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.shift-footer__actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}
</style>

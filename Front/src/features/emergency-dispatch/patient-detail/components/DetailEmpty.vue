<script setup lang="ts">
import { Tickets } from '@element-plus/icons-vue'

defineProps<{
  description: string
}>()
</script>

<template>
  <div class="detail-empty">
    <span class="detail-empty__icon">
      <el-icon><Tickets /></el-icon>
    </span>
    <p class="detail-empty__title">暂无数据</p>
    <p class="detail-empty__desc">{{ description }}</p>
    <div v-if="$slots.default" class="detail-empty__actions">
      <slot />
    </div>
  </div>
</template>

<style scoped lang="scss">
.detail-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 72px 0;
  text-align: center;
}

.detail-empty__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 64px;
  height: 64px;
  font-size: 28px;
  color: var(--color-text-placeholder);
  background: var(--color-bg-hover);
  border-radius: 50%;
}

.detail-empty__title {
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text-secondary);
}

.detail-empty__desc {
  margin: var(--spacing-xs) 0 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-placeholder);
}

.detail-empty__actions {
  margin-top: var(--spacing-lg);
}
</style>

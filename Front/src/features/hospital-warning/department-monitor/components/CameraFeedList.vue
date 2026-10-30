<script setup lang="ts">
import type { CameraFeed } from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { VideoCamera } from '@element-plus/icons-vue'

defineProps<{
  cameras: CameraFeed[]
  activeId: number
}>()

const emit = defineEmits<{
  /** 切换到指定机位 */
  select: [cameraId: number]
}>()
</script>

<template>
  <aside class="feed-list">
    <header class="feed-list__head">
      <h2 class="feed-list__title">机位列表</h2>
      <span class="feed-list__count">{{ cameras.length }} 路</span>
    </header>

    <div class="feed-list__scroll">
      <button
        v-for="camera in cameras"
        :key="camera.id"
        type="button"
        class="feed"
        :class="{ 'feed--active': camera.id === activeId }"
        @click="emit('select', camera.id)"
      >
        <span class="feed__thumb">
          <el-icon :size="16"><VideoCamera /></el-icon>
          <span class="feed__dot" :class="camera.online ? 'is-online' : 'is-offline'" />
        </span>
        <span class="feed__body">
          <span class="feed__code">{{ camera.code }}</span>
          <span class="feed__name">{{ camera.name }}</span>
        </span>
      </button>
    </div>
  </aside>
</template>

<style scoped lang="scss">
.feed-list {
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.feed-list__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
  padding: 12px 14px;
  border-bottom: 1px solid var(--color-border-light);
}

.feed-list__title {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.feed-list__count {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.feed-list__scroll {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 6px;
  height: 0;
  padding: 8px;
  overflow-y: auto;
}

.feed {
  display: flex;
  flex: 1 0 auto;
  gap: 10px;
  align-items: center;
  padding: 6px 8px;
  text-align: left;
  background: transparent;
  border: 1px solid transparent;
  border-radius: var(--border-radius-base);
  cursor: pointer;
  transition:
    background-color 0.16s ease,
    border-color 0.16s ease;
}

.feed:hover {
  background: var(--color-bg-muted);
}

.feed--active {
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.feed__thumb {
  position: relative;
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 30px;
  color: var(--color-primary);
  background: linear-gradient(145deg, #0f172a, #1e3a5f);
  border-radius: var(--border-radius-sm);
}

.feed__dot {
  position: absolute;
  top: 4px;
  right: 4px;
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.feed__dot.is-online {
  background: var(--color-success);
}

.feed__dot.is-offline {
  background: var(--color-text-disabled);
}

.feed__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
}

.feed__code {
  color: var(--color-text-placeholder);
  font-size: 10px;
  letter-spacing: 0.3px;
}

.feed__name {
  overflow: hidden;
  color: var(--color-text);
  font-size: var(--font-size-xs);
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}

@media (width <= 900px) {
  .feed-list__scroll {
    flex: none;
    height: auto;
    flex-direction: row;
    overflow-x: auto;
    overflow-y: hidden;
  }

  .feed {
    flex: none;
    min-width: 190px;
  }
}
</style>

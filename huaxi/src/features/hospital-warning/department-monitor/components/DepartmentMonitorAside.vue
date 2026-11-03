<script setup lang="ts">
import type { MonitorPanel } from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { VideoCamera } from '@element-plus/icons-vue'

defineProps<{
  monitor: MonitorPanel
}>()

const emit = defineEmits<{
  /** 点击九宫格中的机位，打开单画面监控页 */
  tileClick: [cameraId: number]
  /** 打开当前机位的单画面监控页 */
  openMonitor: []
}>()
</script>

<template>
  <aside class="aside">
    <section class="panel">
      <header class="panel__head">
        <h2 class="panel__title">院内监控</h2>
        <span class="pill pill--primary">{{ monitor.area }}</span>
      </header>

      <div class="monitor__scene">
        <span class="monitor__scene-name">{{ monitor.scene }}</span>
        <span class="monitor__scene-tag">已识别</span>
      </div>

      <div class="monitor__screen">
        <div class="monitor__grid">
          <button
            v-for="tile in monitor.tiles"
            :key="tile.id"
            type="button"
            class="monitor__tile"
            :class="{ 'is-active': tile.active }"
            :title="`打开 ${tile.id} 号机位监控`"
            @click="emit('tileClick', tile.id)"
          >
            {{ tile.id }}
          </button>
        </div>
        <span class="monitor__code">CAM · {{ monitor.area }}</span>
      </div>

      <p class="monitor__note">{{ monitor.note }}</p>

      <div class="monitor__foot">
        <span class="monitor__access">接入状态 · {{ monitor.access }}</span>
        <el-button size="small" @click="emit('openMonitor')">
          <el-icon><VideoCamera /></el-icon>
          打开监控
        </el-button>
      </div>
    </section>
  </aside>
</template>

<style scoped lang="scss">
.aside {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.panel {
  padding: 14px 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.panel__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
}

.panel__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel__title::before {
  width: 3px;
  height: 13px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.pill {
  padding: 1px 7px;
  font-size: 10px;
  border-radius: 999px;
}

.pill--primary {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.monitor__scene {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
  margin-top: 10px;
}

.monitor__scene-name {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.monitor__scene-tag {
  padding: 1px 7px;
  color: var(--color-success);
  font-size: 10px;
  background: var(--color-success-bg);
  border-radius: 999px;
}

.monitor__screen {
  position: relative;
  padding: 12px;
  margin-top: 8px;
  overflow: hidden;
  background:
    radial-gradient(circle at 82% 18%, rgb(45 212 191 / 22%), transparent 42%),
    linear-gradient(145deg, #134e4a, #0f766e 55%, #115e59);
  border-radius: var(--border-radius-base);
}

.monitor__grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 5px;
  aspect-ratio: 16 / 10;
}

.monitor__tile {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  color: rgb(255 255 255 / 45%);
  font: inherit;
  font-size: 10px;
  background: rgb(255 255 255 / 7%);
  border: 1px solid rgb(255 255 255 / 12%);
  border-radius: 3px;
  cursor: pointer;
  transition:
    color 0.16s ease,
    background-color 0.16s ease,
    border-color 0.16s ease;
}

.monitor__tile:hover {
  color: #fff;
  background: rgb(255 255 255 / 16%);
  border-color: rgb(255 255 255 / 32%);
}

.monitor__tile:focus-visible {
  outline: 2px solid var(--color-primary-light);
  outline-offset: 1px;
}

.monitor__tile.is-active {
  color: #fff;
  background: rgb(45 212 191 / 30%);
  border-color: rgb(153 246 228 / 70%);
  box-shadow: 0 0 12px rgb(45 212 191 / 35%);
}

.monitor__code {
  position: absolute;
  bottom: 6px;
  left: 12px;
  color: rgb(255 255 255 / 62%);
  font-size: 9px;
  letter-spacing: 0.4px;
}

.monitor__note {
  margin: 8px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.monitor__foot {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
  margin-top: 10px;
}

.monitor__access {
  color: var(--color-text-placeholder);
  font-size: 11px;
}
</style>

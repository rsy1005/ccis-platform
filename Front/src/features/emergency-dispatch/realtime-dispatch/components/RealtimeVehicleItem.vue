<script setup lang="ts">
import type { RealtimeVehicle } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { Van } from '@element-plus/icons-vue'

defineProps<{
  vehicle: RealtimeVehicle
  statusLabel: string
  active: boolean
}>()

const emit = defineEmits<{
  select: []
  track: []
}>()
</script>

<template>
  <div
    class="vehicle-item"
    :class="{ 'is-active': active }"
    role="button"
    tabindex="0"
    @click="emit('select')"
    @keydown.enter="emit('select')"
  >
    <el-icon class="vehicle-item__icon"><Van /></el-icon>
    <span class="vehicle-item__body">
      <span class="vehicle-item__plate">{{ vehicle.plateNo }}</span>
      <span class="vehicle-item__meta">{{ vehicle.vehicleCode }} · {{ statusLabel }}</span>
    </span>
    <button type="button" class="vehicle-item__track" @click.stop="emit('track')">轨迹</button>
  </div>
</template>

<style scoped lang="scss">
.vehicle-item {
  display: flex;
  flex: none;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 9px 12px;
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.vehicle-item:hover {
  background: var(--color-primary-subtle);
  border-color: var(--color-primary-light);
}

.vehicle-item.is-active {
  background: var(--color-bg-active);
  border-color: var(--color-secondary);
}

.vehicle-item:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.vehicle-item__icon {
  flex: none;
  font-size: 20px;
  color: var(--color-text-placeholder);
}

.vehicle-item.is-active .vehicle-item__icon {
  color: var(--color-secondary);
}

.vehicle-item__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.vehicle-item__plate {
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.vehicle-item__meta {
  font-size: var(--font-size-xs);
  line-height: 1.4;
  color: var(--color-text-secondary);
}

.vehicle-item__track {
  flex: none;
  padding: 3px 9px;
  font-size: var(--font-size-xs);
  line-height: 1.5;
  color: var(--color-secondary);
  white-space: nowrap;
  cursor: pointer;
  background: var(--color-primary-soft);
  border: 0;
  border-radius: var(--border-radius-sm);
  transition: background-color 0.18s ease;
}

.vehicle-item__track:hover {
  background: var(--color-primary-light);
}
</style>

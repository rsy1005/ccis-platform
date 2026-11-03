<script setup lang="ts">
import MonitorPanel from '@/features/gis-map/components/MonitorPanel.vue'

interface CurrentMetric {
  label: string
  value: string | number
}

defineProps<{
  items: CurrentMetric[]
}>()
</script>

<template>
  <MonitorPanel title="当前情况">
    <div class="current-metrics">
      <div v-for="item in items" :key="item.label" class="current-metric">
        <span class="current-metric__label">{{ item.label }}</span>
        <strong class="current-metric__value">{{ item.value }}</strong>
      </div>
    </div>
  </MonitorPanel>
</template>

<style scoped lang="scss">
.current-metrics {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 10px;
}

.current-metric {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 12px;
  background: var(--gis-bg-mid);
  border: 1px solid var(--gis-line);
  border-radius: 6px;
}

.current-metric__label {
  font-size: 12px;
  color: var(--gis-muted);
}

.current-metric__value {
  font-size: 20px;
  font-weight: 600;
  color: var(--gis-teal);
  font-variant-numeric: tabular-nums;
}
</style>

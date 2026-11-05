<script setup lang="ts">
interface CenterMetric {
  label: string
  value: string | number
}

defineProps<{
  items: CenterMetric[]
}>()
</script>

<template>
  <div class="center-metrics">
    <div v-for="item in items" :key="item.label" class="center-metrics__cell">
      <i class="center-metrics__dot" />
      <div class="center-metrics__body">
        <span class="center-metrics__label">{{ item.label }}</span>
        <strong class="center-metrics__value">{{ item.value }}</strong>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
.center-metrics {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 10px;
}

.center-metrics__cell {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 6px;
}

.center-metrics__dot {
  width: 8px;
  height: 8px;
  flex: none;
  background: var(--gis-teal);
  border-radius: 2px;
  box-shadow: 0 0 8px var(--gis-teal);
}

.center-metrics__body {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.center-metrics__label {
  font-size: 0.85em;
  color: var(--gis-muted);
  white-space: nowrap;
}

.center-metrics__value {
  font-size: 1.38em;
  font-weight: 600;
  line-height: 1.2;
  color: var(--gis-text);
  font-variant-numeric: tabular-nums;
}
</style>

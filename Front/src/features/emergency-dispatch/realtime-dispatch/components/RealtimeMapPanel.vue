<script setup lang="ts">
defineProps<{
  vehicleCount: number
  updatedAt: string
}>()
</script>

<template>
  <section class="map-panel">
    <div class="map-panel__badge">当前 {{ vehicleCount }} 辆车 · GPS 实时更新 {{ updatedAt }}</div>

    <div class="map-panel__placeholder">
      <h2 class="map-panel__title">高德地图未加载</h2>
      <p class="map-panel__line">地图能力待接入，当前为演示占位。</p>
      <p class="map-panel__line">接入后在此展示车辆实时位置与行驶轨迹。</p>
    </div>
  </section>
</template>

<style scoped lang="scss">
.map-panel {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 0;
  min-height: 0;
  padding: 24px;
  background: var(--color-bg-page);
  border-radius: var(--border-radius-lg);
}

.map-panel__badge {
  position: absolute;
  top: 12px;
  left: 12px;
  padding: 7px 14px;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  color: var(--color-text-secondary);
  background: var(--color-bg-container);
  border-radius: var(--border-radius-base);
  box-shadow: var(--shadow-sm);
}

.map-panel__placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  max-width: 760px;
  text-align: center;
}

.map-panel__title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  line-height: 1.5;
  color: var(--color-text);
}

.map-panel__line {
  margin: 0;
  font-size: var(--font-size-sm);
  line-height: 1.8;
  color: var(--color-text-secondary);
}
</style>

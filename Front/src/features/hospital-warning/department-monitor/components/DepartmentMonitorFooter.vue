<script setup lang="ts">
import type {
  HygieneIndicator,
  MonitorTile,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'

defineProps<{
  tiles: MonitorTile[]
  hygiene: HygieneIndicator
}>()
</script>

<template>
  <div class="bottom-grid">
    <section>
      <h2 class="section__title">院内监控</h2>
      <div class="tiles">
        <span
          v-for="tile in tiles"
          :key="tile.id"
          class="tile"
          :class="{ 'tile--active': tile.active }"
        >
          {{ tile.id }}
        </span>
      </div>
    </section>
    <section>
      <h2 class="section__title">手卫生依从性</h2>
      <p class="hygiene__hint">{{ hygiene.description }}</p>
      <p class="hygiene__value">{{ hygiene.rate }}</p>
      <p class="hygiene__label">{{ hygiene.label }}</p>
    </section>
  </div>
</template>

<style scoped lang="scss">
.bottom-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 80px;
  margin-top: 24px;
}

.section__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0 0 12px;
  font-size: 14px;
  font-weight: 600;
}

.section__title::before {
  width: 3px;
  height: 14px;
  background: #0d9488;
  border-radius: 2px;
  content: '';
}

.tiles {
  display: grid;
  grid-template-columns: repeat(4, 44px);
  gap: 8px;
  max-width: 220px;
}

.tile {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 38px;
  color: #94a3b8;
  font-size: 13px;
  font-weight: 600;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
}

.tile--active {
  color: #fff;
  background: #0d9488;
  border-color: #0d9488;
}

.hygiene__hint {
  margin: 0 0 12px;
  color: #94a3b8;
  font-size: 12px;
}

.hygiene__value {
  margin: 0;
  color: #16a34a;
  font-size: 30px;
  font-weight: 600;
  line-height: 1.1;
}

.hygiene__label {
  margin: 6px 0 0;
  color: #94a3b8;
  font-size: 12px;
}

@media (width <= 1000px) {
  .bottom-grid {
    grid-template-columns: 1fr;
    gap: 24px;
  }
}
</style>

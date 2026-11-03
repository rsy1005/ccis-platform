<script setup lang="ts">
import MonitorPanel from '@/features/gis-map/components/MonitorPanel.vue'

interface FeedItem {
  key: string | number
  time?: string
  text: string
}

defineProps<{
  title: string
  items: FeedItem[]
  emptyText: string
}>()
</script>

<template>
  <MonitorPanel :title="title">
    <div v-if="items.length" class="event-feed">
      <div v-for="item in items" :key="item.key" class="event-feed__item">
        <time v-if="item.time" class="event-feed__time">{{ item.time }}</time>
        <span class="event-feed__text">{{ item.text }}</span>
      </div>
    </div>
    <p v-else class="event-feed__empty">{{ emptyText }}</p>
  </MonitorPanel>
</template>

<style scoped lang="scss">
.event-feed {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.event-feed__item {
  display: flex;
  gap: 8px;
  padding: 6px 8px;
  font-size: 12px;
  background: var(--gis-bg-mid);
  border-left: 2px solid var(--gis-line);
  border-radius: 4px;

  &:hover {
    border-left-color: var(--gis-cyan);
  }
}

.event-feed__time {
  flex: none;
  color: var(--gis-muted);
  font-variant-numeric: tabular-nums;
}

.event-feed__text {
  min-width: 0;
  color: var(--gis-text);
}

.event-feed__empty {
  margin: 0;
  padding: 16px 0;
  font-size: 12px;
  text-align: center;
  color: var(--gis-muted);
}
</style>

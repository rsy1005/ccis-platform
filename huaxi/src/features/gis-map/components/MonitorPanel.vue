<script setup lang="ts">
defineProps<{
  title: string
}>()
</script>

<template>
  <section class="m-panel">
    <header class="m-panel__head">
      <i class="m-panel__mark" />
      <h3 class="m-panel__title">{{ title }}</h3>
      <div class="m-panel__action">
        <slot name="action" />
      </div>
    </header>
    <div class="m-panel__body">
      <slot />
    </div>
  </section>
</template>

<style scoped lang="scss">
.m-panel {
  display: flex;
  flex: 1;
  flex-direction: column;
  overflow: hidden;
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 6px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
}

.m-panel__head {
  display: flex;
  flex: none;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-bottom: 1px solid var(--gis-line);
}

.m-panel__mark {
  width: 10px;
  height: 10px;
  flex: none;
  background: var(--gis-cyan);
  clip-path: polygon(0 0, 100% 0, 100% 100%);
}

.m-panel__title {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: var(--gis-text);
}

.m-panel__action {
  margin-left: auto;
}

.m-panel__body {
  flex: 1;
  min-height: 0;
  padding: 12px 14px;
  overflow-y: auto;
}
</style>

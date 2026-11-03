<script setup lang="ts">
interface Props {
  /** 卡片标题 */
  title: string
}

defineProps<Props>()
</script>

<template>
  <section class="panel">
    <header class="panel__head">
      <h2 class="panel__title">{{ title }}</h2>
      <div class="panel__extra">
        <slot name="extra" />
      </div>
    </header>
    <div class="panel__body">
      <slot />
    </div>
  </section>
</template>

<style scoped lang="scss">
.panel {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  box-shadow: var(--shadow-sm);
}

.panel__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
}

.panel__title {
  display: flex;
  gap: 6px;
  align-items: center;
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 700;
}

.panel__title::before {
  width: 3px;
  height: 13px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.panel__extra {
  display: flex;
  gap: 6px;
  align-items: center;
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.panel__body {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
</style>

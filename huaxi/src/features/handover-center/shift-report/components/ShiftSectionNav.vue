<script setup lang="ts">
export interface NavItem {
  key: string
  label: string
  severity: 'error' | 'warning' | null
}

defineProps<{
  items: NavItem[]
  activeKey: string
}>()

const emit = defineEmits<{
  select: [key: string]
}>()
</script>

<template>
  <nav class="shift-nav">
    <h2 class="shift-nav__title">区块导航</h2>
    <button
      v-for="item in items"
      :key="item.key"
      type="button"
      class="shift-nav__item"
      :class="{ 'shift-nav__item--active': item.key === activeKey }"
      @click="emit('select', item.key)"
    >
      <span class="shift-nav__label">{{ item.label }}</span>
      <span
        v-if="item.severity"
        class="shift-nav__dot"
        :class="`shift-nav__dot--${item.severity}`"
      />
    </button>
  </nav>
</template>

<style scoped lang="scss">
.shift-nav {
  padding: var(--spacing-md);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.shift-nav__title {
  padding-left: 8px;
  margin: 0 0 var(--spacing-sm);
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text-secondary);
}

.shift-nav__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding: 9px 10px;
  margin-bottom: 2px;
  font-size: var(--font-size-sm);
  color: var(--color-text);
  text-align: left;
  cursor: pointer;
  background: transparent;
  border: none;
  border-radius: var(--border-radius-sm);
}

.shift-nav__item:hover {
  background: var(--color-bg-hover);
}

.shift-nav__item--active {
  color: var(--color-primary);
  background: var(--color-bg-active);
}

.shift-nav__label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shift-nav__dot {
  flex: none;
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.shift-nav__dot--error {
  background: var(--color-danger);
}

.shift-nav__dot--warning {
  background: var(--color-warning);
}
</style>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { findNavGroup, findNavItemById, navGroups } from '@/app/navigation'

const route = useRoute()
const router = useRouter()

const activeGroupKey = computed(() => findNavGroup(route.path, route.query)?.key ?? '')

function handleSelect(groupKey: string) {
  const group = navGroups.find((item) => item.key === groupKey)
  const first = group?.items[0]
  if (!first || groupKey === activeGroupKey.value) {
    return
  }
  const target = findNavItemById(first.id)
  if (!target) {
    return
  }
  void router.push({ path: target.path, query: target.query })
}
</script>

<template>
  <nav class="primary-nav" aria-label="一级导航">
    <button
      v-for="group in navGroups"
      :key="group.key"
      type="button"
      class="nav-tile"
      :class="{ 'is-active': group.key === activeGroupKey }"
      :aria-current="group.key === activeGroupKey ? 'page' : undefined"
      @click="handleSelect(group.key)"
    >
      <el-icon class="nav-tile__icon">
        <component :is="group.icon" />
      </el-icon>
      <span class="nav-tile__label">{{ group.label }}</span>
    </button>
  </nav>
</template>

<style scoped lang="scss">
.primary-nav {
  position: relative;
  display: flex;
  flex: none;
  gap: 6px;
  align-items: center;
  height: var(--layout-nav-height);
  padding: 0 20px;
  overflow-x: auto;
  overflow-y: hidden;
  background: var(--layout-chrome-gradient);
  border-bottom: 1px solid var(--layout-chrome-border);
  scrollbar-width: none;
}

.primary-nav::-webkit-scrollbar {
  display: none;
}

.nav-tile {
  --nav-notch: 10px;

  position: relative;
  display: inline-flex;
  flex: none;
  gap: 8px;
  align-items: center;
  height: 36px;
  padding: 0 20px;
  color: var(--layout-chrome-text-muted);
  font-size: 14px;
  font-weight: 500;
  white-space: nowrap;
  cursor: pointer;
  background: linear-gradient(135deg, var(--color-chrome-tint), var(--color-chrome-tint-soft));
  border: 0;
  clip-path: polygon(
    var(--nav-notch) 0,
    100% 0,
    100% calc(100% - var(--nav-notch)),
    calc(100% - var(--nav-notch)) 100%,
    0 100%,
    0 var(--nav-notch)
  );
  transition:
    color 0.18s ease,
    background-color 0.18s ease,
    transform 0.18s ease;
}

.nav-tile:hover {
  color: var(--layout-chrome-text);
  background: linear-gradient(
    135deg,
    var(--color-chrome-tint-hover),
    var(--color-chrome-tint-hover-soft)
  );
}

.nav-tile:focus-visible {
  outline: 2px solid var(--layout-chrome-text);
  outline-offset: 2px;
}

.nav-tile:active {
  transform: translateY(1px);
}

.nav-tile.is-active {
  color: var(--color-chrome-active-text);
  background: linear-gradient(
    135deg,
    var(--color-chrome-active-from) 0%,
    var(--color-chrome-active-to) 100%
  );
  filter: drop-shadow(0 0 10px var(--color-chrome-glow));
}

.nav-tile.is-active::after {
  position: absolute;
  right: 9px;
  bottom: 9px;
  width: 5px;
  height: 5px;
  background: var(--color-primary);
  clip-path: polygon(100% 0, 100% 100%, 0 100%);
  content: '';
}

.nav-tile__icon {
  font-size: 16px;
}

.nav-tile__label {
  letter-spacing: 0.02em;
}

@media (width <= 900px) {
  .primary-nav {
    padding: 0 12px;
  }

  .nav-tile {
    padding: 0 14px;
    font-size: 13px;
  }
}
</style>

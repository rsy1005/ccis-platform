<script setup lang="ts">
import type { NavItem } from '@/app/navigation'
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { findNavGroup, findNavItem } from '@/app/navigation'

const route = useRoute()
const router = useRouter()

const activeGroup = computed(() => findNavGroup(route.path, route.query))
const activeItem = computed(() => findNavItem(route.path, route.query))
const tabs = computed<NavItem[]>(() => activeGroup.value?.items ?? [])
const groupTarget = computed(() => {
  const first = activeGroup.value?.items[0]
  return first ? { path: first.path, query: first.query } : undefined
})
const pageTitle = computed(() => {
  if (typeof route.meta.title === 'string' && route.meta.title) {
    return route.meta.title
  }
  return activeItem.value?.label ?? ''
})

function openTab(item: NavItem) {
  if (item.id === activeItem.value?.id) {
    return
  }
  void router.push({ path: item.path, query: item.query })
}
</script>

<template>
  <div class="page-chrome">
    <el-breadcrumb class="page-chrome__breadcrumb" separator="/">
      <el-breadcrumb-item :to="{ path: '/dispatch' }"> 首页 </el-breadcrumb-item>
      <el-breadcrumb-item v-if="activeGroup" :to="groupTarget">
        {{ activeGroup.label }}
      </el-breadcrumb-item>
      <el-breadcrumb-item>{{ pageTitle }}</el-breadcrumb-item>
    </el-breadcrumb>
    <div v-if="tabs.length" class="page-chrome__tabs" role="tablist" aria-label="二级导航">
      <button
        v-for="item in tabs"
        :key="item.id"
        type="button"
        role="tab"
        class="sub-tab"
        :class="{ 'is-active': item.id === activeItem?.id }"
        :aria-selected="item.id === activeItem?.id"
        @click="openTab(item)"
      >
        {{ item.label }}
      </button>
    </div>
  </div>
</template>

<style scoped lang="scss">
.page-chrome {
  display: flex;
  flex: none;
  flex-direction: column;
  padding: 10px 24px 0;
  background: var(--color-bg-container);
  border-bottom: 1px solid var(--color-border);
}

.page-chrome__breadcrumb {
  height: 26px;
  font-size: var(--font-size-sm);
}

.page-chrome__breadcrumb :deep(.el-breadcrumb__inner) {
  color: var(--color-text-secondary);
  font-weight: 400;
}

.page-chrome__breadcrumb :deep(.el-breadcrumb__item:last-child .el-breadcrumb__inner) {
  color: var(--color-text);
  font-weight: 500;
}

.page-chrome__tabs {
  display: flex;
  gap: 4px;
  overflow-x: auto;
  scrollbar-width: none;
}

.page-chrome__tabs::-webkit-scrollbar {
  display: none;
}

.sub-tab {
  --tab-notch: 8px;

  position: relative;
  flex: none;
  height: 38px;
  padding: 0 16px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-base);
  white-space: nowrap;
  cursor: pointer;
  background: transparent;
  border: 0;
  clip-path: polygon(
    var(--tab-notch) 0,
    100% 0,
    100% calc(100% - var(--tab-notch)),
    calc(100% - var(--tab-notch)) 100%,
    0 100%,
    0 var(--tab-notch)
  );
  transition:
    color 0.18s ease,
    background-color 0.18s ease;
}

.sub-tab:hover {
  color: var(--color-primary);
  background: var(--color-primary-subtle);
}

.sub-tab.is-active {
  color: var(--color-primary);
  font-weight: 600;
  background: var(--color-primary-soft);
}

.sub-tab.is-active::after {
  position: absolute;
  right: 12px;
  bottom: 0;
  left: 12px;
  height: 2px;
  background: linear-gradient(
    90deg,
    transparent,
    var(--color-primary) 18%,
    var(--color-primary) 82%,
    transparent
  );
  content: '';
}

@media (width <= 900px) {
  .page-chrome {
    padding: 8px 12px 0;
  }
}
</style>

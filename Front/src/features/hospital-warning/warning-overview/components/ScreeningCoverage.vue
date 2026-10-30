<script setup lang="ts">
import type { WarningCoverage, WarningCoverageSystem } from '../types/warning-overview'

interface Props {
  /** 每日筛查覆盖数据 */
  data: WarningCoverage
}

defineProps<Props>()

const emit = defineEmits<{
  /** 点击科室，跳转科室监控 */
  departmentClick: [key: string]
}>()

/** 系统图标底色 */
const SYSTEM_TONES: Record<WarningCoverageSystem['tone'], string> = {
  blue: 'var(--chart-3)',
  green: 'var(--chart-1)',
  violet: 'var(--chart-4)',
  pink: 'var(--chart-5)',
}
</script>

<template>
  <div class="coverage">
    <section class="coverage__block">
      <header class="coverage__head">
        <span class="coverage__label">覆盖科室</span>
        <strong class="coverage__count">{{ data.departments.length }} 个</strong>
      </header>
      <ul class="coverage__chips">
        <li v-for="item in data.departments" :key="item.key">
          <button
            type="button"
            class="coverage__chip is-link"
            :title="`查看 ${item.name} 科室监控`"
            @click="emit('departmentClick', item.key)"
          >
            {{ item.name }}
          </button>
        </li>
      </ul>
    </section>

    <section class="coverage__block">
      <header class="coverage__head">
        <span class="coverage__label">覆盖机构</span>
        <strong class="coverage__count">{{ data.organizations.length }} 家</strong>
      </header>
      <ul class="coverage__chips">
        <li v-for="item in data.organizations" :key="item.key">
          <span class="coverage__chip">
            {{ item.name }}
            <em class="coverage__level">{{ item.level }}</em>
          </span>
        </li>
      </ul>
    </section>

    <section class="coverage__systems">
      <div v-for="system in data.systems" :key="system.key" class="coverage__system">
        <span class="coverage__badge" :style="{ background: SYSTEM_TONES[system.tone] }">
          {{ system.name.slice(0, 1) }}
        </span>
        <span class="coverage__system-text">
          <span class="coverage__system-name">{{ system.name }}</span>
          <span class="coverage__system-desc">{{ system.desc }}</span>
        </span>
        <i class="coverage__system-dot" />
      </div>
    </section>
  </div>
</template>

<style scoped lang="scss">
.coverage {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.coverage__block {
  padding: 10px 12px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.coverage__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.coverage__label {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.coverage__count {
  color: var(--color-primary);
  font-size: var(--font-size-sm);
  font-weight: 700;
}

.coverage__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.coverage__chip {
  display: inline-flex;
  gap: 4px;
  align-items: center;
  padding: 3px 8px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 999px;
}

.coverage__chip.is-link {
  color: var(--color-text);
  cursor: pointer;
  transition:
    color 0.18s ease,
    border-color 0.18s ease,
    background-color 0.18s ease;
}

.coverage__chip.is-link:hover {
  color: var(--color-primary);
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.coverage__chip.is-link:focus-visible {
  outline: 2px solid var(--color-primary-light);
  outline-offset: 1px;
}

.coverage__level {
  color: var(--color-text-placeholder);
  font-size: 10px;
  font-style: normal;
}

.coverage__systems {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
}

.coverage__system {
  position: relative;
  display: flex;
  gap: 8px;
  align-items: center;
  padding: 8px 10px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
}

.coverage__badge {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  color: #fff;
  font-size: 14px;
  font-weight: 700;
  border-radius: var(--border-radius-base);
}

.coverage__system-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.coverage__system-name {
  color: var(--color-text);
  font-size: var(--font-size-xs);
  font-weight: 600;
}

.coverage__system-desc {
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 10px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.coverage__system-dot {
  position: absolute;
  top: 6px;
  right: 6px;
  width: 5px;
  height: 5px;
  background: var(--color-success);
  border-radius: 50%;
}

@media (width <= 420px) {
  .coverage__systems {
    grid-template-columns: 1fr;
  }
}
</style>

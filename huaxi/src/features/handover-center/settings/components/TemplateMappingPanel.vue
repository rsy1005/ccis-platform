<script setup lang="ts">
import { computed } from 'vue'
import { HANDOVER_TEMPLATES } from '@/features/handover-center/constants/handover-templates'
import { HANDOVER_UNITS } from '@/features/handover-center/types/handover-unit'

const templateCards = computed(() =>
  HANDOVER_UNITS.map((unit) => {
    const template = HANDOVER_TEMPLATES[unit]
    const sections = template.sections.map((section) => ({
      key: section.key,
      title: section.title,
      count: section.fields?.length ?? section.items?.length ?? 0,
    }))
    return {
      unit,
      label: template.label,
      tip: template.tip,
      sections,
      total: sections.reduce((sum, section) => sum + section.count, 0),
    }
  }),
)
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">模板映射（只读）</h2>
      <span class="panel-hint">模板由院方表格映射，页面只读</span>
    </div>
    <div class="template-grid">
      <div v-for="item in templateCards" :key="item.unit" class="template-card">
        <div class="template-card__head">
          <strong>{{ item.label }}</strong>
          <span class="template-card__count">
            {{ item.sections.length }} 区块 · {{ item.total }} 字段
          </span>
        </div>
        <p v-if="item.tip" class="template-card__tip">{{ item.tip }}</p>
        <ul class="template-sections">
          <li v-for="section in item.sections" :key="section.key">
            <span>{{ section.title }}</span>
            <span class="template-sections__count">{{ section.count }} 项</span>
          </li>
        </ul>
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel-head {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.panel-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel-hint {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.template-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 12px;
}

.template-card {
  padding: 12px 14px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.template-card__head {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
}

.template-card__head strong {
  font-size: var(--font-size-sm);
}

.template-card__count {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.template-card__tip {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: 11px;
}

.template-sections {
  padding: 0;
  margin: 8px 0 0;
  font-size: 11px;
  line-height: 1.9;
  list-style: none;
}

.template-sections li {
  display: flex;
  justify-content: space-between;
  color: var(--color-text-secondary);
}

.template-sections__count {
  color: var(--color-text-placeholder);
  font-variant-numeric: tabular-nums;
}
</style>

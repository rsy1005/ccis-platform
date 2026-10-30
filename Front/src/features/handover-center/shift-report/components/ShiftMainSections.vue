<script setup lang="ts">
import type { UnitTemplate } from '@/features/handover-center/constants/handover-templates'
import type { SectionValue } from '@/features/handover-center/types/handover-sheet'
import type { FillRole } from '@/features/handover-center/types/handover-unit'
import { computed } from 'vue'
import ShiftCountsSection from '@/features/handover-center/shift-report/components/ShiftCountsSection.vue'
import ShiftDetailSection from '@/features/handover-center/shift-report/components/ShiftDetailSection.vue'
import ShiftSummarySection from '@/features/handover-center/shift-report/components/ShiftSummarySection.vue'
import ShiftTextFieldSection from '@/features/handover-center/shift-report/components/ShiftTextFieldSection.vue'

type Severity = 'error' | 'warning' | null

const props = defineProps<{
  template: UnitTemplate
  sections: Record<string, SectionValue>
  editable: boolean
  role: FillRole
  locked: boolean
  highlightKey: string
  severityMap: Record<string, Severity>
}>()

const emit = defineEmits<{
  change: [sectionKey: string, fieldId: string, value: number | string | undefined]
  restore: [sectionKey: string, fieldId: string]
}>()

const summaryValues = computed(() => props.sections.summary?.values ?? {})

function valuesOf(key: string) {
  return props.sections[key]?.values ?? {}
}

function expectedOf(key: string) {
  const summary = summaryValues.value
  return Number(summary[key === 'admitDetail' ? 'admitted' : 'left']?.value ?? 0)
}

function severityOf(key: string) {
  return props.severityMap[key] ?? null
}
</script>

<template>
  <main class="shift-main">
    <div
      id="shift-section-summary"
      class="shift-anchor"
      :class="{
        'shift-anchor--active': highlightKey === 'summary',
        'shift-anchor--error': severityOf('summary') === 'error',
      }"
    >
      <ShiftSummarySection
        :fields="template.summaryFields"
        :values="summaryValues"
        :editable="editable"
        @change="(fieldId, value) => emit('change', 'summary', fieldId, value)"
        @restore="(fieldId) => emit('restore', 'summary', fieldId)"
      />
    </div>

    <template v-for="section in template.sections" :key="section.key">
      <div
        :id="`shift-section-${section.key}`"
        class="shift-anchor"
        :class="{
          'shift-anchor--active': highlightKey === section.key,
          'shift-anchor--error': severityOf(section.key) === 'error',
        }"
      >
        <ShiftDetailSection
          v-if="section.type === 'detail'"
          :title="section.title"
          :items="section.items ?? []"
          :values="valuesOf(section.key)"
          :expected="expectedOf(section.key)"
          :expected-label="section.key === 'admitDetail' ? '新入总数' : '离开总数'"
          :editable="editable"
          @change="(fieldId, value) => emit('change', section.key, fieldId, value)"
          @restore="(fieldId) => emit('restore', section.key, fieldId)"
        />
        <ShiftCountsSection
          v-else-if="section.type === 'counts'"
          :title="section.title"
          :fields="section.fields ?? []"
          :values="valuesOf(section.key)"
          :role="role"
          :locked="locked"
          @change="(fieldId, value) => emit('change', section.key, fieldId, value)"
          @restore="(fieldId) => emit('restore', section.key, fieldId)"
        />
        <ShiftTextFieldSection
          v-else-if="section.type === 'text'"
          :title="section.title"
          :fields="section.fields ?? []"
          :values="valuesOf(section.key)"
          :editable="editable"
          :locked="locked"
          @change="(fieldId, value) => emit('change', section.key, fieldId, value)"
        />
      </div>
    </template>
  </main>
</template>

<style scoped lang="scss">
.shift-main {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-width: 0;
}

.shift-anchor {
  scroll-margin-top: var(--spacing-lg);
  border-radius: var(--border-radius-lg);
  transition: box-shadow 0.2s ease;
}

.shift-anchor--active {
  box-shadow: 0 0 0 2px var(--color-warning);
}

.shift-anchor--error {
  box-shadow: 0 0 0 1px var(--color-danger);
}
</style>

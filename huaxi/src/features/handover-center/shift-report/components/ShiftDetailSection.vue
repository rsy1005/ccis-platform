<script setup lang="ts">
import type { TemplateField } from '@/features/handover-center/constants/handover-templates'
import type { FieldValue } from '@/features/handover-center/types/handover-sheet'
import { computed } from 'vue'
import ShiftFieldControl from '@/features/handover-center/shift-report/components/ShiftFieldControl.vue'

const props = defineProps<{
  title: string
  items: { id: string; label: string }[]
  values: Record<string, FieldValue>
  expected: number
  expectedLabel: string
  editable: boolean
}>()

const emit = defineEmits<{
  change: [fieldId: string, value: number | undefined]
  restore: [fieldId: string]
}>()

const fields = computed<TemplateField[]>(() =>
  props.items.map((item) => ({
    id: item.id,
    label: item.label,
    kind: 'number',
    role: 'both',
  })),
)

const subtotal = computed(() =>
  fields.value.reduce((sum, field) => sum + Number(props.values[field.id]?.value ?? 0), 0),
)

const diff = computed(() => subtotal.value - props.expected)

const EMPTY_VALUE: FieldValue = { value: 0, manual: false }
</script>

<template>
  <section class="shift-card">
    <header class="shift-card__head">
      <h2 class="shift-card__title">{{ title }}</h2>
      <span class="shift-card__hint">逐项填写，小计须与总数一致</span>
    </header>
    <div class="shift-card__rows">
      <ShiftFieldControl
        v-for="field in fields"
        :key="field.id"
        :field="field"
        :value="values[field.id] ?? EMPTY_VALUE"
        :editable="editable"
        layout="inline"
        @change="(value) => emit('change', field.id, value)"
        @restore="emit('restore', field.id)"
      />
    </div>
    <footer class="shift-card__footer">
      <span class="shift-card__subtotal"
        >小计 <b>{{ subtotal }}</b></span
      >
      <span v-if="diff === 0" class="shift-card__diff shift-card__diff--ok">
        与{{ expectedLabel }}（{{ expected }}）一致
      </span>
      <span v-else class="shift-card__diff shift-card__diff--bad">
        与{{ expectedLabel }}（{{ expected }}）差额 {{ diff > 0 ? '+' : '' }}{{ diff }}
      </span>
    </footer>
  </section>
</template>

<style scoped lang="scss">
.shift-card {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.shift-card__head {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-md);
  padding-left: 10px;
  margin-bottom: var(--spacing-md);
  border-left: 3px solid var(--color-secondary);
}

.shift-card__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.shift-card__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.shift-card__rows {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-md) var(--spacing-xl);
}

.shift-card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
  padding-top: var(--spacing-md);
  margin-top: var(--spacing-md);
  border-top: 1px dashed var(--color-border);
}

.shift-card__subtotal {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.shift-card__subtotal b {
  font-size: var(--font-size-lg);
  color: var(--color-text);
}

.shift-card__diff {
  font-size: var(--font-size-sm);
}

.shift-card__diff--ok {
  color: var(--color-success);
}

.shift-card__diff--bad {
  color: var(--color-danger);
}

@media (width <= 900px) {
  .shift-card__rows {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>

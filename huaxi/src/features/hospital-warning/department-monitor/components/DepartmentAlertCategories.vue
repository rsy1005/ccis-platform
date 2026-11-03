<script setup lang="ts">
import type {
  AlertCategory,
  CategoryAlertNote,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'

defineProps<{
  categories: AlertCategory[]
}>()

const emit = defineEmits<{
  /** 点击患者姓名，打开患者档案 */
  patientClick: [patientId: number]
}>()

function openPatient(note: CategoryAlertNote) {
  if (note.patientId) {
    emit('patientClick', note.patientId)
  }
}
</script>

<template>
  <section class="section">
    <div class="section__head">
      <h2 class="section__title">分类预警统计</h2>
      <span class="section__hint">总数 / 已干预 / 待复核</span>
    </div>

    <div class="category-grid">
      <article v-for="item in categories" :key="item.key" class="category">
        <header class="category__head">
          <h3 class="category__title">{{ item.name }}</h3>
          <span
            class="category__state"
            :class="item.pending > 0 ? 'category__state--warning' : 'category__state--success'"
          >
            {{ item.pending > 0 ? '有待复核' : '全部已复核' }}
          </span>
        </header>

        <div class="category__stats">
          <div class="category__stat">
            <strong class="category__number">{{ item.total }}</strong>
            <span>总数</span>
          </div>
          <div class="category__stat">
            <strong class="category__number category__number--success">{{ item.handled }}</strong>
            <span>已干预</span>
          </div>
          <div class="category__stat">
            <strong class="category__number" :class="`category__number--${item.pendingTone}`">
              {{ item.pending }}
            </strong>
            <span>待复核</span>
          </div>
        </div>

        <p v-if="item.note" class="category__note">
          <button
            v-if="item.note.patientId"
            type="button"
            class="category__patient"
            @click="openPatient(item.note)"
          >
            {{ item.note.patientName }}
          </button>
          <span v-else class="category__patient">{{ item.note.patientName }}</span>
          <span class="category__dot">·</span>
          {{ item.note.text }}
          <span class="category__dot">·</span>
          <span
            class="category__note-status"
            :class="{ 'is-success': item.note.status === '已复核' }"
          >
            {{ item.note.status }}
          </span>
        </p>
      </article>
    </div>
  </section>
</template>

<style scoped lang="scss">
.section__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: baseline;
  justify-content: space-between;
  margin: 0 0 12px;
}

.section__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-base);
  font-weight: 600;
}

.section__title::before {
  width: 3px;
  height: 14px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.section__hint {
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-md);
}

.category {
  padding: 14px 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.category__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
}

.category__title {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.category__state {
  padding: 1px 7px;
  font-size: 10px;
  border-radius: 999px;
}

.category__state--warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.category__state--success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.category__stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-sm);
  margin-top: 10px;
}

.category__stat {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 8px 10px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.category__stat span {
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.category__number {
  color: var(--color-text);
  font-size: 20px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1.2;
}

.category__number--success {
  color: var(--color-success);
}

.category__number--danger {
  color: var(--color-danger);
}

.category__number--warning {
  color: var(--color-warning);
}

.category__note {
  margin: 10px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  line-height: 1.5;
}

.category__patient {
  padding: 0;
  color: var(--color-text);
  font: inherit;
  font-weight: 600;
  background: transparent;
  border: none;
  cursor: pointer;
}

button.category__patient:hover {
  color: var(--color-primary);
  text-decoration: underline;
}

.category__dot {
  margin: 0 4px;
  color: var(--color-text-disabled);
}

.category__note-status {
  color: var(--color-warning);
}

.category__note-status.is-success {
  color: var(--color-success);
}

@media (width <= 1100px) {
  .category-grid {
    grid-template-columns: 1fr;
  }
}
</style>

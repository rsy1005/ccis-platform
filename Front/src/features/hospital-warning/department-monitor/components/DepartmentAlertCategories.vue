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
    <h2 class="section__title">分类预警统计</h2>
    <div class="category-grid">
      <article v-for="item in categories" :key="item.key" class="category">
        <h3 class="category__title">{{ item.name }}</h3>
        <p class="category__line">
          合计 <strong>{{ item.total }}</strong>
          <span class="category__divider">·</span>
          已处置 <strong class="category__handled">{{ item.handled }}</strong>
          <span class="category__divider">·</span>
          待处理
          <strong :class="`category__pending--${item.pendingTone}`">
            {{ item.pending }}
          </strong>
        </p>
        <div v-if="item.note" class="category__note">
          <button
            v-if="item.note.patientId"
            type="button"
            class="category__patient"
            @click="openPatient(item.note)"
          >
            {{ item.note.patientName }}
          </button>
          <span v-else>{{ item.note.patientName }}</span>
          · {{ item.note.text }} ·
          <span class="category__note-status">{{ item.note.status }}</span>
        </div>
      </article>
    </div>
  </section>
</template>

<style scoped lang="scss">
.section {
  margin-top: 24px;
}

.section__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0 0 12px;
  font-size: 14px;
  font-weight: 600;
}

.section__title::before {
  width: 3px;
  height: 14px;
  background: #0d9488;
  border-radius: 2px;
  content: '';
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.category {
  min-height: 84px;
  padding: 14px 18px;
  background: #f8fafc;
  border: 1px solid #eef1f5;
  border-radius: 6px;
}

.category__title {
  margin: 0 0 10px;
  color: #334155;
  font-size: 13px;
  font-weight: 600;
}

.category__line {
  margin: 0;
  color: #64748b;
  font-size: 12px;
}

.category__line strong {
  color: #1e293b;
  font-weight: 600;
}

.category__divider {
  margin: 0 6px;
  color: #cbd5e1;
}

.category__handled {
  color: #0d9488 !important;
}

.category__pending--danger {
  color: #ef4444 !important;
}

.category__pending--warning {
  color: #f97316 !important;
}

.category__note {
  margin-top: 10px;
  padding: 7px 10px;
  color: #64748b;
  font-size: 12px;
  background: #fffbeb;
  border: 1px solid #fef3c7;
  border-radius: 4px;
}

.category__note-status {
  color: #d97706;
}

.category__patient {
  padding: 0;
  color: #0d9488;
  font: inherit;
  font-weight: 600;
  background: transparent;
  border: none;
  cursor: pointer;
}

.category__patient:hover {
  text-decoration: underline;
}

@media (width <= 1000px) {
  .category-grid {
    grid-template-columns: 1fr;
  }
}
</style>

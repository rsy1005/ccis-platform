<script setup lang="ts">
import type {
  InterventionRecord,
  InterventionTag,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { INTERVENTION_TAG_LABELS } from '@/features/hospital-warning/department-monitor/constants/department-monitor-theme'

defineProps<{
  records: InterventionRecord[]
  total: number
}>()

const emit = defineEmits<{
  /** 点击患者或档案标签，打开患者档案 */
  patientClick: [patientId: number]
  /** 归档单条记录（携带版本号，服务端校验乐观锁） */
  archiveRecord: [id: number, version: number]
  /** 标记复评（携带版本号，服务端校验乐观锁） */
  reviewRecord: [id: number, version: number]
}>()

const TAG_TONES: Record<InterventionTag, string> = {
  archive: 'tag--primary',
  critical: 'tag--danger',
  bedside: 'tag--warning',
}
</script>

<template>
  <section class="section">
    <div class="section__head">
      <h2 class="section__title">待测评与干预记录</h2>
      <span class="section__hint">{{ total }} 条待处理</span>
    </div>

    <div class="panel">
      <article v-for="record in records" :key="record.id" class="record">
        <div class="record__body">
          <p class="record__line">
            <button
              type="button"
              class="record__patient"
              @click="emit('patientClick', record.patientId)"
            >
              {{ record.patientName }}
            </button>
            <span class="record__dot">·</span>
            <span class="record__note">{{ record.note }}</span>
          </p>
          <div class="record__tags">
            <template v-for="tag in record.tags" :key="tag">
              <button
                v-if="tag === 'archive'"
                type="button"
                class="tag tag--primary tag--link"
                @click="emit('patientClick', record.patientId)"
              >
                {{ INTERVENTION_TAG_LABELS[tag] }}
              </button>
              <span v-else class="tag" :class="TAG_TONES[tag]">{{
                INTERVENTION_TAG_LABELS[tag]
              }}</span>
            </template>
            <span v-if="record.status === 'reviewed'" class="tag tag--success">已复评</span>
          </div>
        </div>

        <div class="record__actions">
          <button
            type="button"
            class="ghost-btn"
            @click="emit('archiveRecord', record.id, record.version)"
          >
            归档
          </button>
          <button
            type="button"
            class="ghost-btn"
            :disabled="record.status === 'reviewed'"
            @click="emit('reviewRecord', record.id, record.version)"
          >
            {{ record.status === 'reviewed' ? '已复评' : '复评' }}
          </button>
        </div>
      </article>

      <p v-if="!records.length" class="empty">暂无待干预记录</p>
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

.panel {
  padding: 0 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.record {
  display: flex;
  gap: var(--spacing-lg);
  align-items: center;
  justify-content: space-between;
  padding: 13px 0;
  border-bottom: 1px solid var(--color-border-light);
}

.record:last-of-type {
  border-bottom: none;
}

.record__body {
  min-width: 0;
}

.record__line {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  align-items: baseline;
  margin: 0;
}

.record__patient {
  padding: 0;
  color: var(--color-primary);
  font: inherit;
  font-size: var(--font-size-sm);
  font-weight: 600;
  background: transparent;
  border: none;
  cursor: pointer;
}

.record__patient:hover {
  text-decoration: underline;
}

.record__dot {
  color: var(--color-text-disabled);
}

.record__note {
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
}

.record__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 7px;
}

.tag {
  padding: 1px 8px;
  color: var(--color-text-secondary);
  font-size: 10px;
  line-height: 1.6;
  background: var(--color-bg-muted);
  border: none;
  border-radius: 999px;
}

.tag--link {
  cursor: pointer;
}

.tag--primary {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.tag--danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.tag--warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.tag--success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.record__actions {
  display: flex;
  flex: none;
  gap: 8px;
}

.ghost-btn {
  height: 26px;
  padding: 0 14px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border-strong);
  border-radius: var(--border-radius-sm);
  cursor: pointer;
}

.ghost-btn:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.ghost-btn:disabled {
  color: var(--color-text-disabled);
  cursor: default;
  border-color: var(--color-border);
}

.empty {
  padding: 32px 0;
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  text-align: center;
}

@media (width <= 720px) {
  .record {
    flex-direction: column;
    gap: var(--spacing-sm);
    align-items: flex-start;
  }
}
</style>

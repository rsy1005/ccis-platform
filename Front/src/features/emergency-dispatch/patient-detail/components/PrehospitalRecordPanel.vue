<script setup lang="ts">
import type { PrehospitalRecord } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed, ref, watch } from 'vue'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  records: PrehospitalRecord[]
  loading: boolean
}>()

const selectedId = ref<number | null>(null)

watch(
  () => props.records,
  (records) => {
    selectedId.value = records[0]?.id ?? null
  },
  { immediate: true },
)

const selected = computed(
  () => props.records.find((record) => record.id === selectedId.value) ?? null,
)

function select(record: PrehospitalRecord) {
  selectedId.value = record.id
}

function dateTimeText(value: string) {
  return formatDate(value, 'MM-DD HH:mm')
}
</script>

<template>
  <div v-loading="loading" class="prehospital-panel">
    <template v-if="records.length > 0">
      <div class="prehospital-panel__layout">
        <aside class="record-list">
          <button
            v-for="record in records"
            :key="record.id"
            type="button"
            class="record-card"
            :class="{ 'is-active': record.id === selectedId }"
            @click="select(record)"
          >
            <span class="record-card__time">{{ dateTimeText(record.attendedAt) }}</span>
            <span class="record-card__complaint">{{ record.chiefComplaint }}</span>
            <span class="record-card__meta">
              {{ record.plateNo }} · 送至 {{ record.destination }}
            </span>
          </button>
        </aside>

        <article v-if="selected" class="record-detail">
          <header class="record-detail__head">
            <h3 class="record-detail__title">{{ selected.chiefComplaint }}</h3>
            <dl class="record-detail__meta">
              <div>
                <dt>关联事件</dt>
                <dd>{{ selected.eventNo }}</dd>
              </div>
              <div>
                <dt>出车车辆</dt>
                <dd>{{ selected.plateNo }}</dd>
              </div>
              <div>
                <dt>随车人员</dt>
                <dd>{{ selected.crewNames.join(' / ') }}</dd>
              </div>
            </dl>
          </header>

          <dl class="record-detail__fields">
            <div class="field">
              <dt>接诊时间</dt>
              <dd>{{ formatDate(selected.attendedAt, 'YYYY-MM-DD HH:mm') }}</dd>
            </div>
            <div class="field">
              <dt>事发地点</dt>
              <dd>{{ selected.scene }}</dd>
            </div>
            <div class="field field--full">
              <dt>主诉</dt>
              <dd>{{ selected.chiefComplaint }}</dd>
            </div>
            <div class="field field--full">
              <dt>现病史</dt>
              <dd>{{ selected.presentIllness }}</dd>
            </div>
            <div class="field field--full">
              <dt>既往史</dt>
              <dd>{{ selected.pastHistory }}</dd>
            </div>
            <div class="field field--full">
              <dt>体格检查</dt>
              <dd>{{ selected.physicalExam }}</dd>
            </div>
            <div class="field field--full">
              <dt>现场生命体征</dt>
              <dd class="record-detail__vitals">{{ selected.sceneVitals }}</dd>
            </div>
            <div class="field field--full">
              <dt>救治经过</dt>
              <dd>{{ selected.treatment }}</dd>
            </div>
          </dl>

          <footer class="record-detail__handover">
            <span>
              交接时间：<strong>{{ formatDate(selected.handoverAt, 'YYYY-MM-DD HH:mm') }}</strong>
            </span>
            <span>
              送往机构：<strong>{{ selected.destination }}</strong>
            </span>
            <span>
              交接医生：<strong>{{ selected.handoverDoctor }}</strong>
            </span>
          </footer>
        </article>
      </div>
    </template>
    <DetailEmpty v-else-if="!loading" description="暂无院前病历记录" />
  </div>
</template>

<style scoped lang="scss">
.prehospital-panel {
  min-height: 200px;
}

.prehospital-panel__layout {
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  gap: var(--spacing-lg);
  align-items: start;
}

.record-list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
}

.record-card {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  text-align: left;
  cursor: pointer;
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.record-card:hover {
  background: var(--color-bg-active);
}

.record-card.is-active {
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.record-card__time {
  font-weight: 600;
  color: var(--color-secondary);
}

.record-card__complaint {
  overflow: hidden;
  color: var(--color-text);
  white-space: nowrap;
  text-overflow: ellipsis;
}

.record-card__meta {
  overflow: hidden;
  color: var(--color-text-secondary);
  white-space: nowrap;
  text-overflow: ellipsis;
}

.record-detail {
  padding: var(--spacing-lg);
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-lg);
}

.record-detail__head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-md);
  border-bottom: 1px solid var(--color-border);
}

.record-detail__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.record-detail__meta {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-md) var(--spacing-lg);
  margin: 0;
}

.record-detail__meta dt {
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.record-detail__meta dd {
  margin: 2px 0 0;
  font-size: var(--font-size-sm);
  color: var(--color-text);
}

.record-detail__fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-md) var(--spacing-lg);
  margin: var(--spacing-lg) 0 0;
}

.field dt {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.field dd {
  margin: 4px 0 0;
  font-size: var(--font-size-base);
  line-height: 1.6;
  color: var(--color-text);
  word-break: break-word;
}

.field--full {
  grid-column: 1 / -1;
}

.record-detail__vitals {
  padding: 8px 12px;
  font-weight: 500;
  background: var(--color-bg-active);
  border-radius: var(--border-radius-base);
}

.record-detail__handover {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm) var(--spacing-xl);
  padding-top: var(--spacing-md);
  margin-top: var(--spacing-lg);
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
  border-top: 1px dashed var(--color-border);
}

.record-detail__handover strong {
  font-weight: 600;
  color: var(--color-text);
}

@media (width <= 900px) {
  .prehospital-panel__layout {
    grid-template-columns: minmax(0, 1fr);
  }

  .record-list {
    flex-direction: row;
    overflow-x: auto;
  }

  .record-card {
    flex: none;
    width: 240px;
  }

  .record-detail__fields {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>

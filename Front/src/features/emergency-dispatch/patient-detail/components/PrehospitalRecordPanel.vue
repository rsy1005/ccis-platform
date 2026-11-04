<script setup lang="ts">
import type {
  PrehospitalRecordDetail,
  PrehospitalRecordListItem,
  RecordFormProgress,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed, ref, watch } from 'vue'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { fetchPrehospitalRecordDetail } from '@/shared/api/prehospital-record-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  records: PrehospitalRecordListItem[]
  loading: boolean
  /** 请求失败时置位，用来区分「没有记录」和「加载失败」。 */
  failed?: boolean
}>()

const PROGRESS_LABEL: Record<RecordFormProgress, string> = {
  DRAFT: '草稿',
  IN_PROGRESS: '填写中',
  SUBMITTED: '已提交',
}

const RISK_LABEL: Record<string, string> = {
  HIGH: '高风险',
  MEDIUM: '中风险',
  LOW: '低风险',
}

const selectedId = ref<string | null>(null)
const detail = ref<PrehospitalRecordDetail | null>(null)
const detailLoading = ref(false)
/** 选中项快速切换时丢弃过期响应。 */
let requestSeq = 0

watch(
  () => props.records,
  (records) => {
    selectedId.value = records[0]?.id ?? null
  },
  { immediate: true },
)

watch(selectedId, (id) => {
  void loadDetail(id)
})

async function loadDetail(id: string | null) {
  if (id === null) {
    detail.value = null
    return
  }
  const seq = ++requestSeq
  detailLoading.value = true
  detail.value = null
  try {
    const record = await fetchPrehospitalRecordDetail(id)
    if (seq !== requestSeq) {
      return
    }
    detail.value = record
  } catch (error) {
    if (seq !== requestSeq) {
      return
    }
    detail.value = null
    showActionError(error)
  } finally {
    if (seq === requestSeq) {
      detailLoading.value = false
    }
  }
}

const selectedCard = computed(
  () => props.records.find((record) => record.id === selectedId.value) ?? null,
)

function select(record: PrehospitalRecordListItem) {
  selectedId.value = record.id
}

function dateTimeText(value: string | null) {
  return formatDate(value, 'MM-DD HH:mm') || '—'
}

function fullTimeText(value: string | null) {
  return formatDate(value, 'YYYY-MM-DD HH:mm') || '—'
}

function text(value: string | null) {
  return value || '—'
}

function groupText(items: string[]) {
  return items.length > 0 ? items.join(' / ') : '—'
}

function vitalText() {
  const vital = detail.value?.vitalSigns
  if (!vital) {
    return '—'
  }
  const parts: string[] = []
  if (vital.temp !== null) {
    parts.push(`T ${vital.temp}℃`)
  }
  if (vital.hr !== null) {
    parts.push(`HR ${vital.hr} 次/分`)
  }
  if (vital.rr !== null) {
    parts.push(`RR ${vital.rr} 次/分`)
  }
  if (vital.sbp !== null && vital.dbp !== null) {
    parts.push(`BP ${vital.sbp}/${vital.dbp} mmHg`)
  }
  if (vital.spo2 !== null) {
    parts.push(`SpO₂ ${vital.spo2}%`)
  }
  if (vital.oxygenTherapy !== null) {
    parts.push(`吸氧：${vital.oxygenTherapy ? '是' : '否'}`)
  }
  return parts.length > 0 ? parts.join(' · ') : '—'
}

function newsText() {
  const news = detail.value?.newsScore
  if (!news) {
    return '—'
  }
  const risk = news.riskLevel ? (RISK_LABEL[news.riskLevel] ?? news.riskLevel) : '—'
  return `${news.totalScore} 分 · ${risk}`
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
            <span class="record-card__time">{{ dateTimeText(record.occurredAt) }}</span>
            <span class="record-card__complaint">{{ text(record.chiefComplaint) }}</span>
            <span class="record-card__meta">
              {{ record.recordNo }} · {{ PROGRESS_LABEL[record.formProgress] }}
            </span>
          </button>
        </aside>

        <article v-if="selectedCard" v-loading="detailLoading" class="record-detail">
          <header class="record-detail__head">
            <h3 class="record-detail__title">{{ text(selectedCard.chiefComplaint) }}</h3>
            <dl class="record-detail__meta">
              <div>
                <dt>病历编号</dt>
                <dd>{{ text(selectedCard.recordNo) }}</dd>
              </div>
              <div>
                <dt>病历类型</dt>
                <dd>{{ text(selectedCard.recordType) }}</dd>
              </div>
              <div>
                <dt>关联事件</dt>
                <dd>{{ text(selectedCard.eventId) }}</dd>
              </div>
              <div>
                <dt>提交状态</dt>
                <dd>{{ text(selectedCard.submitStatus) }}</dd>
              </div>
            </dl>
          </header>

          <dl class="record-detail__fields">
            <div class="field">
              <dt>记录时间</dt>
              <dd>{{ fullTimeText(selectedCard.occurredAt) }}</dd>
            </div>
            <div class="field">
              <dt>表单进度</dt>
              <dd>{{ PROGRESS_LABEL[selectedCard.formProgress] }}</dd>
            </div>
            <div class="field field--full">
              <dt>主诉</dt>
              <dd>{{ text(detail?.chiefComplaint ?? selectedCard.chiefComplaint) }}</dd>
            </div>
            <div class="field field--full">
              <dt>症状</dt>
              <dd>{{ groupText(detail?.symptomGroup ?? []) }}</dd>
            </div>
            <div class="field field--full">
              <dt>既往史</dt>
              <dd>{{ groupText(detail?.historyGroup ?? []) }}</dd>
            </div>
            <div class="field field--full">
              <dt>体格检查</dt>
              <dd>{{ groupText(detail?.examGroup ?? []) }}</dd>
            </div>
            <div class="field field--full">
              <dt>处置措施</dt>
              <dd>{{ groupText(detail?.treatmentGroup ?? []) }}</dd>
            </div>
            <div class="field field--full">
              <dt>诊疗经过</dt>
              <dd>{{ text(detail?.course ?? null) }}</dd>
            </div>
            <div class="field field--full">
              <dt>现场生命体征</dt>
              <dd class="record-detail__vitals">{{ vitalText() }}</dd>
            </div>
          </dl>

          <footer class="record-detail__handover">
            <span>
              NEWS 评分：<strong>{{ newsText() }}</strong>
            </span>
            <span>
              评估时间：<strong>{{ fullTimeText(detail?.newsScore?.calculatedAt ?? null) }}</strong>
            </span>
          </footer>
        </article>
      </div>
    </template>
    <DetailEmpty
      v-else-if="!loading"
      :description="props.failed ? '加载失败，请稍后重试' : '暂无院前病历记录'"
    />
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
  min-height: 240px;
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

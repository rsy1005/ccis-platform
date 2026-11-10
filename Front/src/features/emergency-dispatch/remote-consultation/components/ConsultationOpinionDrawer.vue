<script setup lang="ts">
import type { ConsultationOpinion } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { computed, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { consultationStatusText } from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import {
  fetchConsultationOpinions,
  submitConsultationOpinion,
} from '@/shared/api/consultation-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

/** 过程意见抽屉只依赖会诊标识与状态，列表项、详情、工作区视图都可传入 */
interface OpinionConsultationRef {
  id: number | string
  status?: string
  patientName?: string
  consultationNo?: string
  consultNo?: string
}

const props = defineProps<{
  modelValue: boolean
  consultation: OpinionConsultationRef | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const rows = ref<ConsultationOpinion[]>([])
const loading = ref(false)
const submitting = ref(false)
const content = ref('')
const { pageNum, pageSize, total, setTotal, resetPage, onPageChange } = usePagination({
  pageSize: 5,
})

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const canSubmit = computed(() => {
  const status = props.consultation?.status
  return status === 'ONGOING' || status === 'IN_PROGRESS' || status === 'FINISHED'
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    content.value = ''
    resetPage()
    rows.value = []
    setTotal(0)
    void load()
  },
)

async function load() {
  const consultation = props.consultation
  if (!consultation) {
    rows.value = []
    setTotal(0)
    return
  }
  loading.value = true
  try {
    const result = await fetchConsultationOpinions(Number(consultation.id), {
      pageNum: pageNum.value,
      pageSize: pageSize.value,
    })
    rows.value = result.list
    setTotal(result.total)
  } finally {
    loading.value = false
  }
}

function handlePageChange(page: number) {
  onPageChange(page)
  void load()
}

async function handleSubmit() {
  if (!props.consultation || submitting.value) {
    return
  }
  if (!content.value.trim()) {
    return
  }
  submitting.value = true
  try {
    await submitConsultationOpinion(Number(props.consultation.id), content.value)
    content.value = ''
    resetPage()
    await load()
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}

function timeText(value: string) {
  return formatDate(value, 'YYYY-MM-DD HH:mm')
}
</script>

<template>
  <el-drawer v-model="visible" title="会诊过程意见" size="560px">
    <div class="opinion-drawer">
      <header class="opinion-drawer__head">
        <div>
          <h3 class="opinion-drawer__name">{{ consultation?.patientName || '—' }}</h3>
          <p class="opinion-drawer__meta">
            {{ consultation?.consultationNo ?? consultation?.consultNo ?? '—' }} ·
            {{ consultation?.status ? consultationStatusText(consultation.status) : '—' }}
          </p>
        </div>
        <span class="opinion-drawer__total">共 {{ total }} 条</span>
      </header>

      <div v-loading="loading" class="opinion-drawer__list">
        <article v-for="item in rows" :key="item.id" class="opinion-item">
          <header class="opinion-item__head">
            <span class="opinion-item__author">{{ item.recorderName }}</span>
            <span class="opinion-item__time">{{ timeText(item.recordedAt) }}</span>
          </header>
          <p class="opinion-item__content">{{ item.content }}</p>
        </article>
        <el-empty
          v-if="!loading && rows.length === 0"
          description="暂无会诊意见"
          :image-size="72"
        />
      </div>

      <div class="opinion-drawer__pager">
        <el-pagination
          layout="total, prev, pager, next"
          :current-page="pageNum"
          :page-size="pageSize"
          :total="total"
          @current-change="handlePageChange"
        />
      </div>

      <section class="opinion-drawer__form">
        <el-input
          v-model="content"
          type="textarea"
          :rows="3"
          maxlength="500"
          show-word-limit
          :disabled="!canSubmit"
          placeholder="填写会诊过程意见"
        />
        <div class="opinion-drawer__actions">
          <span v-if="!canSubmit" class="opinion-drawer__hint">
            仅会诊中或已完成的会诊可提交意见
          </span>
          <el-button
            type="primary"
            :loading="submitting"
            :disabled="!canSubmit || !content.trim()"
            @click="handleSubmit"
          >
            提交意见
          </el-button>
        </div>
      </section>
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-drawer>
</template>

<style scoped lang="scss">
.opinion-drawer {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 320px;
  gap: var(--spacing-md);
}

.opinion-drawer__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--spacing-md);
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
}

.opinion-drawer__name {
  margin: 0;
  font-size: 17px;
  font-weight: 600;
  line-height: 1.35;
  color: var(--color-text);
}

.opinion-drawer__meta {
  margin: 4px 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.opinion-drawer__total {
  flex-shrink: 0;
  padding: 2px 10px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 999px;
}

.opinion-drawer__list {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: var(--spacing-sm);
  min-height: 200px;
  padding-right: 4px;
  overflow-y: auto;
}

.opinion-drawer__list :deep(.el-empty) {
  margin: auto;
}

.opinion-item {
  position: relative;
  padding: var(--spacing-md) var(--spacing-lg);
  padding-left: calc(var(--spacing-lg) + 4px);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.opinion-item::before {
  content: '';
  position: absolute;
  top: var(--spacing-md);
  bottom: var(--spacing-md);
  left: 0;
  width: 3px;
  background: var(--color-primary);
  border-radius: 0 2px 2px 0;
  opacity: 0.55;
}

.opinion-item:hover {
  border-color: var(--color-primary);
  box-shadow: 0 2px 8px rgb(0 0 0 / 6%);
}

.opinion-item__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
}

.opinion-item__author {
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.opinion-item__time {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.opinion-item__content {
  margin: 8px 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.7;
  color: var(--color-text);
  white-space: pre-wrap;
  word-break: break-word;
}

.opinion-drawer__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: calc(var(--spacing-xs) * -1);
}

.opinion-drawer__form {
  position: sticky;
  bottom: 0;
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  padding-top: var(--spacing-md);
  background: var(--color-bg-container);
  border-top: 1px solid var(--color-border);
}

.opinion-drawer__actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
}

.opinion-drawer__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>

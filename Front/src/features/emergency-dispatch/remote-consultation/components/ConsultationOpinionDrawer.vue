<script setup lang="ts">
import type {
  ConsultationListItem,
  ConsultationOpinion,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { computed, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { consultationStatusText } from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import { mockConsultationOpinions, mockSubmitOpinion } from '@/mocks/remote-consultation-mock'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  consultation: ConsultationRequest | ConsultationListItem | null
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
    const result = await mockConsultationOpinions({
      consultationId: Number(consultation.id),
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
    await mockSubmitOpinion(Number(props.consultation.id), { content: content.value })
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
            {{ (consultation as any)?.consultationNo ?? (consultation as any)?.consultNo ?? '—' }} ·
            {{ consultation ? consultationStatusText(consultation.status) : '—' }}
          </p>
        </div>
        <span class="opinion-drawer__total">共 {{ total }} 条</span>
      </header>

      <div v-loading="loading" class="opinion-drawer__list">
        <article v-for="item in rows" :key="item.id" class="opinion-item">
          <header class="opinion-item__head">
            <span class="opinion-item__author">{{ item.authorName }}</span>
            <span class="opinion-item__time">{{ timeText(item.createdAt) }}</span>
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
  gap: var(--spacing-lg);
  min-height: 200px;
}

.opinion-drawer__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-lg);
  border-bottom: 1px solid var(--color-border);
}

.opinion-drawer__name {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.opinion-drawer__meta {
  margin: 6px 0 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.opinion-drawer__total {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.opinion-drawer__list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  min-height: 160px;
}

.opinion-item {
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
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
  font-size: var(--font-size-base);
  line-height: 1.6;
  color: var(--color-text);
  white-space: pre-wrap;
}

.opinion-drawer__pager {
  display: flex;
  justify-content: flex-end;
}

.opinion-drawer__form {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  padding-top: var(--spacing-md);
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

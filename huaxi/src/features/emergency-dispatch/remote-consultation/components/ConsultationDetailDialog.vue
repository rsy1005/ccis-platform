<script setup lang="ts">
import type { ConsultationRequest } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { computed, ref, watch } from 'vue'
import {
  consultationStatusTag,
  consultationStatusText,
} from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import { mockConsultationDetail } from '@/mocks/remote-consultation-mock'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  /** 会诊 ID，详情必须独立请求 GET /consultations/{id} */
  consultationId: number | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const loading = ref(false)
const detail = ref<ConsultationRequest | null>(null)

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const participantsText = computed(() => {
  const participants = detail.value?.participants ?? []
  if (participants.length === 0) {
    return '—'
  }
  return participants.map((item) => `${item.departmentName} · ${item.name}`).join('、')
})

watch(
  () => props.modelValue,
  (opened) => {
    if (opened) {
      void load()
    }
  },
)

function timeText(value: string | null | undefined) {
  return value ? formatDate(value, 'YYYY-MM-DD HH:mm') : '—'
}

async function load() {
  if (!props.consultationId) {
    detail.value = null
    return
  }
  loading.value = true
  detail.value = null
  try {
    detail.value = await mockConsultationDetail(props.consultationId)
  } catch (error) {
    showActionError(error)
    visible.value = false
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="会诊详情" width="760px">
    <div v-loading="loading" class="consultation-detail">
      <template v-if="detail">
        <header class="consultation-detail__head">
          <div>
            <h3 class="consultation-detail__name">
              {{ detail.patientName }}
              <span class="consultation-detail__meta">
                {{ detail.gender === 'female' ? '女' : '男' }} · {{ detail.age }} 岁
              </span>
            </h3>
            <p class="consultation-detail__no">{{ detail.consultationNo }}</p>
          </div>
          <el-tag :type="consultationStatusTag(detail.status)" size="small">
            {{ consultationStatusText(detail.status) }}
          </el-tag>
        </header>

        <el-descriptions :column="2" border size="small">
          <el-descriptions-item label="患者编号">
            {{ detail.patientNo || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="申请人">
            {{ detail.applicantName || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="发起机构">
            {{ detail.organizationName || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="发起科室">
            {{ detail.departmentName || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="目标医院">
            {{ detail.targetHospitalName || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="目标科室">
            {{ detail.targetDepartmentName || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="指定医生">
            {{ detail.doctorName || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="预约时间">
            {{ detail.appointmentTime ? timeText(detail.appointmentTime) : '立即会诊' }}
          </el-descriptions-item>
          <el-descriptions-item label="发起时间">
            {{ timeText(detail.createdAt) }}
          </el-descriptions-item>
          <el-descriptions-item label="开始时间">
            {{ timeText(detail.startedAt) }}
          </el-descriptions-item>
          <el-descriptions-item label="结束时间">
            {{ timeText(detail.finishedAt) }}
          </el-descriptions-item>
          <el-descriptions-item label="取消时间">
            {{ timeText(detail.canceledAt) }}
          </el-descriptions-item>
          <el-descriptions-item label="参与人" :span="2">
            {{ participantsText }}
          </el-descriptions-item>
          <el-descriptions-item label="主诉" :span="2">
            {{ detail.chiefComplaint || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="备注" :span="2">
            {{ detail.note || '—' }}
          </el-descriptions-item>
        </el-descriptions>
      </template>
      <el-empty v-else-if="!loading" description="未获取到会诊详情" :image-size="72" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.consultation-detail {
  min-height: 200px;
}

.consultation-detail__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-lg);
}

.consultation-detail__name {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.consultation-detail__meta {
  margin-left: 6px;
  font-size: var(--font-size-base);
  font-weight: 500;
  color: var(--color-text-secondary);
}

.consultation-detail__no {
  margin: 6px 0 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}
</style>

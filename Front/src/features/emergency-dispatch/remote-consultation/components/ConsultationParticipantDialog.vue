<!-- 追加参与人弹窗 · 从可呼医生名录选择或手动输入 · 仅会诊详情页/列表详情弹框触发 -->
<script setup lang="ts">
import type {
  ConsultationDoctor,
  ConsultationListItem,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'
import {
  addConsultationParticipant,
  fetchConsultationDoctors,
} from '@/shared/api/consultation-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  consultation: ConsultationRequest | ConsultationListItem | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const doctorOptions = ref<ConsultationDoctor[]>([])
const doctorsLoading = ref(false)
const selectedNames = ref<string[]>([])
const submitting = ref(false)

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const existingNames = computed(() => {
  const c = props.consultation
  if (!c) {
    return []
  }
  if ('participants' in c) {
    return c.participants.map((item) => item.name)
  }
  return []
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    selectedNames.value = []
    void loadDoctors()
  },
)

async function loadDoctors() {
  if (doctorsLoading.value || doctorOptions.value.length > 0) {
    return
  }
  doctorsLoading.value = true
  try {
    const page = await fetchConsultationDoctors({ pageNum: 1, pageSize: 50 })
    doctorOptions.value = page.list
  } finally {
    doctorsLoading.value = false
  }
}

async function handleSubmit() {
  if (!props.consultation || submitting.value) {
    return
  }
  if (selectedNames.value.length === 0) {
    ElMessage.warning('请选择要追加的参与人')
    return
  }
  submitting.value = true
  try {
    for (const name of selectedNames.value) {
      await addConsultationParticipant(Number(props.consultation.id), { name })
    }
    ElMessage.success('参与人已追加')
    visible.value = false
    emit('saved')
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="追加参与人" width="520px" :close-on-click-modal="false">
    <el-form label-width="90px">
      <el-form-item label="会诊编号">
        <span class="participant-text">{{ (consultation as any)?.consultationNo ?? (consultation as any)?.consultNo ?? '—' }}</span>
      </el-form-item>
      <el-form-item label="现有参与人">
        <span class="participant-text">{{ existingNames.join('、') || '暂无' }}</span>
      </el-form-item>
      <el-form-item label="追加参与人">
        <el-select
          v-model="selectedNames"
          class="participant-select"
          multiple
          filterable
          allow-create
          default-first-option
          placeholder="选择或输入医生姓名"
          :loading="doctorsLoading"
        >
          <el-option
            v-for="doctor in doctorOptions"
            :key="doctor.userId"
            :label="doctor.name"
            :value="doctor.name"
          />
        </el-select>
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">确认追加</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.participant-text {
  font-size: var(--font-size-base);
  color: var(--color-text);
}

.participant-select {
  width: 100%;
}
</style>

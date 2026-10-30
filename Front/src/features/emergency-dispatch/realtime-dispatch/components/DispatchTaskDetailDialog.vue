<script setup lang="ts">
import type {
  DispatchTask,
  PushCase120,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, ref, watch } from 'vue'
import { mockFetch120Case } from '@/mocks/realtime-dispatch-mock'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'

const props = defineProps<{
  modelValue: boolean
  task: DispatchTask | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const caseData = ref<PushCase120 | null>(null)
const caseLoading = ref(false)

const crewText = computed(() => props.task?.crewNames.join(' / ') || '—')
const sourceText = computed(() => (props.task?.source === 'external' ? '120 自动推送' : '手动补录'))
const complaint = computed(() => props.task?.chiefComplaint ?? '')
const address = computed(() => props.task?.address ?? '')
const occurredAt = computed(() =>
  props.task ? formatDate(props.task.occurredAt, 'YYYY-MM-DD HH:mm:ss') : '',
)
const caseComplaint = computed(() => caseData.value?.chiefComplaint ?? '')

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    caseData.value = null
    if (props.task) {
      void loadCase()
    }
  },
)

async function loadCase() {
  if (!props.task) {
    return
  }
  caseLoading.value = true
  try {
    caseData.value = await mockFetch120Case(props.task.taskNo)
  } finally {
    caseLoading.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="调度任务详情" width="680px" :close-on-click-modal="false">
    <template v-if="task">
      <el-descriptions :column="2" border>
        <el-descriptions-item label="任务号">{{ task.taskNo }}</el-descriptions-item>
        <el-descriptions-item label="来源">{{ sourceText }}</el-descriptions-item>
        <el-descriptions-item label="车牌">{{ task.plateNo }}</el-descriptions-item>
        <el-descriptions-item label="所属医院">{{ task.hospitalName }}</el-descriptions-item>
        <el-descriptions-item label="随车人员" :span="2">{{ crewText }}</el-descriptions-item>
        <el-descriptions-item label="主诉" :span="2">{{ complaint }}</el-descriptions-item>
        <el-descriptions-item label="现场地址" :span="2">{{ address }}</el-descriptions-item>
        <el-descriptions-item label="发生时间">{{ occurredAt }}</el-descriptions-item>
        <el-descriptions-item label="任务状态">{{ task.status }}</el-descriptions-item>
      </el-descriptions>

      <div v-loading="caseLoading" class="case-block">
        <h3 class="case-block__title">120 推送病例</h3>
        <template v-if="caseData">
          <el-descriptions :column="2" border>
            <el-descriptions-item label="患者">
              {{ caseData.patientName }}（{{ formatGender(caseData.gender) }}，{{
                caseData.patientAge
              }}
              岁）
            </el-descriptions-item>
            <el-descriptions-item label="联系电话">{{ caseData.contact }}</el-descriptions-item>
            <el-descriptions-item label="主诉" :span="2">{{ caseComplaint }}</el-descriptions-item>
            <el-descriptions-item
              v-for="sign in caseData.vitalSigns"
              :key="sign.name"
              :label="sign.name"
            >
              {{ sign.value }}
            </el-descriptions-item>
          </el-descriptions>
        </template>
        <p v-else-if="!caseLoading" class="case-block__empty">无 120 推送病例</p>
      </div>
    </template>
    <el-empty v-else description="暂无任务" />
    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.case-block {
  margin-top: var(--spacing-lg);

  &__title {
    margin: 0 0 var(--spacing-md);
    font-size: var(--font-size-base);
    font-weight: 600;
    color: var(--color-text);
  }

  &__empty {
    margin: 0;
    font-size: var(--font-size-sm);
    color: var(--color-text-secondary);
  }
}
</style>

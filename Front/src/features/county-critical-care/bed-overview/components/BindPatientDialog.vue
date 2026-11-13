<!-- 床位绑定/换人弹窗：从在院未绑定床位的患者中选择，按 mode 区分首次绑定与床位换人 -->
<script setup lang="ts">
import type { BedCandidate, BedListItem } from '@/shared/api/bed-overview-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect } from '@/constants/validation'
import {
  bindBedPatient,
  fetchUnboundBedPatients,
  replaceBedPatient,
} from '@/shared/api/bed-overview-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  bed: BedListItem | null
  /** bind = 空闲床位绑定患者；replace = 占用床位换人 */
  mode: 'bind' | 'replace'
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  confirmed: []
}>()

const SEVERITY_META: Record<string, { label: string; type: 'danger' | 'warning' | 'info' }> = {
  CRITICAL: { label: '危重', type: 'danger' },
  URGENT: { label: '紧急', type: 'warning' },
  GENERAL: { label: '一般', type: 'info' },
}

const formRef = ref()
const patientId = ref('')
const candidates = ref<BedCandidate[]>([])
const candidatesLoading = ref(false)
const submitting = ref(false)

const rules = { patientId: [requiredSelect('请选择患者')] }

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const title = computed(() => (props.mode === 'replace' ? '床位换人' : '绑定患者'))

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    patientId.value = ''
    void loadCandidates()
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function loadCandidates() {
  candidatesLoading.value = true
  try {
    candidates.value = await fetchUnboundBedPatients()
  } catch (error) {
    candidates.value = []
    showActionError(error)
  } finally {
    candidatesLoading.value = false
  }
}

async function handleSubmit() {
  if (!formRef.value || !props.bed) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const candidate = candidates.value.find((item) => item.id === patientId.value)
  if (!candidate) {
    return
  }
  submitting.value = true
  try {
    const payload = { patientName: candidate.name, severity: candidate.severity }
    if (props.mode === 'replace') {
      await replaceBedPatient(props.bed.id, payload)
      ElMessage.success(`已换为患者「${candidate.name}」`)
    } else {
      await bindBedPatient(props.bed.id, payload)
      ElMessage.success(`患者「${candidate.name}」已绑定至 ${props.bed.bedNo}`)
    }
    emit('confirmed')
    visible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog
    v-model="visible"
    :title="title"
    width="460px"
    :close-on-click-modal="false"
  >
    <el-descriptions v-if="bed" :column="2" size="small" class="bpd-bed" border>
      <el-descriptions-item label="床位">{{ bed.bedNo }}</el-descriptions-item>
      <el-descriptions-item label="科室">{{ bed.deptName }}</el-descriptions-item>
      <el-descriptions-item v-if="mode === 'replace'" label="当前患者" :span="2">
        {{ bed.patient?.name ?? '—' }}
      </el-descriptions-item>
    </el-descriptions>

    <el-form ref="formRef" :model="{ patientId }" :rules="rules" label-width="72px">
      <el-form-item label="患者" prop="patientId">
        <el-select
          v-model="patientId"
          v-loading="candidatesLoading"
          class="bpd-select"
          filterable
          placeholder="选择在院未绑定床位的患者"
        >
          <el-option
            v-for="item in candidates"
            :key="item.id"
            :label="`${item.name}（${item.gender === 'FEMALE' ? '女' : '男'} / ${item.age} 岁）`"
            :value="item.id"
          >
            <span>{{ item.name }}</span>
            <el-tag
              :type="SEVERITY_META[item.severity]?.type ?? 'info'"
              size="small"
              class="bpd-tag"
            >
              {{ SEVERITY_META[item.severity]?.label ?? item.severity }}
            </el-tag>
          </el-option>
        </el-select>
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">
        {{ mode === 'replace' ? '确认换人' : '确认绑定' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.bpd-bed {
  margin-bottom: var(--spacing-md);
}

.bpd-select {
  width: 100%;
}

.bpd-tag {
  margin-left: var(--spacing-sm);
}
</style>

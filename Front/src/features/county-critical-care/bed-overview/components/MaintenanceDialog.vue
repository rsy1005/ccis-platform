<!-- 床位维修弹窗：start = 空闲床位报修（填原因）；finish = 维修完成恢复空闲 -->
<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { BedListItem } from '@/shared/api/bed-overview-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import { finishBedMaintenance, startBedMaintenance } from '@/shared/api/bed-overview-api'
import { showActionError } from '@/utils/request'

interface MaintenanceForm {
  reason: string
}

const props = defineProps<{
  modelValue: boolean
  bed: BedListItem | null
  /** start = 报修；finish = 维修完成 */
  mode: 'start' | 'finish'
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  confirmed: []
}>()

const formRef = ref<FormInstance>()
const form = ref<MaintenanceForm>({ reason: '' })
const submitting = ref(false)

const rules: FormRules<MaintenanceForm> = {
  reason: [requiredText('请输入报修原因')],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.value = { reason: '' }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!props.bed) {
    return
  }
  if (props.mode === 'start') {
    if (!formRef.value) {
      return
    }
    const valid = await formRef.value.validate().catch(() => false)
    if (!valid) {
      return
    }
  }
  submitting.value = true
  try {
    if (props.mode === 'start') {
      await startBedMaintenance(props.bed.id, form.value.reason)
      ElMessage.success(`${props.bed.bedNo} 已报修`)
    } else {
      await finishBedMaintenance(props.bed.id)
      ElMessage.success(`${props.bed.bedNo} 维修完成，恢复空闲`)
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
    :title="mode === 'start' ? '床位报修' : '维修完成'"
    width="440px"
    :close-on-click-modal="false"
  >
    <el-descriptions v-if="bed" :column="2" size="small" class="mtd-bed" border>
      <el-descriptions-item label="床位">{{ bed.bedNo }}</el-descriptions-item>
      <el-descriptions-item label="科室">{{ bed.deptName }}</el-descriptions-item>
    </el-descriptions>

    <el-form
      v-if="mode === 'start'"
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="72px"
    >
      <el-form-item label="报修原因" prop="reason">
        <el-input
          v-model="form.reason"
          type="textarea"
          :rows="3"
          maxlength="100"
          show-word-limit
          placeholder="如：护栏松动、床垫破损等"
        />
      </el-form-item>
    </el-form>
    <p v-else class="mtd-tip">确认维修已完成？完成后床位将恢复为空闲，可正常收治患者。</p>

    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">
        {{ mode === 'start' ? '确认报修' : '确认完成' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.mtd-bed {
  margin-bottom: var(--spacing-md);
}

.mtd-tip {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--el-text-color-regular);
}
</style>

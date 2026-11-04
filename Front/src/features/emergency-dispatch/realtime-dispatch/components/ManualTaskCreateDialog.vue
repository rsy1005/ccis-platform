<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { ManualDispatchTaskForm } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect } from '@/constants/validation'

const props = defineProps<{
  modelValue: boolean
  submitting: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [form: ManualDispatchTaskForm]
}>()

const EMPTY_FORM: ManualDispatchTaskForm = {
  eventId: undefined,
  vehicleId: undefined,
}

const formRef = ref<FormInstance>()
const form = ref<ManualDispatchTaskForm>({ ...EMPTY_FORM })
const rules: FormRules<ManualDispatchTaskForm> = {
  eventId: [requiredSelect('请选择急救事件')],
  vehicleId: [requiredSelect('请选择派车车辆')],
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
    form.value = { ...EMPTY_FORM }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || props.submitting) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid || form.value.eventId === undefined || form.value.vehicleId === undefined) {
    return
  }
  emit('submit', {
    eventId: form.value.eventId,
    vehicleId: form.value.vehicleId,
  })
}
</script>

<template>
  <el-dialog v-model="visible" title="手动创建调度任务" width="640px" :close-on-click-modal="false">
    <el-alert
      class="manual-task__alert"
      type="warning"
      :closable="false"
      show-icon
      title="为已有急救事件手工建单并指派车辆。事件与车辆选项稍后接入。"
    />

    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
      <el-form-item label="关联事件" prop="eventId">
        <el-select v-model="form.eventId" class="manual-task__field" placeholder="请选择急救事件" />
      </el-form-item>
      <el-form-item label="派车车辆" prop="vehicleId">
        <el-select v-model="form.vehicleId" class="manual-task__field" placeholder="请选择车辆" />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit"> 创建任务 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.manual-task__alert {
  margin-bottom: var(--spacing-lg);
}

.manual-task__field {
  width: 100%;
}
</style>

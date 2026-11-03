<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type {
  ManualDispatchTaskForm,
  RealtimeVehicle,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'

interface ManualTaskForm {
  taskNo: string
  vehicleId: number | undefined
  chiefComplaint: string
  address: string
  occurredAt: string
}

const props = defineProps<{
  modelValue: boolean
  vehicles: RealtimeVehicle[]
  submitting: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [form: ManualDispatchTaskForm]
}>()

const EMPTY_FORM: ManualTaskForm = {
  taskNo: '',
  vehicleId: undefined,
  chiefComplaint: '',
  address: '',
  occurredAt: '',
}

const formRef = ref<FormInstance>()
const form = ref<ManualTaskForm>({ ...EMPTY_FORM })
const rules: FormRules<ManualTaskForm> = {
  taskNo: [requiredText('请输入 120 任务号')],
  vehicleId: [requiredSelect('请选择派车车辆')],
  chiefComplaint: [requiredText('请输入主诉')],
  address: [requiredText('请输入接车地址')],
  occurredAt: [requiredSelect('请选择事发时间')],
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
  if (!valid || form.value.vehicleId === undefined) {
    return
  }
  emit('submit', {
    taskNo: form.value.taskNo,
    vehicleId: form.value.vehicleId,
    chiefComplaint: form.value.chiefComplaint,
    address: form.value.address,
    occurredAt: form.value.occurredAt,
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
      title="仅在 120 通道异常、未接收到发车信息时使用手动建单"
    />

    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
      <el-form-item label="120 任务号" prop="taskNo">
        <el-input v-model="form.taskNo" placeholder="如 EVT-20261027-11" clearable />
      </el-form-item>
      <el-form-item label="派车车辆" prop="vehicleId">
        <el-select v-model="form.vehicleId" class="manual-task__field" placeholder="请选择车辆">
          <el-option
            v-for="vehicle in vehicles"
            :key="vehicle.id"
            :label="`${vehicle.plateNo} · ${vehicle.hospitalName}`"
            :value="vehicle.id"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="主诉" prop="chiefComplaint">
        <el-input
          v-model="form.chiefComplaint"
          type="textarea"
          :rows="3"
          placeholder="如 胸痛伴呼吸急促"
        />
      </el-form-item>
      <el-form-item label="接车地址" prop="address">
        <el-input v-model="form.address" placeholder="请输入接车地址" clearable />
      </el-form-item>
      <el-form-item label="事发时间" prop="occurredAt">
        <el-date-picker
          v-model="form.occurredAt"
          type="datetime"
          class="manual-task__field"
          placeholder="选择时间"
          value-format="YYYY-MM-DDTHH:mm:ss"
        />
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

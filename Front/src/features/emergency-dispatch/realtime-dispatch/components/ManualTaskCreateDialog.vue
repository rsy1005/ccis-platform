<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { EventRow } from '@/features/emergency-dispatch/event-list/types/event'
import type {
  ManualDispatchTaskForm,
  RealtimeVehicle,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect } from '@/constants/validation'
import { formatDate } from '@/utils/format-date'

interface ManualTaskForm {
  eventId: number | undefined
  vehicleId: number | undefined
}

const props = defineProps<{
  modelValue: boolean
  events: EventRow[]
  vehicles: RealtimeVehicle[]
  submitting: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [form: ManualDispatchTaskForm]
}>()

const EMPTY_FORM: ManualTaskForm = {
  eventId: undefined,
  vehicleId: undefined,
}

const formRef = ref<FormInstance>()
const form = ref<ManualTaskForm>({ ...EMPTY_FORM })
const rules: FormRules<ManualTaskForm> = {
  eventId: [requiredSelect('请选择关联急救事件')],
  vehicleId: [requiredSelect('请选择派车车辆')],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

/** 选中事件后展示后端将写入任务的呼救信息，表单不再重复录入。 */
const selectedEvent = computed(
  () => props.events.find((event) => event.id === form.value.eventId) ?? null,
)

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
      title="仅在 120 通道异常、未接收到发车信息时为已接警事件手工建单"
    />

    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
      <el-form-item label="关联事件" prop="eventId">
        <el-select v-model="form.eventId" class="manual-task__field" placeholder="请选择急救事件">
          <el-option
            v-for="event in events"
            :key="event.id"
            :label="`${event.eventNo} · ${event.patientName ?? '未登记患者'}`"
            :value="event.id"
          />
        </el-select>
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
    </el-form>

    <el-descriptions v-if="selectedEvent" :column="1" size="small" border>
      <el-descriptions-item label="主诉">
        {{ selectedEvent.chiefComplaint || '—' }}
      </el-descriptions-item>
      <el-descriptions-item label="接车地址">
        {{ selectedEvent.address || '—' }}
      </el-descriptions-item>
      <el-descriptions-item label="事发时间">
        {{ formatDate(selectedEvent.occurredAt, 'YYYY-MM-DD HH:mm') || '—' }}
      </el-descriptions-item>
    </el-descriptions>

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

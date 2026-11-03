<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'

interface EventCreateForm {
  taskNo: string
  level: string
  chiefComplaint: string
  pickupAddress: string
  destinationHospital: string
  occurredAt: string
}

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  created: []
}>()

const LEVEL_OPTIONS = ['危重', '重症', '轻症']

const EMPTY_FORM: EventCreateForm = {
  taskNo: '',
  level: '重症',
  chiefComplaint: '',
  pickupAddress: '',
  destinationHospital: '',
  occurredAt: '',
}

const formRef = ref<FormInstance>()
const form = ref<EventCreateForm>({ ...EMPTY_FORM })
const rules: FormRules<EventCreateForm> = {
  taskNo: [requiredText('请输入 120 任务号')],
  level: [requiredSelect('请选择等级')],
  chiefComplaint: [requiredText('请输入主诉')],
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

async function handleCreate() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  emit('created')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="新增急救事件" width="680px" :close-on-click-modal="false">
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="110px"
      class="event-create-dialog__form"
    >
      <el-form-item label="120 任务号" prop="taskNo">
        <el-input v-model="form.taskNo" placeholder="如 120-20261015-001" clearable />
      </el-form-item>
      <el-form-item label="等级" prop="level">
        <el-select v-model="form.level" class="event-create-dialog__field" placeholder="请选择等级">
          <el-option v-for="item in LEVEL_OPTIONS" :key="item" :label="item" :value="item" />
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
      <el-form-item label="接车地址" prop="pickupAddress">
        <el-input v-model="form.pickupAddress" placeholder="如 县人民医院急诊科" clearable />
      </el-form-item>
      <el-form-item label="送往医院" prop="destinationHospital">
        <el-input v-model="form.destinationHospital" placeholder="如 市第一人民医院" clearable />
      </el-form-item>
      <el-form-item label="事发时间" prop="occurredAt">
        <el-date-picker
          v-model="form.occurredAt"
          type="datetime"
          class="event-create-dialog__field"
          placeholder="选择时间"
          value-format="YYYY-MM-DDTHH:mm:ss"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleCreate"> 创建 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.event-create-dialog__field {
  width: 100%;
}
</style>

<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { TransferDirection } from '@/shared/api/hospital-transfer-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { requiredSelect, requiredText } from '@/constants/validation'
import { createTransfer } from '@/shared/api/hospital-transfer-api'

interface TransferCreateForm {
  patientName: string
  fromHospital: string
  fromDept: string
  toHospital: string
  toDept: string
  reason: string
  direction: TransferDirection | ''
}

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  created: []
}>()

const { options: directionOptions } = useDict('transfer_direction')
const { options: hospitalOptions } = useDict('hospital')

const EMPTY_FORM: TransferCreateForm = {
  patientName: '',
  fromHospital: '',
  fromDept: '',
  toHospital: '',
  toDept: '',
  reason: '',
  direction: '',
}

const formRef = ref<FormInstance>()
const form = ref<TransferCreateForm>({ ...EMPTY_FORM })

const rules: FormRules<TransferCreateForm> = {
  patientName: [requiredText('请输入患者姓名')],
  fromHospital: [requiredSelect('请选择转出机构')],
  fromDept: [requiredText('请输入转出科室')],
  toHospital: [requiredSelect('请选择转入机构')],
  toDept: [requiredText('请输入转入科室')],
  reason: [requiredText('请输入转诊原因')],
  direction: [requiredSelect('请选择转诊方向')],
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
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const direction = form.value.direction
  if (!direction) {
    return
  }
  await createTransfer({
    patientName: form.value.patientName.trim(),
    fromHospital: form.value.fromHospital,
    fromDept: form.value.fromDept.trim(),
    toHospital: form.value.toHospital,
    toDept: form.value.toDept.trim(),
    reason: form.value.reason.trim(),
    direction,
  })
  ElMessage.success('转诊记录已新增，编号系统生成（演示）')
  emit('created')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="新增转诊记录" width="560px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="患者姓名" prop="patientName">
        <el-input v-model="form.patientName" placeholder="请输入患者姓名" clearable />
      </el-form-item>
      <el-form-item label="转诊方向" prop="direction">
        <el-select v-model="form.direction" class="transfer-create__field" placeholder="请选择方向">
          <el-option
            v-for="item in directionOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="转出机构" prop="fromHospital">
        <el-select
          v-model="form.fromHospital"
          class="transfer-create__field"
          placeholder="请选择转出机构"
        >
          <el-option
            v-for="item in hospitalOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.label"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="转出科室" prop="fromDept">
        <el-input v-model="form.fromDept" placeholder="如 急诊科" clearable />
      </el-form-item>
      <el-form-item label="转入机构" prop="toHospital">
        <el-select
          v-model="form.toHospital"
          class="transfer-create__field"
          placeholder="请选择转入机构"
        >
          <el-option
            v-for="item in hospitalOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.label"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="转入科室" prop="toDept">
        <el-input v-model="form.toDept" placeholder="如 重症医学科" clearable />
      </el-form-item>
      <el-form-item label="转诊原因" prop="reason">
        <el-input
          v-model="form.reason"
          type="textarea"
          :rows="3"
          resize="none"
          maxlength="200"
          show-word-limit
          placeholder="请填写转诊原因"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSubmit"> 保存 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.transfer-create__field {
  width: 100%;
}
</style>

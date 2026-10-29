<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { TransferRow } from '@/shared/api/hospital-transfer-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { requiredSelect, requiredText } from '@/constants/validation'
import { createTransfer } from '@/shared/api/hospital-transfer-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  row: TransferRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submitted: []
}>()

/** 6 步转诊流程。索引 0 对应「发起申请」，以此类推。 */
const STEPS = ['发起申请', '接收医院确认', '医生/床位分配', '转运途中', '到院交接', '归属转入科室']

/** 随车资料可选项 */
const ATTACHMENT_OPTIONS = ['心电图', '首次医疗记录', '用药记录', '检验报告', '知情同意书']

/** 在管患者下拉演示数据 */
const PATIENT_OPTIONS = [
  { value: 'TRF-20261022-001', label: '周强 · 68岁 · 男 · 急性胸痛' },
  { value: 'TRF-20261022-002', label: '吴琳 · 45岁 · 女 · 复杂夹层' },
  { value: 'TRF-20261015-003', label: '张佳美 · 55岁 · 女 · 急性脑卒中' },
  { value: 'TRF-20261015-002', label: '李国强 · 62岁 · 男 · 呼吸衰竭' },
]

/** 接收科室演示数据（mock 暂只返回一组） */
const DEPT_OPTIONS = ['急诊科', 'CCU-01', '心血管内科', '呼吸科', '神经内科']

interface CreateForm {
  transferNo: string
  patientLabel: string
  direction: string
  emergency: string
  receiverHospital: string
  receiverDept: string
  reason: string
  attachments: string[]
  ambulanceNo: string
  escortName: string
}

const EMPTY_FORM: CreateForm = {
  transferNo: '',
  patientLabel: '',
  direction: 'UP',
  emergency: 'CRITICAL',
  receiverHospital: '',
  receiverDept: '',
  reason: '',
  attachments: ['心电图', '首次医疗记录'],
  ambulanceNo: '',
  escortName: '',
}

const { options: directionOptions } = useDict('transfer_direction')
const { options: emergencyOptions } = useDict('emergency_level')
const { options: hospitalOptions } = useDict('hospital')

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const form = ref<CreateForm>({ ...EMPTY_FORM })
const saving = ref(false)

const rules: FormRules<CreateForm> = {
  transferNo: [requiredText('请先选择待发起的转诊记录')],
  patientLabel: [requiredSelect('请选择患者')],
  direction: [requiredSelect('请选择转诊方向')],
  emergency: [requiredSelect('请选择紧急程度')],
  receiverHospital: [requiredSelect('请选择接收机构')],
  receiverDept: [requiredSelect('请选择接收科室')],
  reason: [requiredText('请填写转诊原因')],
}

function pickPatient(value: string) {
  const item = PATIENT_OPTIONS.find((p) => p.value === value)
  if (item) {
    form.value.patientLabel = item.label
  }
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    const row = props.row
    form.value = {
      ...EMPTY_FORM,
      transferNo: row?.transferNo ?? '',
      patientLabel: row?.patientName ?? '',
      direction: (row?.direction as 'UP' | 'DOWN') ?? 'UP',
      emergency: (row?.emergency as 'CRITICAL' | 'URGENT' | 'GENERAL') ?? 'CRITICAL',
      receiverDept: row?.toDept ?? '',
      reason: row?.reason ?? '',
    }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || saving.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  saving.value = true
  try {
    await createTransfer({ transferNo: form.value.transferNo })
    ElMessage.success('转诊申请已提交，等待接收医院确认')
    emit('submitted')
    visible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    v-model="visible"
    title="发起转诊/转院申请"
    width="720px"
    :close-on-click-modal="false"
  >
    <div class="transfer-dialog__steps">
      <el-steps :active="0" align-center finish-status="success">
        <el-step
          v-for="(label, idx) in STEPS"
          :key="label"
          :title="label"
          :description="idx === 0 ? '当前：步骤①发起申请' : undefined"
        />
      </el-steps>
    </div>

    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="96px"
      class="transfer-dialog__form"
    >
      <el-form-item label="患者" prop="patientLabel">
        <el-select
          :model-value="form.transferNo"
          class="transfer-dialog__field"
          placeholder="从在管患者中选择"
          filterable
          @update:model-value="(v: string) => pickPatient(v)"
        >
          <el-option
            v-for="item in PATIENT_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <div class="transfer-dialog__hint">
          选后自动带出生存体征、诊断与关联事件（如 EVT-20261015-011）
        </div>
      </el-form-item>

      <el-form-item label="转诊方向" prop="direction">
        <el-select v-model="form.direction" class="transfer-dialog__field" placeholder="请选择方向">
          <el-option
            v-for="item in directionOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>

      <el-form-item label="紧急程度" prop="emergency">
        <el-select
          v-model="form.emergency"
          class="transfer-dialog__field"
          placeholder="请选择紧急程度"
        >
          <el-option
            v-for="item in emergencyOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>

      <el-form-item label="接收机构" prop="receiverHospital">
        <el-select
          v-model="form.receiverHospital"
          class="transfer-dialog__field"
          placeholder="请选择接收机构"
        >
          <el-option
            v-for="item in hospitalOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>

      <el-form-item label="接收科室" prop="receiverDept">
        <el-select
          v-model="form.receiverDept"
          class="transfer-dialog__field"
          placeholder="请选择接收科室"
        >
          <el-option v-for="dept in DEPT_OPTIONS" :key="dept" :label="dept" :value="dept" />
        </el-select>
      </el-form-item>

      <el-form-item label="转诊原因" prop="reason">
        <el-input
          v-model="form.reason"
          type="textarea"
          :rows="3"
          placeholder="建议写明初步诊断 + 转诊必要性，便于上级医院快速判断"
        />
      </el-form-item>

      <el-form-item label="随车资料">
        <el-checkbox-group v-model="form.attachments">
          <el-checkbox v-for="item in ATTACHMENT_OPTIONS" :key="item" :value="item" :label="item" />
        </el-checkbox-group>
      </el-form-item>

      <el-form-item label="转运方式">
        <el-input
          v-model="form.ambulanceNo"
          class="transfer-dialog__field"
          placeholder="如 本院救护车（川K-T0815）"
        />
      </el-form-item>

      <el-form-item label="随车医生">
        <el-input
          v-model="form.escortName"
          class="transfer-dialog__field"
          placeholder="如 李国强"
        />
      </el-form-item>

      <div class="transfer-dialog__tip">
        提交后进入步骤 ②「待接收」，由接收医院值班医生确认；超过 15 分钟未响应将电话提醒值班医生。
      </div>
    </el-form>

    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="saving" @click="handleSubmit"> 提交转诊申请 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.transfer-dialog__steps {
  padding: 0 0 var(--spacing-lg);

  :deep(.el-step__description) {
    color: var(--el-color-primary);
  }
}

.transfer-dialog__form {
  max-height: 520px;
  overflow-y: auto;
  padding-right: var(--spacing-xs);
}

.transfer-dialog__field {
  width: 100%;
}

.transfer-dialog__hint {
  margin-top: var(--spacing-xs);
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.transfer-dialog__tip {
  padding: var(--spacing-sm) var(--spacing-md);
  border-radius: var(--border-radius-sm);
  background: var(--el-fill-color-light);
  color: var(--el-text-color-regular);
  font-size: var(--font-size-sm);
}
</style>

<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type {
  TransferDraftPayload,
  TransferEmergency,
  TransferRow,
} from '@/shared/api/hospital-transfer-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { requiredSelect, requiredText } from '@/constants/validation'
import {
  transferAction,
  TransferVersionConflictError,
  updateTransferDraft,
} from '@/shared/api/hospital-transfer-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  /** 待编辑的转诊草稿（仅 DRAFT 状态可保存） */
  row: TransferRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submitted: []
}>()

/** 6 步转诊流程。索引 0 对应「发起申请」，以此类推。 */
const STEPS = ['发起申请', '接收医院确认', '医生/床位分配', '转运途中', '到院交接', '归属转入科室']

/** 接收科室演示数据（mock 暂只返回一组） */
const DEPT_OPTIONS = [
  '急诊科',
  'CCU-01',
  '心血管内科',
  '呼吸科',
  '神经内科',
  '普外科',
  '心脏大血管外科',
]

interface DraftForm {
  transferNo: string
  patientName: string
  /** 发起机构 · 科室，只读展示 */
  fromOrg: string
  direction: TransferDraftPayload['direction']
  emergency: TransferEmergency
  receiverHospital: string
  receiverDept: string
  reason: string
  ambulanceNo: string
  escortName: string
}

const EMPTY_FORM: DraftForm = {
  transferNo: '',
  patientName: '',
  fromOrg: '',
  direction: 'UP',
  emergency: 'CRITICAL',
  receiverHospital: '',
  receiverDept: '',
  reason: '',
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
const form = ref<DraftForm>({ ...EMPTY_FORM })
const version = ref(0)
const saving = ref(false)

const rules: FormRules<DraftForm> = {
  direction: [requiredSelect('请选择转诊方向')],
  emergency: [requiredSelect('请选择紧急程度')],
  receiverHospital: [requiredSelect('请选择接收机构')],
  receiverDept: [requiredSelect('请选择接收科室')],
  reason: [requiredText('请填写转诊原因')],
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
      patientName: row?.patientName ?? '',
      fromOrg: row ? `${row.fromHospital} · ${row.fromDept}` : '',
      direction: row?.direction ?? 'UP',
      emergency: row?.emergency ?? 'CRITICAL',
      receiverHospital: row?.toHospital ?? '',
      receiverDept: row?.toDept ?? '',
      reason: row?.reason ?? '',
      ambulanceNo: row?.ambulanceNo ?? '',
      escortName: row?.escortName ?? '',
    }
    version.value = row?.version ?? 0
    void nextTick(() => formRef.value?.clearValidate())
  },
)

function buildPayload(): TransferDraftPayload {
  return {
    version: version.value,
    patientName: form.value.patientName,
    direction: form.value.direction,
    emergency: form.value.emergency,
    toHospital: form.value.receiverHospital,
    toDept: form.value.receiverDept,
    reason: form.value.reason,
    ambulanceNo: form.value.ambulanceNo,
    escortName: form.value.escortName,
  }
}

async function validateForm() {
  if (!formRef.value) {
    return false
  }
  return formRef.value.validate().catch(() => false)
}

function handleError(error: unknown) {
  if (error instanceof TransferVersionConflictError) {
    ElMessage.warning(error.message)
    emit('submitted')
    visible.value = false
    return
  }
  showActionError(error)
}

/** PUT /transfers/{id}：保存草稿 */
async function handleSaveDraft() {
  if (!props.row || saving.value) {
    return
  }
  const valid = await validateForm()
  if (!valid) {
    return
  }
  saving.value = true
  try {
    await updateTransferDraft(props.row.id, buildPayload())
    ElMessage.success('转诊草稿已保存')
    emit('submitted')
    visible.value = false
  } catch (error) {
    handleError(error)
  } finally {
    saving.value = false
  }
}

/** 先保存草稿，再 POST /transfers/{id}/actions 提交申请 */
async function handleSubmit() {
  if (!props.row || saving.value) {
    return
  }
  const valid = await validateForm()
  if (!valid) {
    return
  }
  saving.value = true
  try {
    const saved = await updateTransferDraft(props.row.id, buildPayload())
    await transferAction(saved.id, { action: 'submit', version: saved.version })
    ElMessage.success('转诊申请已提交，等待接收医院确认')
    emit('submitted')
    visible.value = false
  } catch (error) {
    handleError(error)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="编辑转诊草稿" width="720px" :close-on-click-modal="false">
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
      <el-form-item label="转诊编号">
        <el-input :model-value="form.transferNo" disabled />
      </el-form-item>

      <el-form-item label="患者">
        <el-input :model-value="form.patientName" disabled />
        <div class="transfer-dialog__hint">草稿仅可修改转诊信息，患者信息请从患者档案发起变更</div>
      </el-form-item>

      <el-form-item label="发起机构">
        <el-input :model-value="form.fromOrg" disabled placeholder="由会诊申请自动带入" />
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
            :value="item.label"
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
        保存草稿不会通知接收医院；提交后进入步骤 ②「待接收」，由接收医院值班医生确认。
      </div>
    </el-form>

    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button :loading="saving" @click="handleSaveDraft"> 保存草稿 </el-button>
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

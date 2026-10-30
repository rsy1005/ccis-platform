<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { TransferRow } from '@/shared/api/hospital-transfer-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect } from '@/constants/validation'
import { transferAction, TransferVersionConflictError } from '@/shared/api/hospital-transfer-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  row: TransferRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submitted: []
}>()

const STEPS = ['发起申请', '接收医院确认', '医生/床位分配', '转运途中', '到院交接', '归属转入科室']

const CHECKLIST_OPTIONS = ['患者病历', '心电图', '病历资料', '用药记录', '知情同意书']

const DESTINATION_OPTIONS = [
  '直达导管室（绕行急诊）',
  '急诊分诊区',
  'CCU 直接入院',
  '神经内科卒中单元',
  '呼吸科监护室',
]

const RECEIVER_DOCTOR_OPTIONS = ['王秀兰', '刘芳', '张佳美', '陈建国', '赵敏']

interface HandoverForm {
  arriveTime: string
  checklist: string[]
  destination: string
  receiverDoctor: string
  remark: string
}

const EMPTY_FORM: HandoverForm = {
  arriveTime: '',
  checklist: ['患者病历', '心电图', '病历资料', '用药记录', '知情同意书'],
  destination: '',
  receiverDoctor: '',
  remark: '',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const form = ref<HandoverForm>({ ...EMPTY_FORM })
const saving = ref(false)

const rules: FormRules<HandoverForm> = {
  arriveTime: [requiredSelect('请选择到达时间')],
  destination: [requiredSelect('请选择患者去向')],
  receiverDoctor: [requiredSelect('请选择交接医生')],
}

const infoBlock = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  return {
    transferNo: row.transferNo,
    patient: row.patientName,
    escort: row.escortName ?? '未登记',
    ambulance: row.ambulanceNo ?? '—',
    receiver: row.receiverDoctor ?? '未登记',
  }
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.value = {
      ...EMPTY_FORM,
      arriveTime: formatDate(new Date(), 'YYYY-MM-DD HH:mm'),
    }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleConfirm() {
  if (!formRef.value || saving.value || !props.row) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  saving.value = true
  try {
    await transferAction(props.row.id, {
      action: 'complete',
      version: props.row.version,
      patientDestination: form.value.destination,
      receiverDoctor: form.value.receiverDoctor,
      remark: form.value.remark || undefined,
    })
    ElMessage.success('交接已完成，患者自动转入科室')
    emit('submitted')
    visible.value = false
  } catch (error) {
    if (error instanceof TransferVersionConflictError) {
      ElMessage.warning(error.message)
      emit('submitted')
      visible.value = false
      return
    }
    showActionError(error)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="到院交接" width="680px" :close-on-click-modal="false">
    <div class="transfer-dialog__steps">
      <el-steps :active="4" align-center finish-status="success">
        <el-step
          v-for="(label, idx) in STEPS"
          :key="label"
          :title="label"
          :description="idx === 4 ? '当前：步骤⑤到院交接' : undefined"
        />
      </el-steps>
    </div>

    <section v-if="infoBlock" class="handover-info">
      <div class="handover-info__row">
        <span class="handover-info__label">转诊编号</span>
        <span class="handover-info__value">{{ infoBlock.transferNo }}</span>
      </div>
      <div class="handover-info__row">
        <span class="handover-info__label">患者</span>
        <span class="handover-info__value">{{ infoBlock.patient }}</span>
      </div>
      <div class="handover-info__row">
        <span class="handover-info__label">随车人员</span>
        <span class="handover-info__value">
          {{ infoBlock.escort }} · 救护车 {{ infoBlock.ambulance }}
        </span>
      </div>
      <div class="handover-info__row">
        <span class="handover-info__label">接收医生</span>
        <span class="handover-info__value">{{ infoBlock.receiver }}</span>
      </div>
    </section>

    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="96px"
      class="transfer-dialog__form"
    >
      <el-form-item label="到达时间" prop="arriveTime">
        <el-date-picker
          v-model="form.arriveTime"
          type="datetime"
          class="transfer-dialog__field"
          value-format="YYYY-MM-DD HH:mm"
          placeholder="请选择到达时间"
        />
      </el-form-item>

      <el-form-item label="交接清单">
        <el-checkbox-group v-model="form.checklist">
          <el-checkbox v-for="item in CHECKLIST_OPTIONS" :key="item" :value="item" :label="item" />
        </el-checkbox-group>
        <div class="transfer-dialog__hint">未勾选项需要在备注中说明缺失原因</div>
      </el-form-item>

      <el-form-item label="患者去向" prop="destination">
        <el-select
          v-model="form.destination"
          class="transfer-dialog__field"
          placeholder="请选择患者去向"
        >
          <el-option v-for="item in DESTINATION_OPTIONS" :key="item" :label="item" :value="item" />
        </el-select>
      </el-form-item>

      <el-form-item label="交接医生" prop="receiverDoctor">
        <el-select
          v-model="form.receiverDoctor"
          class="transfer-dialog__field"
          placeholder="请选择交接医生"
        >
          <el-option
            v-for="item in RECEIVER_DOCTOR_OPTIONS"
            :key="item"
            :label="item"
            :value="item"
          />
        </el-select>
      </el-form-item>

      <el-form-item label="备注">
        <el-input
          v-model="form.remark"
          type="textarea"
          :rows="2"
          placeholder="如 交接异常、病情变化等需要特别说明的事项"
        />
      </el-form-item>

      <div class="transfer-dialog__tip">
        确认交接后，该转诊单状态变为「已完成」，患者自动归入转入科室；全流程时间节点写入流转记录（用于
        D2B 等质控追溯）。
      </div>
    </el-form>

    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="saving" @click="handleConfirm"> 确认交接完成 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.transfer-dialog__steps {
  padding: 0 0 var(--spacing-md);

  :deep(.el-step__description) {
    color: var(--el-color-primary);
  }
}

.handover-info {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--spacing-xs) var(--spacing-xl);
  padding: var(--spacing-md) var(--spacing-lg);
  margin-bottom: var(--spacing-lg);
  background: var(--el-fill-color-light);
  border-radius: var(--border-radius-base);

  &__row {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    font-size: var(--font-size-sm);
  }

  &__label {
    color: var(--el-text-color-secondary);
    flex-shrink: 0;
    min-width: 72px;
  }

  &__value {
    color: var(--el-text-color-primary);
    font-weight: 500;
  }
}

.transfer-dialog__form {
  max-height: 460px;
  overflow-y: auto;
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
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-size: var(--font-size-sm);
}
</style>

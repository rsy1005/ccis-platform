<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { DeviceRow } from '@/shared/api/bedside-devices-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { requiredSelect } from '@/constants/validation'
import { endUseDevice } from '@/shared/api/bedside-devices-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  row: DeviceRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submitted: []
}>()

const RETURN_WAYS = ['科室库房', '设备管理科', '维修间（异常时自动）']

interface EndForm {
  returnState: string
  returnWay: string
  endTime: string
  remark: string
}

const EMPTY_FORM: EndForm = {
  returnState: '',
  returnWay: '',
  endTime: '',
  remark: '',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const form = ref<EndForm>({ ...EMPTY_FORM })
const saving = ref(false)

const { options: returnStateOptions } = useDict('device_return_state')

const rules: FormRules<EndForm> = {
  returnState: [requiredSelect('请选择设备状态')],
  returnWay: [requiredSelect('请选择归还方式')],
  endTime: [requiredSelect('请选择结束时间')],
}

const infoBlock = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  return {
    code: row.code,
    location: row.location,
    patient: row.patientName || '未关联',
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
      returnState: 'NORMAL',
      returnWay: '科室库房',
      endTime: formatDate(new Date(), 'YYYY-MM-DD HH:mm'),
    }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || saving.value || !props.row) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  saving.value = true
  try {
    const result = await endUseDevice({
      deviceId: props.row.id,
      returnState: form.value.returnState as 'NORMAL' | 'ABNORMAL_OK' | 'NEED_REPAIR',
      endTime: form.value.endTime,
      remark: form.value.remark,
    })
    if (result.status === 'MAINTENANCE') {
      ElMessage.warning('设备状态异常，已自动转入维修队列并生成巡检记录')
    } else {
      ElMessage.success('设备已归还至库房')
    }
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
    title="结束使用 · 归还设备"
    width="520px"
    :close-on-click-modal="false"
  >
    <section v-if="infoBlock" class="dialog-info">
      <div class="dialog-info__head">
        <strong>设备：{{ infoBlock.code }}</strong>
      </div>
      <div class="dialog-info__meta">
        位置：{{ infoBlock.location }} · 关联患者：{{ infoBlock.patient }}
      </div>
    </section>

    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="96px"
      class="dialog-form"
    >
      <el-form-item label="设备状态" prop="returnState">
        <el-radio-group v-model="form.returnState">
          <el-radio
            v-for="opt in returnStateOptions"
            :key="String(opt.value)"
            :value="String(opt.value)"
            :label="String(opt.value)"
          >
            {{ opt.label }}
          </el-radio>
        </el-radio-group>
      </el-form-item>

      <el-form-item label="归还方式" prop="returnWay">
        <el-select
          v-model="form.returnWay"
          class="dialog-form__field"
          placeholder="请选择归还方式"
        >
          <el-option v-for="item in RETURN_WAYS" :key="item" :label="item" :value="item" />
        </el-select>
      </el-form-item>

      <el-form-item label="结束时间" prop="endTime">
        <el-date-picker
          v-model="form.endTime"
          type="datetime"
          class="dialog-form__field"
          value-format="YYYY-MM-DD HH:mm"
          placeholder="请选择结束时间"
        />
      </el-form-item>

      <el-form-item label="备注">
        <el-input
          v-model="form.remark"
          type="textarea"
          :rows="2"
          placeholder="选填，如 本次使用持续 XX 小时，建议入库房"
        />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="handleSubmit">
        确认归还
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.dialog-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: var(--spacing-sm) var(--spacing-md);
  margin-bottom: var(--spacing-md);
  background: var(--el-fill-color-light);
  border-radius: var(--border-radius-base);

  &__head {
    font-size: var(--font-size-sm);
    color: var(--el-color-primary);
  }

  &__meta {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.dialog-form {
  :deep(.el-form-item) {
    margin-bottom: var(--spacing-md);
  }

  &__field {
    width: 100%;
  }
}
</style>

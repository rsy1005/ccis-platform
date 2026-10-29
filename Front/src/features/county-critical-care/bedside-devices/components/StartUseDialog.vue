<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { DeviceRow } from '@/shared/api/bedside-devices-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect } from '@/constants/validation'
import { startUseDevice } from '@/shared/api/bedside-devices-api'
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

const DOCTOR_OPTIONS = ['张桂英（管床医生）', '王秀兰', '李国强', '孙敏', '陈建国', '赵敏']

interface StartForm {
  patientName: string
  doctorName: string
  startTime: string
  remark: string
}

const EMPTY_FORM: StartForm = {
  patientName: '',
  doctorName: '',
  startTime: '',
  remark: '',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const form = ref<StartForm>({ ...EMPTY_FORM })
const saving = ref(false)

const rules: FormRules<StartForm> = {
  patientName: [requiredSelect('请输入使用患者姓名')],
  doctorName: [requiredSelect('请选择签收医生')],
  startTime: [requiredSelect('请选择开始时间')],
}

const infoBlock = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  return {
    code: row.code,
    type: row.type,
    location: row.location,
    bedNo: row.bedNo || '未绑定',
    boundDept: row.boundDept || '未绑定',
    doctorName: row.doctorName || '未指定',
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
      patientName: props.row?.patientName ?? '',
      doctorName: props.row?.doctorName ? `${props.row.doctorName}（管床医生）` : '',
      startTime: formatDate(new Date(), 'YYYY-MM-DD HH:mm'),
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
    await startUseDevice({
      deviceId: props.row.id,
      doctorName: form.value.doctorName.replace('（管床医生）', ''),
      startTime: form.value.startTime,
      remark: form.value.remark,
    })
    ElMessage.success('确认开始使用，设备状态已变更为「使用中」')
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
  <el-dialog v-model="visible" title="开始使用设备" width="520px" :close-on-click-modal="false">
    <section v-if="infoBlock" class="dialog-info">
      <div class="dialog-info__head">
        <strong>{{ infoBlock.code }} · {{ infoBlock.type }}</strong>
      </div>
      <div class="dialog-info__meta">
        位置：{{ infoBlock.location }} · 绑定科室：{{ infoBlock.boundDept }} · 负责人：{{
          infoBlock.doctorName
        }}
      </div>
    </section>

    <el-form ref="formRef" :model="form" :rules="rules" label-width="96px" class="dialog-form">
      <el-form-item label="使用患者" prop="patientName">
        <el-input
          v-model="form.patientName"
          class="dialog-form__field"
          placeholder="请输入使用设备的患者姓名"
          clearable
        />
        <div class="dialog-form__hint">可从绑定科室/床位自动匹配</div>
      </el-form-item>

      <el-form-item label="使用医生" prop="doctorName">
        <el-select
          v-model="form.doctorName"
          class="dialog-form__field"
          placeholder="确认签收医生"
          filterable
        >
          <el-option v-for="item in DOCTOR_OPTIONS" :key="item" :label="item" :value="item" />
        </el-select>
        <div class="dialog-form__hint">确认后签收医生变更为实际管床医生</div>
      </el-form-item>

      <el-form-item label="开始时间" prop="startTime">
        <el-date-picker
          v-model="form.startTime"
          type="datetime"
          class="dialog-form__field"
          value-format="YYYY-MM-DD HH:mm"
          placeholder="请选择开始时间"
        />
      </el-form-item>

      <el-form-item label="用途备注">
        <el-input
          v-model="form.remark"
          type="textarea"
          :rows="2"
          placeholder="如 床旁持续心电监护 · 输液泵注入抗凝剂"
        />
      </el-form-item>

      <div class="dialog-tip">
        开始使用后，设备将标注为「使用中」，并在设备详情页显示使用中。同一设备一段时间只能一位医生使用。
      </div>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="handleSubmit"> 确认开始使用 </el-button>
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

  &__hint {
    margin-top: var(--spacing-xs);
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.dialog-tip {
  padding: var(--spacing-sm) var(--spacing-md);
  border-radius: var(--border-radius-sm);
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}
</style>

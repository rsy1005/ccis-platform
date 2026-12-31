<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type {
  DispatchVehicleOption,
  ManualDispatchTaskForm,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { useDebounceFn } from '@/composables/useDebounce'
import { requiredSelect, requiredText } from '@/constants/validation'
import { fetchVehicleOptions } from '@/shared/api/dispatch-task-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  submitting: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [form: ManualDispatchTaskForm]
}>()

const VEHICLE_LIMIT = 50

const EMPTY_FORM: ManualDispatchTaskForm = {
  extTaskNo: '',
  ambulanceId: undefined,
  chiefComplaint: '',
  address: '',
  occurredAt: '',
  targetOrgId: '',
}

const formRef = ref<FormInstance>()
const form = ref<ManualDispatchTaskForm>({ ...EMPTY_FORM })
const vehicleOptions = ref<DispatchVehicleOption[]>([])
const vehicleTotal = ref(0)
const vehicleLoading = ref(false)
const vehicleKeyword = ref('')

const rules: FormRules<ManualDispatchTaskForm> = {
  extTaskNo: [
    requiredText('请输入 120 任务号'),
    { max: 64, message: '120 任务号最多 64 个字符', trigger: 'blur' },
  ],
  ambulanceId: [requiredSelect('请选择派车车辆')],
  chiefComplaint: [
    requiredText('请输入主诉'),
    { max: 500, message: '主诉最多 500 个字符', trigger: 'blur' },
  ],
  address: [
    requiredText('请输入接车地址'),
    { max: 255, message: '接车地址最多 255 个字符', trigger: 'blur' },
  ],
  occurredAt: [
    requiredSelect('请选择事发时间'),
    {
      validator: (_rule, value: string, callback) => {
        if (!value) {
          callback()
          return
        }
        const time = new Date(value.replace(/-/g, '/'))
        if (Number.isNaN(time.getTime())) {
          callback(new Error('事发时间格式应为 YYYY-MM-DD HH:mm:ss'))
          return
        }
        if (time.getTime() > Date.now()) {
          callback(new Error('事发时间不得晚于当前时间'))
          return
        }
        callback()
      },
      trigger: 'change',
    },
  ],
  targetOrgId: [
    {
      validator: (_rule, value: string, callback) => {
        const text = value.trim()
        if (text === '' || /^[1-9]\d*$/.test(text)) {
          callback()
          return
        }
        callback(new Error('送往医院 ID 须为正整数'))
      },
      trigger: 'blur',
    },
  ],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const vehicleTruncated = computed(
  () => vehicleTotal.value > vehicleOptions.value.length && vehicleOptions.value.length > 0,
)

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.value = { ...EMPTY_FORM }
    vehicleKeyword.value = ''
    void loadVehicleOptions()
    void nextTick(() => formRef.value?.clearValidate())
  },
)

function disableFutureDate(date: Date) {
  const end = new Date()
  end.setHours(23, 59, 59, 999)
  return date.getTime() > end.getTime()
}

async function loadVehicleOptions(keyword = '') {
  vehicleLoading.value = true
  try {
    const result = await fetchVehicleOptions({
      keyword: keyword.trim() || undefined,
      limit: VEHICLE_LIMIT,
    })
    vehicleOptions.value = result.list
    vehicleTotal.value = result.total
    if (result.total > result.list.length) {
      ElMessage.info(`仅显示前 ${result.list.length} 辆，可输入车牌缩小范围`)
    }
  } catch (error) {
    vehicleOptions.value = []
    vehicleTotal.value = 0
    showActionError(error)
  } finally {
    vehicleLoading.value = false
  }
}

const searchVehicles = useDebounceFn((keyword: string) => {
  void loadVehicleOptions(keyword)
}, 300)

function handleVehicleFilter(keyword: string) {
  vehicleKeyword.value = keyword
  searchVehicles(keyword)
}

function vehicleLabel(vehicle: DispatchVehicleOption) {
  const org = vehicle.orgName ? ` · ${vehicle.orgName}` : ''
  const type = vehicle.vehicleType ? ` · ${vehicle.vehicleType}` : ''
  return `${vehicle.plateNo}${type}${org}`
}

async function handleSubmit() {
  if (!formRef.value || props.submitting) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid || form.value.ambulanceId === undefined) {
    return
  }
  emit('submit', { ...form.value })
}
</script>

<template>
  <el-dialog v-model="visible" title="手动创建调度任务" width="640px" :close-on-click-modal="false">
    <el-alert
      class="manual-task__alert"
      type="warning"
      :closable="false"
      show-icon
      title="提交后同时创建调度任务与急救事件。患者登记时再挂到本事件。"
    />

    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
      <el-form-item label="120任务号" prop="extTaskNo">
        <el-input
          v-model="form.extTaskNo"
          maxlength="64"
          placeholder="请输入 120 任务号"
          clearable
        />
      </el-form-item>
      <el-form-item label="派车车辆" prop="ambulanceId">
        <el-select
          v-model="form.ambulanceId"
          class="manual-task__field"
          filterable
          remote
          clearable
          :remote-method="handleVehicleFilter"
          :loading="vehicleLoading"
          placeholder="请选择车辆"
        >
          <el-option
            v-for="vehicle in vehicleOptions"
            :key="vehicle.id"
            :label="vehicleLabel(vehicle)"
            :value="vehicle.id"
          />
        </el-select>
        <p v-if="vehicleTruncated" class="manual-task__hint">
          共 {{ vehicleTotal }} 辆可派，仅显示前 {{ vehicleOptions.length }} 辆
        </p>
      </el-form-item>
      <el-form-item label="主诉" prop="chiefComplaint">
        <el-input
          v-model="form.chiefComplaint"
          type="textarea"
          :rows="3"
          maxlength="500"
          show-word-limit
          placeholder="请输入主诉"
        />
      </el-form-item>
      <el-form-item label="接车地址" prop="address">
        <el-input
          v-model="form.address"
          maxlength="255"
          placeholder="请输入接车地址"
          clearable
        />
      </el-form-item>
      <el-form-item label="事发时间" prop="occurredAt">
        <el-date-picker
          v-model="form.occurredAt"
          type="datetime"
          class="manual-task__field"
          placeholder="请选择事发时间"
          value-format="YYYY-MM-DD HH:mm:ss"
          :disabled-date="disableFutureDate"
        />
      </el-form-item>
      <el-form-item label="送往医院" prop="targetOrgId">
        <el-input
          v-model="form.targetOrgId"
          placeholder="请输入送往医院 ID，可不填"
          clearable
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

.manual-task__hint {
  margin: 6px 0 0;
  font-size: var(--font-size-xs);
  line-height: 1.4;
  color: var(--color-text-secondary);
}
</style>

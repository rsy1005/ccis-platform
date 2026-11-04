<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type {
  DepartmentChiefOption,
  DepartmentDetail,
  DepartmentType,
} from '@/shared/api/department-management-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { DEPARTMENT_TYPE_OPTIONS } from '@/features/system-config/department-management/constants/department-options'
import { createDepartment, updateDepartment } from '@/shared/api/department-management-api'

interface DepartmentForm {
  name: string
  code: string
  type: DepartmentType | ''
  chiefId: string
  isPublic: boolean
  isWorkUnit: boolean
  sortNo: number
  description: string
}

const props = defineProps<{
  modelValue: boolean
  orgId: string
  orgName: string
  department: DepartmentDetail | null
  chiefOptions: DepartmentChiefOption[]
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const EMPTY_FORM: DepartmentForm = {
  name: '',
  code: '',
  type: 'CLINICAL',
  chiefId: '',
  isPublic: false,
  isWorkUnit: false,
  sortNo: 0,
  description: '',
}

const formRef = ref<FormInstance>()
const form = ref<DepartmentForm>({ ...EMPTY_FORM })
const saving = ref(false)

const rules: FormRules<DepartmentForm> = {
  name: [requiredText('请输入科室名称')],
  type: [requiredSelect('请选择科室类型')],
  code: [{ max: 32, message: '科室编码最多 32 个字符', trigger: 'blur' }],
  description: [{ max: 500, message: '科室说明最多 500 个字符', trigger: 'blur' }],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isEdit = computed(() => props.department !== null)

const title = computed(() => (isEdit.value ? '编辑科室' : '新增科室'))

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    const department = props.department
    form.value = department
      ? {
          name: department.name,
          code: department.code ?? '',
          type: department.type,
          chiefId: department.chiefId ?? '',
          isPublic: department.isPublic,
          isWorkUnit: department.isWorkUnit,
          sortNo: department.sortNo,
          description: department.description ?? '',
        }
      : { ...EMPTY_FORM }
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
  const type = form.value.type
  if (!type) {
    return
  }
  const chiefId = form.value.chiefId || null
  saving.value = true
  try {
    if (props.department) {
      await updateDepartment(props.department.id, {
        name: form.value.name.trim(),
        type,
        chiefId,
        isPublic: form.value.isPublic,
        isWorkUnit: form.value.isWorkUnit,
        sortNo: form.value.sortNo,
        description: form.value.description.trim(),
        version: props.department.version,
      })
      ElMessage.success('科室已更新（演示）')
    } else {
      await createDepartment(props.orgId, {
        name: form.value.name.trim(),
        type,
        isPublic: form.value.isPublic,
        isWorkUnit: form.value.isWorkUnit,
        code: form.value.code.trim() || undefined,
        chiefId,
        sortNo: form.value.sortNo,
        description: form.value.description.trim() || undefined,
      })
      ElMessage.success('科室已新增（演示）')
    }
    emit('saved')
    visible.value = false
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '保存失败，请稍后重试')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" :title="title" width="580px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="96px">
      <el-form-item label="所属机构">
        <span class="department-form__readonly">{{ orgName || '—' }}</span>
      </el-form-item>
      <el-form-item label="科室名称" prop="name">
        <el-input v-model="form.name" placeholder="请输入科室名称" clearable />
      </el-form-item>
      <el-form-item label="科室编码" prop="code">
        <el-input
          v-model="form.code"
          :disabled="isEdit"
          placeholder="如 EMERGENCY（选填）"
          clearable
        />
        <span v-if="isEdit" class="department-form__hint">科室编码创建后不可修改</span>
      </el-form-item>
      <el-form-item label="科室类型" prop="type">
        <el-select v-model="form.type" class="department-form__field" placeholder="请选择科室类型">
          <el-option
            v-for="item in DEPARTMENT_TYPE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="科室负责人">
        <el-select
          v-model="form.chiefId"
          class="department-form__field"
          placeholder="请选择科室负责人（选填）"
          clearable
          filterable
        >
          <el-option
            v-for="chief in chiefOptions"
            :key="chief.id"
            :label="chief.name"
            :value="chief.id"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="科室性质">
        <div class="department-form__switches">
          <el-checkbox v-model="form.isPublic">公共科室</el-checkbox>
          <el-checkbox v-model="form.isWorkUnit">工作单位</el-checkbox>
        </div>
      </el-form-item>
      <el-form-item label="排序值">
        <el-input-number v-model="form.sortNo" :min="0" :max="9999" controls-position="right" />
        <span class="department-form__hint">数值越小越靠前</span>
      </el-form-item>
      <el-form-item label="科室说明" prop="description">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="3"
          maxlength="500"
          show-word-limit
          placeholder="填写科室职责或诊疗范围（选填）"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="saving" @click="handleSubmit">
        {{ isEdit ? '保存' : '创建' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.department-form__field {
  width: 100%;
}

.department-form__readonly {
  font-size: var(--font-size-sm);
  color: var(--color-text);
}

.department-form__switches {
  display: flex;
  gap: var(--spacing-lg);
}

.department-form__hint {
  margin-left: var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>

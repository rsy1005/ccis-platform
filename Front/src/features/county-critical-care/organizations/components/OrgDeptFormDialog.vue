<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { OrgDepartmentPayload } from '@/shared/api/organizations-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { DEPARTMENT_STATUS_OPTIONS } from '@/features/county-critical-care/organizations/constants/org-options'
import {
  createDepartment,
  fetchDepartmentDetail,
  updateDepartment,
} from '@/shared/api/organizations-api'

const props = defineProps<{
  modelValue: boolean
  orgId: string
  departmentId: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const EMPTY_FORM: OrgDepartmentPayload = {
  name: '',
  chief: '',
  memberCount: 0,
  qualification: '已设科室',
  remark: '',
  status: 'ENABLED',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isEdit = computed(() => Boolean(props.departmentId))
const title = computed(() => (isEdit.value ? '修改科室' : '新增科室'))

const formRef = ref<FormInstance>()
const loading = ref(false)
const submitting = ref(false)
const form = reactive<OrgDepartmentPayload>({ ...EMPTY_FORM })

const rules: FormRules<OrgDepartmentPayload> = {
  name: [requiredText('请输入科室名称')],
  chief: [requiredText('请输入科主任姓名')],
  memberCount: [requiredSelect('请输入医护人数')],
}

watch(
  () => props.modelValue,
  async (opened) => {
    if (!opened) {
      return
    }
    Object.assign(form, EMPTY_FORM)
    void nextTick(() => formRef.value?.clearValidate())
    if (!props.departmentId) {
      return
    }
    loading.value = true
    try {
      const detail = await fetchDepartmentDetail(props.departmentId)
      Object.assign(form, {
        name: detail.name,
        chief: detail.chief,
        memberCount: detail.memberCount,
        qualification: detail.qualification,
        remark: detail.remark,
        status: detail.status,
      })
    } finally {
      loading.value = false
    }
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
  submitting.value = true
  try {
    if (isEdit.value) {
      await updateDepartment(props.departmentId, { ...form })
      ElMessage.success('科室信息已保存（演示）')
    } else {
      await createDepartment(props.orgId, { ...form })
      ElMessage.success('科室已新增（演示）')
    }
    emit('saved')
    visible.value = false
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" :title="title" width="560px" :close-on-click-modal="false">
    <el-form
      ref="formRef"
      v-loading="loading"
      :model="form"
      :rules="rules"
      label-width="90px"
      class="org-dept-form-dialog"
    >
      <el-form-item label="科室名称" prop="name">
        <el-input v-model="form.name" maxlength="30" placeholder="如 急诊科" clearable />
      </el-form-item>
      <el-form-item label="科主任" prop="chief">
        <el-input v-model="form.chief" maxlength="20" placeholder="请输入科主任姓名" clearable />
      </el-form-item>
      <el-form-item label="医护人数" prop="memberCount">
        <el-input-number
          v-model="form.memberCount"
          :min="0"
          :max="9999"
          controls-position="right"
        />
      </el-form-item>
      <el-form-item label="科室资质">
        <el-input
          v-model="form.qualification"
          maxlength="30"
          placeholder="如 已设科室 / 国家临床重点专科"
          clearable
        />
      </el-form-item>
      <el-form-item label="科室状态">
        <el-select v-model="form.status" class="org-dept-form-dialog__control">
          <el-option
            v-for="item in DEPARTMENT_STATUS_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="科室备注">
        <el-input v-model="form.remark" type="textarea" :rows="2" maxlength="100" show-word-limit />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">
        {{ isEdit ? '保存修改' : '创建科室' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.org-dept-form-dialog {
  padding-right: 8px;
}

.org-dept-form-dialog__control {
  width: 100%;
}
</style>

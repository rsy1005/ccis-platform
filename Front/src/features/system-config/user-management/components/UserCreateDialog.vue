<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { UserCreatePayload } from '@/shared/api/user-management-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { mobileRule, requiredSelect, requiredText } from '@/constants/validation'
import { ROLE_OPTIONS } from '@/features/system-config/user-management/constants/user-role'
import { createUser } from '@/shared/api/user-management-api'

interface UserCreateForm {
  username: string
  name: string
  phone: string
  role: string
  dept: string
  password: string
}

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  created: []
}>()

const EMPTY_FORM: UserCreateForm = {
  username: '',
  name: '',
  phone: '',
  role: '',
  dept: '',
  password: '',
}

const formRef = ref<FormInstance>()
const form = ref<UserCreateForm>({ ...EMPTY_FORM })
const rules: FormRules<UserCreateForm> = {
  username: [requiredText('请输入登录账号')],
  name: [requiredText('请输入姓名')],
  phone: [requiredText('请输入手机号'), mobileRule],
  role: [requiredSelect('请选择角色')],
  password: [requiredText('请输入初始密码'), { min: 6, message: '密码至少 6 位', trigger: 'blur' }],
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
  const payload: UserCreatePayload = {
    username: form.value.username.trim(),
    name: form.value.name.trim(),
    phone: form.value.phone.trim(),
    role: form.value.role,
    dept: form.value.dept.trim(),
    password: form.value.password,
  }
  await createUser(payload)
  ElMessage.success('用户已新增（演示）')
  emit('created')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="新增用户" width="520px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="登录账号" prop="username">
        <el-input v-model="form.username" placeholder="如 zhangsan" clearable />
      </el-form-item>
      <el-form-item label="姓名" prop="name">
        <el-input v-model="form.name" placeholder="请输入姓名" clearable />
      </el-form-item>
      <el-form-item label="手机号" prop="phone">
        <el-input v-model="form.phone" placeholder="请输入手机号" clearable />
      </el-form-item>
      <el-form-item label="角色" prop="role">
        <el-select v-model="form.role" class="user-create-dialog__field" placeholder="请选择角色">
          <el-option
            v-for="item in ROLE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="科室">
        <el-input v-model="form.dept" placeholder="如 急诊科（选填）" clearable />
      </el-form-item>
      <el-form-item label="初始密码" prop="password">
        <el-input v-model="form.password" type="password" show-password placeholder="至少 6 位" />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSubmit"> 创建 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.user-create-dialog__field {
  width: 100%;
}
</style>

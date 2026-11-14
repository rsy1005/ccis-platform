<!-- 模块 系统配置 · 新增角色弹窗 · RolePermissionView.vue 新增入口 · Props: modelValue -->
<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { RoleCreatePayload } from '@/shared/api/role-permission-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import { createRole } from '@/shared/api/role-permission-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const submitting = ref(false)
const form = reactive<RoleCreatePayload>({ code: '', name: '', description: '' })

/** 角色编码：大写字母开头，可含数字与下划线，2-32 位，创建后不可修改 */
function validateCode(_rule: unknown, value: string, callback: (error?: Error) => void) {
  if (!/^[A-Z][A-Z0-9_]{1,31}$/.test(value.trim())) {
    callback(new Error('大写字母开头，可含数字与下划线，2-32 位'))
    return
  }
  callback()
}

const rules: FormRules<RoleCreatePayload> = {
  code: [{ required: true, validator: validateCode, trigger: 'blur' }],
  name: [requiredText('请输入角色名称')],
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.code = ''
    form.name = ''
    form.description = ''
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
  submitting.value = true
  try {
    await createRole({ ...form })
    ElMessage.success(`角色「${form.name}」已创建，默认无权限，可在权限配置抽屉中分配`)
    emit('saved')
    visible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="新增角色" width="520px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="角色编码" prop="code">
        <el-input v-model="form.code" maxlength="32" clearable placeholder="如 EMERGENCY_LEAD" />
      </el-form-item>
      <el-form-item label="角色名称" prop="name">
        <el-input v-model="form.name" maxlength="20" clearable placeholder="2-20 字" />
      </el-form-item>
      <el-form-item label="角色职责">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="3"
          maxlength="200"
          show-word-limit
          placeholder="选填，最长 200 字"
        />
      </el-form-item>
    </el-form>
    <p class="role-create__hint">
      角色编码创建后不可修改；初始权限为空，创建后请通过「查看权限」分配权限点。
    </p>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">创建角色</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.role-create__hint {
  margin: 8px 0 0 88px;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}
</style>

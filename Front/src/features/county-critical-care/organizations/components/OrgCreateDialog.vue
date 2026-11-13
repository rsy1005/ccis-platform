<!-- 模块 协作机构 · 新增机构弹窗 · OrganizationsView.vue 筛选区入口 · Props: modelValue -->
<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { OrgCreatePayload } from '@/shared/api/organizations-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { ORG_LEVEL_OPTIONS } from '@/features/county-critical-care/organizations/constants/org-options'
import { createOrg } from '@/shared/api/organizations-api'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const EMPTY_FORM: OrgCreatePayload = {
  name: '',
  shortName: '',
  level: 'PRIMARY',
  location: '',
  address: '',
  contactName: '',
  contactPhone: '',
  bedCount: 0,
  description: '',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const submitting = ref(false)
const form = reactive<OrgCreatePayload>({ ...EMPTY_FORM })

const rules: FormRules<OrgCreatePayload> = {
  name: [requiredText('请输入机构名称')],
  shortName: [requiredText('请输入机构简称')],
  level: [requiredSelect('请选择机构级别')],
  location: [requiredText('请输入所在地区')],
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    Object.assign(form, EMPTY_FORM)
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
    await createOrg({ ...form })
    ElMessage.success(`机构「${form.shortName}」已创建，默认待核实（演示）`)
    emit('saved')
    visible.value = false
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="新增机构" width="640px" :close-on-click-modal="false">
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="96px"
      class="org-create-dialog"
    >
      <div class="org-create-dialog__grid">
        <el-form-item label="机构名称" prop="name">
          <el-input v-model="form.name" maxlength="40" clearable placeholder="机构全称" />
        </el-form-item>
        <el-form-item label="机构简称" prop="shortName">
          <el-input v-model="form.shortName" maxlength="20" clearable placeholder="列表展示名称" />
        </el-form-item>
        <el-form-item label="机构级别" prop="level">
          <el-select v-model="form.level" class="org-create-dialog__control">
            <el-option
              v-for="item in ORG_LEVEL_OPTIONS"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="所在地区" prop="location">
          <el-input v-model="form.location" maxlength="40" clearable placeholder="如 内江市 · 威远县" />
        </el-form-item>
        <el-form-item label="联系人">
          <el-input v-model="form.contactName" maxlength="20" clearable />
        </el-form-item>
        <el-form-item label="联系电话">
          <el-input v-model="form.contactPhone" maxlength="20" clearable />
        </el-form-item>
        <el-form-item label="开放床位">
          <el-input-number v-model="form.bedCount" :min="0" :max="9999" controls-position="right" />
        </el-form-item>
      </div>
      <el-form-item label="详细地址">
        <el-input v-model="form.address" maxlength="80" clearable />
      </el-form-item>
      <el-form-item label="机构说明">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="3"
          maxlength="200"
          show-word-limit
        />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">创建机构</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.org-create-dialog {
  padding-right: 8px;
}

.org-create-dialog__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 16px;
}

.org-create-dialog__control {
  width: 100%;
}
</style>

<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { OrgUpdatePayload } from '@/shared/api/organizations-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { ORG_LEVEL_OPTIONS } from '@/features/county-critical-care/organizations/constants/org-options'
import { fetchOrgDetail, updateOrg } from '@/shared/api/organizations-api'

const props = defineProps<{
  modelValue: boolean
  orgId: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const EMPTY_FORM: OrgUpdatePayload = {
  name: '',
  shortName: '',
  level: 'PRIMARY',
  location: '',
  address: '',
  contactName: '',
  contactPhone: '',
  bedCount: 0,
  description: '',
  online: true,
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const loading = ref(false)
const submitting = ref(false)
const form = reactive<OrgUpdatePayload>({ ...EMPTY_FORM })

const rules: FormRules<OrgUpdatePayload> = {
  name: [requiredText('请输入机构名称')],
  shortName: [requiredText('请输入机构简称')],
  level: [requiredSelect('请选择机构级别')],
  location: [requiredText('请输入所在地区')],
}

watch(
  () => props.modelValue,
  async (opened) => {
    if (!opened) {
      return
    }
    Object.assign(form, EMPTY_FORM)
    void nextTick(() => formRef.value?.clearValidate())
    loading.value = true
    try {
      const detail = await fetchOrgDetail(props.orgId)
      Object.assign(form, {
        name: detail.name,
        shortName: detail.shortName,
        level: detail.level,
        location: detail.location,
        address: detail.address,
        contactName: detail.contactName,
        contactPhone: detail.contactPhone,
        bedCount: detail.bedCount,
        description: detail.description,
        online: detail.online,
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
    await updateOrg(props.orgId, { ...form })
    ElMessage.success('机构信息已保存（演示）')
    emit('saved')
    visible.value = false
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="修改机构" width="640px" :close-on-click-modal="false">
    <el-form
      ref="formRef"
      v-loading="loading"
      :model="form"
      :rules="rules"
      label-width="96px"
      class="org-edit-dialog"
    >
      <div class="org-edit-dialog__grid">
        <el-form-item label="机构名称" prop="name">
          <el-input v-model="form.name" maxlength="40" clearable />
        </el-form-item>
        <el-form-item label="机构简称" prop="shortName">
          <el-input v-model="form.shortName" maxlength="20" clearable />
        </el-form-item>
        <el-form-item label="机构级别" prop="level">
          <el-select v-model="form.level" class="org-edit-dialog__control">
            <el-option
              v-for="item in ORG_LEVEL_OPTIONS"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="所在地区" prop="location">
          <el-input v-model="form.location" maxlength="40" clearable />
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
        <el-form-item label="在线状态">
          <el-switch v-model="form.online" active-text="在线" inactive-text="离线" />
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
      <el-button type="primary" :loading="submitting" @click="handleSubmit">保存修改</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.org-edit-dialog {
  padding-right: 8px;
}

.org-edit-dialog__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 16px;
}

.org-edit-dialog__control {
  width: 100%;
}
</style>

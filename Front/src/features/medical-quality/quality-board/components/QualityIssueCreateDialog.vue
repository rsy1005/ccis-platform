<!-- 子组件 质控看板新增整改问题弹窗 · QualityBoardView.vue 调用 · 表单校验通过后经 quality-board-api 创建整改问题 -->
<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { QualityIssueCreatePayload, QualityIssueDetail } from '../types/quality-board'
import { ElMessage } from 'element-plus'
import { reactive, ref, watch } from 'vue'
import { createQualityIssue } from '@/shared/api/quality-board-api'
import { formatDate } from '@/utils/format-date'
import { QUALITY_LEVEL_OPTIONS, QUALITY_SOURCE_OPTIONS } from '../constants/quality-board-theme'

const emit = defineEmits<{
  created: [issue: QualityIssueDetail]
}>()

const visible = defineModel<boolean>({ required: true })

const formRef = ref<FormInstance>()
const submitting = ref(false)

function defaultDueAt() {
  const date = new Date()
  date.setDate(date.getDate() + 7)
  date.setHours(17, 0, 0, 0)
  return formatDate(date)
}

function createForm(): QualityIssueCreatePayload {
  return {
    title: '',
    description: '',
    source: 'rule-warning',
    level: 'general',
    owner: '',
    department: '',
    dueAt: defaultDueAt(),
  }
}

const form = reactive<QualityIssueCreatePayload>(createForm())

const rules: FormRules<QualityIssueCreatePayload> = {
  title: [{ required: true, message: '请输入问题标题', trigger: 'blur' }],
  description: [{ required: true, message: '请输入问题描述', trigger: 'blur' }],
  owner: [{ required: true, message: '请输入责任人', trigger: 'blur' }],
  department: [{ required: true, message: '请输入所属科室', trigger: 'blur' }],
  dueAt: [{ required: true, message: '请选择整改截止时间', trigger: 'change' }],
}

/** 每次打开都重置为初始值，避免残留上一次输入 */
watch(visible, (open) => {
  if (open) {
    Object.assign(form, createForm())
    formRef.value?.clearValidate()
  }
})

async function submit() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  submitting.value = true
  try {
    const detail = await createQualityIssue({ ...form })
    ElMessage.success('整改问题已创建')
    visible.value = false
    emit('created', detail)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '创建失败')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="新增整改问题" width="640px">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="110px">
      <el-form-item label="问题标题" prop="title">
        <el-input v-model="form.title" maxlength="80" placeholder="简要描述发现的问题" />
      </el-form-item>

      <el-form-item label="问题描述" prop="description">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="3"
          maxlength="300"
          show-word-limit
          placeholder="补充发现问题的时间、位置与具体表现"
        />
      </el-form-item>

      <div class="form-row">
        <el-form-item label="问题来源" prop="source">
          <el-select v-model="form.source">
            <el-option
              v-for="item in QUALITY_SOURCE_OPTIONS"
              :key="item.value"
              :value="item.value"
              :label="item.label"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="问题级别" prop="level">
          <el-select v-model="form.level">
            <el-option
              v-for="item in QUALITY_LEVEL_OPTIONS"
              :key="item.value"
              :value="item.value"
              :label="item.label"
            />
          </el-select>
        </el-form-item>
      </div>

      <div class="form-row">
        <el-form-item label="责任人" prop="owner">
          <el-input v-model="form.owner" placeholder="如 张三" />
        </el-form-item>

        <el-form-item label="所属科室" prop="department">
          <el-input v-model="form.department" placeholder="如 成安县人民医院 · 急诊科" />
        </el-form-item>
      </div>

      <el-form-item label="整改截止" prop="dueAt">
        <el-date-picker
          v-model="form.dueAt"
          type="datetime"
          value-format="YYYY-MM-DD HH:mm:ss"
          format="YYYY-MM-DD HH:mm"
          placeholder="选择整改截止时间"
        />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="submit">提交新建</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.form-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 14px;
}

.form-row :deep(.el-select),
.form-row :deep(.el-input) {
  width: 100%;
}

:deep(.el-date-editor.el-input) {
  width: 100%;
}
</style>

<!-- 通用组件 增加床位弹窗 · 输入床位编号 + 选择所属科室 · 确认后演示提示并关闭；正式创建由父级监听 confirm 处理 -->
<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { fetchBedList } from '@/shared/api/bed-overview-api'

const props = defineProps<{
  modelValue: boolean
  /** 本院医院名，科室选项仅取本院床位数据 */
  hospital: string
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
  (e: 'confirm', payload: { bedNo: string; deptName: string }): void
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const deptOptions = ref<string[]>([])
const deptLoading = ref(false)
const form = reactive<{ bedNo: string; deptName: string }>({ bedNo: '', deptName: '' })

const rules: FormRules = {
  bedNo: [requiredText('请输入床位编号')],
  deptName: [requiredSelect('请选择科室')],
}

onMounted(() => {
  void loadDepts()
})

/** 科室选项取自本院床位数据去重；接口就绪后改为科室树 / 科室列表接口。 */
async function loadDepts() {
  if (deptOptions.value.length > 0) {
    return
  }
  deptLoading.value = true
  try {
    const page = await fetchBedList({
      pageNum: 1,
      pageSize: 200,
      hospital: props.hospital,
      deptType: '',
      status: '',
      keyword: '',
    })
    const names = new Set<string>()
    for (const bed of page.list) {
      names.add(bed.deptName)
    }
    deptOptions.value = [...names]
  } finally {
    deptLoading.value = false
  }
}

/** 每次打开弹窗重置表单，避免残留上次输入。 */
function resetForm() {
  form.bedNo = ''
  form.deptName = ''
}

async function handleConfirm() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  emit('confirm', { bedNo: form.bedNo.trim(), deptName: form.deptName })
  ElMessage.success(`床位「${form.bedNo.trim()}」已登记到「${form.deptName}」（演示）`)
  visible.value = false
}
</script>

<template>
  <el-dialog
    v-model="visible"
    title="增加床位"
    width="420px"
    destroy-on-close
    @open="resetForm"
  >
    <el-form ref="formRef" :model="form" :rules="rules" label-width="90px">
      <el-form-item label="床位编号" prop="bedNo">
        <el-input v-model="form.bedNo" placeholder="请输入床位编号，如 12床" clearable />
      </el-form-item>
      <el-form-item label="所属科室" prop="deptName">
        <el-select
          v-model="form.deptName"
          v-loading="deptLoading"
          placeholder="请选择科室"
          filterable
          style="width: 100%"
        >
          <el-option v-for="name in deptOptions" :key="name" :label="name" :value="name" />
        </el-select>
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" @click="handleConfirm">确认增加</el-button>
    </template>
  </el-dialog>
</template>

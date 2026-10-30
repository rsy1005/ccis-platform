<script setup lang="ts">
import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'
import type { ImportPatientRow } from '@/shared/api/handover-api'
import { ElMessage } from 'element-plus'
import { ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { useUpload } from '@/composables/useUpload'
import { importPatients } from '@/shared/api/handover-api'

const props = defineProps<{
  unit: HandoverUnit
}>()

const emit = defineEmits<{
  imported: [result: { imported: number; errors: string[] }]
}>()

const visible = defineModel<boolean>({ required: true })

const SAMPLE_TEXT = [
  '姓名,性别,年龄,床号,登记号,主诉',
  '赵某某,男,55,抢09床,004529123,胸痛待查',
  '钱某某,女,43,抢10床,004529124,腹痛待查',
  '孙某某,男,62,抢11床,004529125,呼吸困难',
].join('\n')

const { label: unitLabel } = useDict('handover_unit')
const { uploading } = useUpload()

const tableText = ref(SAMPLE_TEXT)
const fileInputRef = ref<HTMLInputElement>()
const submitting = ref(false)
const result = ref<{ imported: number; errors: string[] } | null>(null)

watch(visible, (open) => {
  if (open) {
    tableText.value = SAMPLE_TEXT
    result.value = null
  }
})

function pickFile() {
  fileInputRef.value?.click()
}

async function readFile(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) {
    return
  }
  uploading.value = true
  try {
    tableText.value = await file.text()
    ElMessage.success(`已读取文件：${file.name}`)
  } catch {
    ElMessage.error('文件读取失败，请检查文件格式')
  } finally {
    uploading.value = false
    input.value = ''
  }
}

function parseRows(): ImportPatientRow[] {
  return tableText.value
    .split('\n')
    .map((line) => line.trim())
    .filter((line) => line.length > 0 && !line.startsWith('姓名'))
    .map((line) => {
      const cells = line.split(/[,，\t]/).map((cell) => cell.trim())
      return {
        name: cells[0] ?? '',
        gender: cells[1] === '女' ? ('female' as const) : ('male' as const),
        age: Number(cells[2]) || 0,
        bedNo: cells[3] ?? '',
        regNo: cells[4] ?? '',
        chiefComplaint: cells[5] ?? '',
      }
    })
}

async function submit() {
  const rows = parseRows()
  if (!rows.length) {
    ElMessage.warning('请先粘贴或导入患者数据')
    return
  }
  submitting.value = true
  try {
    result.value = await importPatients(rows, props.unit)
    if (result.value.errors.length) {
      ElMessage.warning(
        `导入完成：成功 ${result.value.imported} 条，异常 ${result.value.errors.length} 条`,
      )
    } else {
      ElMessage.success(`已导入 ${result.value.imported} 位患者`)
    }
    emit('imported', result.value)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '导入失败')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="导入患者" width="640px">
    <p class="import__tip">
      导入至 {{ unitLabel(props.unit) }}。支持粘贴表格文本或选择 CSV / TXT 文件，列顺序为：姓名,
      性别, 年龄, 床号, 登记号, 主诉。
    </p>

    <div class="import__toolbar">
      <el-button size="small" :loading="uploading" @click="pickFile">选择文件</el-button>
      <input
        ref="fileInputRef"
        class="import__file"
        type="file"
        accept=".csv,.txt"
        @change="readFile"
      />
    </div>

    <el-input
      v-model="tableText"
      type="textarea"
      :rows="8"
      placeholder="姓名,性别,年龄,床号,登记号,主诉"
    />

    <div v-if="result" class="import__result">
      <p class="import__result-line">
        成功导入 <strong>{{ result.imported }}</strong> 条，异常 {{ result.errors.length }} 条
      </p>
      <ul v-if="result.errors.length" class="import__errors">
        <li v-for="(error, index) in result.errors" :key="index">{{ error }}</li>
      </ul>
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
      <el-button type="primary" :loading="submitting" @click="submit"> 确认导入 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.import__tip {
  margin: 0 0 var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.import__toolbar {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
}

.import__file {
  display: none;
}

.import__result {
  padding: var(--spacing-sm) 12px;
  margin-top: var(--spacing-sm);
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.import__result-line {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--color-text);
}

.import__errors {
  padding-left: 18px;
  margin: var(--spacing-xs) 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-danger);
}
</style>

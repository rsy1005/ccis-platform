<script setup lang="ts">
import type {
  ConsultationListItem,
  ConsultationMaterial,
  ConsultationMaterialForm,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { MATERIAL_CATEGORY_OPTIONS } from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import {
  mockAddMaterial,
  mockConsultationMaterials,
  mockDeleteMaterial,
} from '@/mocks/remote-consultation-mock'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  consultation: ConsultationRequest | ConsultationListItem | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const loading = ref(false)
const adding = ref(false)
const submitting = ref(false)
const deletingId = ref<number | null>(null)
const materials = ref<ConsultationMaterial[]>([])
const draft = ref<ConsultationMaterialForm>({ fileName: '', category: '病历文书', fileSize: 0 })

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const genderText = computed(() => (props.consultation?.gender === 'female' ? '女' : '男'))

watch(
  () => props.modelValue,
  (opened) => {
    if (opened) {
      adding.value = false
      draft.value = { fileName: '', category: '病历文书', fileSize: 0 }
      void load()
    }
  },
)

async function load() {
  const consultation = props.consultation
  if (!consultation) {
    materials.value = []
    return
  }
  loading.value = true
  try {
    materials.value = await mockConsultationMaterials(Number(consultation.id))
  } finally {
    loading.value = false
  }
}

function fileSizeText(size: number) {
  if (size < 1024) {
    return `${size} B`
  }
  if (size < 1024 * 1024) {
    return `${(size / 1024).toFixed(1)} KB`
  }
  return `${(size / 1024 / 1024).toFixed(1)} MB`
}

function dateTimeText(value: string) {
  return formatDate(value, 'YYYY-MM-DD HH:mm')
}

function handleUploadDemo() {
  ElMessage.info('演示阶段：文件预览接口暂未接入')
}

async function handleAdd() {
  if (!props.consultation || submitting.value) {
    return
  }
  submitting.value = true
  try {
    await mockAddMaterial(Number(props.consultation.id), { ...draft.value, fileSize: 860_000 })
    adding.value = false
    draft.value = { fileName: '', category: '病历文书', fileSize: 0 }
    ElMessage.success('素材已添加')
    await load()
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}

async function handleDelete(row: ConsultationMaterial) {
  if (!props.consultation || deletingId.value !== null) {
    return
  }
  try {
    await ElMessageBox.confirm(`确认删除素材「${row.fileName}」？`, '删除素材', {
      confirmButtonText: '删除',
      cancelButtonText: '取消',
      type: 'warning',
    })
  } catch {
    return
  }
  deletingId.value = row.id
  try {
    await mockDeleteMaterial(Number(props.consultation.id), row.id)
    ElMessage.success('素材已删除')
    await load()
  } catch (error) {
    showActionError(error)
  } finally {
    deletingId.value = null
  }
}
</script>

<template>
  <el-drawer v-model="visible" title="会诊资料" size="640px">
    <div v-loading="loading" class="material-drawer">
      <header class="material-drawer__head">
        <div>
          <h3 class="material-drawer__name">
            {{ consultation?.patientName || '—' }}
            <span class="material-drawer__gender">{{ genderText }}</span>
          </h3>
          <p class="material-drawer__meta">
            {{ (consultation as any)?.organizationName ?? (consultation as any)?.applicantOrgName ?? '—' }} /
            {{ (consultation as any)?.departmentName ?? (consultation as any)?.targetDeptName ?? '—' }} ·
            主诉：{{ (consultation as any)?.chiefComplaint ?? (consultation as any)?.title ?? '—' }}
          </p>
        </div>
        <el-tag type="info" size="small" effect="plain">
          {{ (consultation as any)?.consultationNo ?? (consultation as any)?.consultNo ?? '—' }}
        </el-tag>
      </header>

      <section class="material-block">
        <header class="material-block__head">
          <h4 class="material-block__title">病历资料</h4>
          <el-button size="small" plain @click="adding = !adding">
            {{ adding ? '收起' : '新增素材' }}
          </el-button>
        </header>

        <div v-if="adding" class="material-add">
          <el-input v-model="draft.fileName" placeholder="素材名称，如 复查心电图.jpg" clearable />
          <el-select v-model="draft.category" class="material-add__category">
            <el-option
              v-for="item in MATERIAL_CATEGORY_OPTIONS"
              :key="item"
              :label="item"
              :value="item"
            />
          </el-select>
          <el-button type="primary" :loading="submitting" @click="handleAdd">添加</el-button>
        </div>

        <el-table :data="materials" row-key="id" size="small" border empty-text="暂无会诊素材">
          <el-table-column prop="fileName" label="文件名" min-width="180" show-overflow-tooltip />
          <el-table-column prop="category" label="分类" width="92" align="center" />
          <el-table-column prop="fileType" label="类型" width="72" align="center" />
          <el-table-column label="大小" width="88" align="right">
            <template #default="{ row }">{{ fileSizeText(row.fileSize) }}</template>
          </el-table-column>
          <el-table-column prop="uploadedBy" label="上传人" width="92" />
          <el-table-column label="上传时间" width="140">
            <template #default="{ row }">{{ dateTimeText(row.uploadedAt) }}</template>
          </el-table-column>
          <el-table-column label="操作" width="96" align="center">
            <template #default="{ row }">
              <el-button link type="primary" @click="handleUploadDemo">预览</el-button>
              <el-button
                link
                type="danger"
                :loading="deletingId === row.id"
                @click="handleDelete(row)"
              >
                删除
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </section>
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-drawer>
</template>

<style scoped lang="scss">
.material-drawer {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xl);
  min-height: 200px;
}

.material-drawer__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-lg);
  border-bottom: 1px solid var(--color-border);
}

.material-drawer__name {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.material-drawer__gender {
  margin-left: 6px;
  font-size: var(--font-size-base);
  font-weight: 500;
  color: var(--color-text-secondary);
}

.material-drawer__meta {
  margin: 6px 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.material-block {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.material-block__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
}

.material-block__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.material-add {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  padding: var(--spacing-md);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
}

.material-add__category {
  width: 140px;
}
</style>

<script setup lang="ts">
import type { FormInstance, FormRules, UploadFile } from 'element-plus'
import type {
  VideoManageCategory,
  VideoManageItem,
  VideoManagePayload,
  VideoUploadLimits,
} from '@/shared/api/video-manage-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import { VIDEO_CATEGORY_OPTIONS } from '@/features/system-config/video-management/constants/video-category'
import {
  createVideo,
  fetchVideoUploadLimits,
  updateVideo,
  uploadVideoFile,
} from '@/shared/api/video-manage-api'

interface VideoForm {
  title: string
  category: VideoManageCategory
  description: string
  source: string
}

const props = defineProps<{
  modelValue: boolean
  item: VideoManageItem | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const EMPTY_FORM: VideoForm = {
  title: '',
  category: 'EMERGENCY_RESCUE',
  description: '',
  source: '',
}

const formRef = ref<FormInstance>()
const form = ref<VideoForm>({ ...EMPTY_FORM })
const rules: FormRules<VideoForm> = {
  title: [requiredText('请输入视频标题')],
}
const limits = ref<VideoUploadLimits | null>(null)
const file = ref<UploadFile | null>(null)
const submitting = ref(false)

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isEdit = computed(() => props.item !== null)

const limitsText = computed(() => `单文件不超过 ${limits.value?.videoMaxSizeMb ?? 200}MB`)

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    const item = props.item
    form.value = item
      ? {
          title: item.title,
          category: item.category,
          description: item.description,
          source: item.source,
        }
      : { ...EMPTY_FORM }
    file.value = null
    void nextTick(() => formRef.value?.clearValidate())
  },
)

onMounted(() => {
  void loadLimits()
})

async function loadLimits() {
  limits.value = await fetchVideoUploadLimits()
}

function handleFileChange(uploadFile: UploadFile) {
  file.value = uploadFile
}

function handleRemove() {
  file.value = null
}

async function handleSubmit() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const rawFile = file.value?.raw
  if (!isEdit.value && !rawFile) {
    ElMessage.warning('请选择视频文件')
    return
  }
  submitting.value = true
  try {
    const payload: VideoManagePayload = {
      title: form.value.title.trim(),
      category: form.value.category,
      description: form.value.description.trim(),
      source: form.value.source.trim(),
    }
    if (isEdit.value && props.item) {
      await updateVideo(props.item.id, payload)
    } else if (rawFile) {
      const url = await uploadVideoFile(rawFile)
      await createVideo(payload, url)
    }
    ElMessage.success(isEdit.value ? '视频已更新（演示）' : '视频已上传（演示）')
    emit('saved')
    visible.value = false
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog
    v-model="visible"
    :title="isEdit ? '编辑视频' : '上传视频'"
    width="520px"
    :close-on-click-modal="false"
  >
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="标题" prop="title">
        <el-input v-model="form.title" placeholder="请输入视频标题" clearable />
      </el-form-item>
      <el-form-item label="分类">
        <el-select v-model="form.category" class="video-manage-dialog__field">
          <el-option
            v-for="option in VIDEO_CATEGORY_OPTIONS"
            :key="option.value"
            :label="option.label"
            :value="option.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="简介">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="3"
          placeholder="视频简介（选填）"
        />
      </el-form-item>
      <el-form-item label="来源">
        <el-input v-model="form.source" placeholder="如 华西医院急诊科" clearable />
      </el-form-item>
      <el-form-item v-if="!isEdit" label="视频文件" required>
        <div class="video-manage-dialog__upload">
          <el-upload
            :auto-upload="false"
            :limit="1"
            accept="video/mp4,video/quicktime"
            :on-change="handleFileChange"
            :on-remove="handleRemove"
          >
            <el-button>选择文件</el-button>
          </el-upload>
          <span class="video-manage-dialog__limit">{{ limitsText }}</span>
        </div>
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">
        {{ isEdit ? '保存' : '上传' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.video-manage-dialog__field {
  width: 100%;
}

.video-manage-dialog__upload {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
}

.video-manage-dialog__limit {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>

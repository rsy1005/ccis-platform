<script setup lang="ts">
import type { UploadFile } from 'element-plus'
import { Plus } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  finished: []
}>()

const MAX_FILE_SIZE_MB = 10
const MAX_FILE_SIZE = MAX_FILE_SIZE_MB * 1024 * 1024

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const previewUrl = ref('')
const fileName = ref('')
let objectUrl: string | null = null

watch(
  () => props.modelValue,
  (open) => {
    if (!open) {
      reset()
    }
  },
)

onBeforeUnmount(reset)

/** 释放本地缩略图地址，避免文件句柄长期占用。 */
function reset() {
  if (objectUrl) {
    URL.revokeObjectURL(objectUrl)
    objectUrl = null
  }
  previewUrl.value = ''
  fileName.value = ''
}

function handleFileChange(uploadFile: UploadFile) {
  const raw = uploadFile.raw
  if (!raw) {
    return
  }
  if (!raw.type.startsWith('image/')) {
    ElMessage.warning('请选择图片格式的证件照')
    return
  }
  if (raw.size > MAX_FILE_SIZE) {
    ElMessage.warning(`证件照不能超过 ${MAX_FILE_SIZE_MB}MB`)
    return
  }
  reset()
  objectUrl = URL.createObjectURL(raw)
  previewUrl.value = objectUrl
  fileName.value = raw.name
}

function startRecognize() {
  if (!previewUrl.value) {
    ElMessage.warning('请先选择证件照')
    return
  }
  emit('finished')
}
</script>

<template>
  <el-dialog v-model="visible" title="证件识别" width="440px" :close-on-click-modal="false">
    <div class="id-scan">
      <el-upload
        class="id-scan__upload"
        :auto-upload="false"
        :show-file-list="false"
        accept="image/*"
        :on-change="handleFileChange"
      >
        <div class="id-scan__viewer" :class="{ 'has-image': previewUrl }">
          <div
            v-if="previewUrl"
            class="id-scan__thumb"
            role="img"
            aria-label="证件照缩略图"
            :style="{ backgroundImage: `url(${previewUrl})` }"
          />
          <div v-else class="id-scan__placeholder">
            <el-icon class="id-scan__icon"><Plus /></el-icon>
            <span>点击选择证件照</span>
          </div>
        </div>
      </el-upload>
      <p v-if="fileName" class="id-scan__file">{{ fileName }}</p>
      <p class="id-scan__hint">
        支持 JPG、PNG，单张不超过 {{ MAX_FILE_SIZE_MB }}MB；识别后仅回填姓名、性别与年龄。
      </p>
    </div>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :disabled="!previewUrl" @click="startRecognize">
        开始识别
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.id-scan__upload {
  display: block;
  width: 100%;
}

.id-scan__viewer {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 220px;
  overflow: hidden;
  background: #0f172a;
  border: 1px dashed #475569;
  border-radius: var(--border-radius-lg);
  cursor: pointer;
  transition: border-color 0.2s;

  &:hover {
    border-color: #26d7ff;
  }
}

.id-scan__thumb {
  width: 70%;
  height: 80%;
  background-position: center;
  background-repeat: no-repeat;
  background-size: contain;
  border-radius: 6px;
}

.id-scan__placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  font-size: var(--font-size-sm);
  color: #94a3b8;
}

.id-scan__icon {
  font-size: 28px;
}

.id-scan__file {
  margin: var(--spacing-sm) 0 0;
  font-size: var(--font-size-sm);
  color: var(--color-text);
  text-align: center;
  word-break: break-all;
}

.id-scan__hint {
  margin: 6px 0 0;
  font-size: var(--font-size-xs);
  text-align: center;
  color: var(--color-text-secondary);
}
</style>

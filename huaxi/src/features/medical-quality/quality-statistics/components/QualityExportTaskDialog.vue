<script setup lang="ts">
import type { QualityExportTask } from '../types/quality-statistics'
import { CircleCheckFilled, Loading } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed } from 'vue'

interface Props {
  modelValue: boolean
  task: QualityExportTask | null
  creating?: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const running = computed(() => props.creating || props.task?.status === 'running')

async function copyDownloadUrl() {
  const url = props.task?.downloadUrl
  if (!url) {
    return
  }
  try {
    await navigator.clipboard.writeText(url)
    ElMessage.success('下载地址已复制')
  } catch {
    ElMessage.error('复制失败，请手动选择下载地址')
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="导出任务" width="460px">
    <div v-if="creating" class="export-loading">
      <el-icon class="export-loading__icon"><Loading /></el-icon>
      <span>正在创建导出任务</span>
    </div>

    <template v-else-if="task">
      <el-descriptions :column="1" border>
        <el-descriptions-item label="报表名称">{{ task.name }}</el-descriptions-item>
        <el-descriptions-item label="导出格式">{{ task.format }}</el-descriptions-item>
        <el-descriptions-item label="任务编号">{{ task.taskId }}</el-descriptions-item>
        <el-descriptions-item label="文件名">{{ task.fileName }}</el-descriptions-item>
        <el-descriptions-item label="创建时间">{{ task.createdAt }}</el-descriptions-item>
        <el-descriptions-item v-if="task.downloadUrl" label="下载地址">
          <div class="export-url">
            <span class="export-url__text">{{ task.downloadUrl }}</span>
            <el-button link type="primary" @click="copyDownloadUrl">复制</el-button>
          </div>
        </el-descriptions-item>
      </el-descriptions>

      <div class="export-progress">
        <div class="export-progress__head">
          <span>任务进度</span>
          <span class="export-progress__value">{{ task.progress }}%</span>
        </div>
        <el-progress
          :percentage="task.progress"
          :status="task.status === 'completed' ? 'success' : undefined"
          :stroke-width="10"
        />
        <p class="export-progress__status">
          <template v-if="task.status === 'completed'">
            <el-icon class="export-progress__done"><CircleCheckFilled /></el-icon>
            导出完成，下载地址已生成
          </template>
          <template v-else>服务端正在生成文件，请稍候</template>
        </p>
      </div>
    </template>

    <template #footer>
      <el-button @click="visible = false">{{ running ? '后台继续' : '关闭' }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.export-loading {
  display: flex;
  gap: 10px;
  align-items: center;
  justify-content: center;
  padding: 28px 0;
  color: var(--color-text-secondary);
}

.export-loading__icon {
  color: var(--color-primary);
  animation: spin 1.2s linear infinite;
}

.export-progress {
  margin-top: 16px;
}

.export-progress__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.export-progress__value {
  color: var(--color-text);
  font-variant-numeric: tabular-nums;
}

.export-progress__status {
  display: flex;
  gap: 4px;
  align-items: center;
  margin: 10px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.export-progress__done {
  color: var(--color-success);
}

.export-url {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
}

.export-url__text {
  min-width: 0;
  color: var(--color-text-secondary);
  font-family: var(--font-family-mono, monospace);
  font-size: 11px;
  word-break: break-all;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>

<!-- 子组件 质控看板整改问题详情弹窗 · QualityBoardView.vue 调用 · 打开时经 quality-board-api 拉取详情并执行整改动作 -->
<script setup lang="ts">
import type { QualityActionKey, QualityIssueDetail } from '../types/quality-board'
import { ElMessage } from 'element-plus'
import { ref, watch } from 'vue'
import {
  executeQualityIssueAction,
  fetchQualityIssueDetail,
} from '@/shared/api/quality-board-api'
import {
  QUALITY_ACTION_LABELS,
  QUALITY_LEVEL_LABELS,
  QUALITY_LEVEL_TONES,
  QUALITY_SOURCE_LABELS,
  QUALITY_STATUS_LABELS,
  QUALITY_STATUS_TONES,
} from '../constants/quality-board-theme'

interface Props {
  /** 整改问题编号，打开弹窗时由页面传入 */
  issueId: string
}

const props = defineProps<Props>()

const emit = defineEmits<{
  changed: []
  messages: []
  reports: []
}>()

const visible = defineModel<boolean>({ required: true })

const detail = ref<QualityIssueDetail | null>(null)
const loading = ref(false)
const actionLoading = ref<QualityActionKey | ''>('')

/** 打开弹窗时重新请求详情，列表行不携带问题描述 */
watch(visible, (open) => {
  if (open && props.issueId) {
    void loadDetail(props.issueId)
  }
})

async function loadDetail(id: string) {
  loading.value = true
  detail.value = null
  try {
    detail.value = await fetchQualityIssueDetail(id)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '加载详情失败')
  } finally {
    loading.value = false
  }
}

async function handleAction(action: QualityActionKey) {
  if (!detail.value) {
    return
  }
  actionLoading.value = action
  try {
    const result = await executeQualityIssueAction(detail.value.id, action)
    detail.value = await fetchQualityIssueDetail(result.id)
    ElMessage.success(`${result.actionLabel}成功`)
    emit('changed')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '操作失败')
  } finally {
    actionLoading.value = ''
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="整改任务详情" width="680px">
    <div v-loading="loading" class="detail-body">
      <template v-if="detail">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="整改编号">{{ detail.id }}</el-descriptions-item>
          <el-descriptions-item label="来源">
            {{ QUALITY_SOURCE_LABELS[detail.source] }}
          </el-descriptions-item>
          <el-descriptions-item label="级别">
            <span class="q-tag" :class="QUALITY_LEVEL_TONES[detail.level]">
              {{ QUALITY_LEVEL_LABELS[detail.level] }}
            </span>
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <span class="q-tag" :class="QUALITY_STATUS_TONES[detail.status]">
              {{ QUALITY_STATUS_LABELS[detail.status] }}
            </span>
          </el-descriptions-item>
          <el-descriptions-item label="责任人">{{ detail.owner }}</el-descriptions-item>
          <el-descriptions-item label="所属科室">{{ detail.department }}</el-descriptions-item>
          <el-descriptions-item label="发现时间">{{ detail.foundAt }}</el-descriptions-item>
          <el-descriptions-item label="截止时间">
            <span class="detail-due">
              {{ detail.dueAt }}
              <span v-if="detail.overdue" class="overdue-tag">已逾期</span>
            </span>
          </el-descriptions-item>
        </el-descriptions>

        <div class="detail-problem">
          <p class="detail-problem__title">{{ detail.title }}</p>
          <p class="detail-problem__desc">{{ detail.description }}</p>
        </div>

        <div class="detail-timeline">
          <p class="detail-timeline__title">处理记录</p>
          <el-timeline>
            <el-timeline-item
              v-for="(item, index) in detail.timeline"
              :key="`${item.time}-${index}`"
              :timestamp="item.time"
              :type="item.tone === 'default' ? 'primary' : item.tone"
              placement="top"
            >
              {{ item.text }}
            </el-timeline-item>
          </el-timeline>
        </div>
      </template>
    </div>

    <template #footer>
      <div class="detail-footer">
        <div class="detail-footer__actions">
          <el-button
            v-for="action in detail?.actions ?? []"
            :key="action"
            :type="action === 'close' ? 'success' : 'primary'"
            :loading="actionLoading === action"
            @click="handleAction(action)"
          >
            {{ QUALITY_ACTION_LABELS[action] }}
          </el-button>
        </div>
        <div class="detail-footer__links">
          <el-button
            v-if="detail?.source === 'rule-warning'"
            type="primary"
            link
            @click="emit('messages')"
          >
            查看相关消息
          </el-button>
          <el-button
            v-if="detail?.source === 'rule-warning'"
            type="primary"
            link
            @click="emit('reports')"
          >
            查看业务统计
          </el-button>
          <el-button @click="visible = false">关闭</el-button>
        </div>
      </div>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.detail-body {
  min-height: 120px;
}

.q-tag {
  display: inline-block;
  padding: 1px 8px;
  font-size: 11px;
  line-height: 1.6;
  white-space: nowrap;
  border-radius: 4px;
}

.q-tag.is-danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.q-tag.is-warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.q-tag.is-info {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.q-tag.is-review {
  color: var(--chart-4);
  background: color-mix(in srgb, var(--chart-4) 12%, transparent);
}

.q-tag.is-success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.detail-due {
  display: inline-flex;
  gap: 8px;
  align-items: center;
}

.overdue-tag {
  padding: 1px 6px;
  color: var(--color-danger);
  font-size: 11px;
  background: var(--color-danger-bg);
  border-radius: 4px;
}

.detail-problem {
  margin-top: 16px;
  padding: 12px 14px;
  background: var(--color-bg-muted);
  border-radius: 6px;
}

.detail-problem__title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.detail-problem__desc {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}

.detail-timeline {
  margin-top: 16px;
}

.detail-timeline__title {
  margin: 0 0 10px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  font-weight: 600;
}

.detail-timeline :deep(.el-timeline) {
  padding-left: 2px;
  margin: 0;
}

.detail-timeline :deep(.el-timeline-item__timestamp) {
  font-size: 11px;
}

.detail-footer {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}

.detail-footer__actions {
  display: flex;
  gap: 8px;
}

.detail-footer__links {
  display: flex;
  gap: 4px;
  align-items: center;
}
</style>

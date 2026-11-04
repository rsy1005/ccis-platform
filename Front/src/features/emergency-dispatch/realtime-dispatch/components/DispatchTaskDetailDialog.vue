<script setup lang="ts">
import type {
  DispatchTaskDetail,
  DispatchTaskNodeCode,
  PushCase120,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed, ref, watch } from 'vue'
import { mockFetch120Case } from '@/mocks/realtime-dispatch-mock'
import { fetchDispatchTaskDetail } from '@/shared/api/dispatch-task-api'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  taskId: string | number | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

/** 任务节点编码对应的中文名（ems_dispatch_node.node）。 */
const NODE_LABEL: Record<DispatchTaskNodeCode, string> = {
  ACCEPT: '接警',
  DISPATCH: '出车',
  ARRIVE_SCENE: '到场',
  START_TRANSPORT: '开始转运',
  ARRIVE_HOSPITAL: '到院',
  COMPLETE: '任务完成',
}

const SOURCE_LABEL = {
  EXT_120: '120 自动推送',
  MANUAL: '手动补录',
} as const

const SYNC_LABEL = {
  OK: '同步正常',
  STALE: '同步过期',
  FAILED: '同步失败',
  NONE: '未同步',
} as const

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const detail = ref<DispatchTaskDetail | null>(null)
const loading = ref(false)
const loadFailed = ref(false)
const caseData = ref<PushCase120 | null>(null)
const caseLoading = ref(false)

const crewText = computed(() => {
  if (!detail.value || detail.value.crew.length === 0) {
    return '—'
  }
  return detail.value.crew
    .map((member) => (member.role ? `${member.name}（${member.role}）` : member.name))
    .join(' / ')
})

const caseComplaint = computed(() => caseData.value?.chiefComplaint ?? '')

watch(
  () => [props.modelValue, props.taskId] as const,
  ([opened]) => {
    if (!opened) {
      return
    }
    detail.value = null
    caseData.value = null
    loadFailed.value = false
    if (props.taskId !== null) {
      void loadDetail()
    }
  },
)

async function loadDetail() {
  if (props.taskId === null) {
    return
  }
  loading.value = true
  try {
    const data = await fetchDispatchTaskDetail(props.taskId)
    detail.value = data
    if (data.source === 'EXT_120') {
      void loadCase(data.taskNo)
    }
  } catch (error) {
    loadFailed.value = true
    showActionError(error)
  } finally {
    loading.value = false
  }
}

async function loadCase(taskNo: string) {
  caseLoading.value = true
  try {
    caseData.value = await mockFetch120Case(taskNo)
  } finally {
    caseLoading.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="调度任务详情" width="720px" :close-on-click-modal="false">
    <div v-loading="loading" class="task-detail">
      <template v-if="detail">
        <el-descriptions :column="2" border size="small">
          <el-descriptions-item label="任务号">{{ detail.taskNo }}</el-descriptions-item>
          <el-descriptions-item label="120 任务号">
            {{ detail.extTaskNo || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="来源">
            {{ SOURCE_LABEL[detail.source] }}
          </el-descriptions-item>
          <el-descriptions-item label="任务状态">
            {{ detail.currentStatusName }}
          </el-descriptions-item>
          <el-descriptions-item label="关联事件">
            {{ detail.eventNo || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="调度员">
            {{ detail.dispatcherName || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="车牌">{{ detail.plateNo || '—' }}</el-descriptions-item>
          <el-descriptions-item label="车辆编号">
            {{ detail.vehicleCode || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="呼叫时间">
            {{ formatDate(detail.callTime, 'YYYY-MM-DD HH:mm:ss') || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="最近同步">
            {{ formatDate(detail.syncedAt, 'YYYY-MM-DD HH:mm:ss') || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="呼救地址" :span="2">
            {{ detail.address || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="同步状态" :span="2">
            {{ SYNC_LABEL[detail.syncStatus] }}
          </el-descriptions-item>
        </el-descriptions>

        <section class="task-detail__block">
          <h3 class="task-detail__title">任务节点</h3>
          <el-timeline v-if="detail.nodes.length > 0">
            <el-timeline-item
              v-for="node in detail.nodes"
              :key="node.node"
              :timestamp="formatDate(node.occurredAt, 'MM-DD HH:mm:ss')"
              placement="top"
            >
              {{ NODE_LABEL[node.node] }}
              <span class="task-detail__operator">{{ node.operatorName || '系统' }}</span>
            </el-timeline-item>
          </el-timeline>
          <p v-else class="task-detail__empty">暂无节点记录</p>
        </section>

        <section class="task-detail__block">
          <h3 class="task-detail__title">执行人员</h3>
          <p class="task-detail__crew">{{ crewText }}</p>
        </section>

        <section v-if="caseData || caseLoading" v-loading="caseLoading" class="task-detail__block">
          <h3 class="task-detail__title">120 推送病例</h3>
          <el-descriptions v-if="caseData" :column="2" border size="small">
            <el-descriptions-item label="患者">
              {{ caseData.patientName }}（{{ formatGender(caseData.gender) }}，{{
                caseData.patientAge
              }}
              岁）
            </el-descriptions-item>
            <el-descriptions-item label="联系电话">{{ caseData.contact }}</el-descriptions-item>
            <el-descriptions-item label="主诉" :span="2">{{ caseComplaint }}</el-descriptions-item>
            <el-descriptions-item
              v-for="sign in caseData.vitalSigns"
              :key="sign.name"
              :label="sign.name"
            >
              {{ sign.value }}
            </el-descriptions-item>
          </el-descriptions>
        </section>
      </template>
      <el-empty v-else-if="!loading" :description="loadFailed ? '任务详情加载失败' : '暂无任务'" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.task-detail {
  min-height: 120px;
}

.task-detail__block {
  margin-top: var(--spacing-lg);
}

.task-detail__title {
  margin: 0 0 var(--spacing-md);
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.task-detail__operator {
  margin-left: var(--spacing-sm);
  color: var(--color-text-secondary);
}

.task-detail__crew {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--color-text);
}

.task-detail__empty {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}
</style>

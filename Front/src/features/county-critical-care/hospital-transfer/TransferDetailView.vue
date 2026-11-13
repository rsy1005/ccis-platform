<script setup lang="ts">
import type {
  TransferAction,
  TransferDetail,
  TransferTrackNode,
} from '@/shared/api/hospital-transfer-api'
import { ArrowLeft } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import {
  fetchTransferDetail,
  fetchTransferTrack,
  transferAction,
} from '@/shared/api/hospital-transfer-api'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'
import { showActionError } from '@/utils/request'

const route = useRoute()
const router = useRouter()

const { label: statusLabel, color: statusColor } = useDict('transfer_status')
const { label: directionLabel } = useDict('transfer_direction')
const { label: emergencyLabel } = useDict('emergency_level')

const loading = ref(false)
const detail = ref<TransferDetail | null>(null)
const track = ref<TransferTrackNode[]>([])
const acting = ref(false)

const transferId = computed(() => {
  const raw = route.params.id
  return typeof raw === 'string' ? Number(raw) : null
})

watch(
  transferId,
  (id) => {
    if (id) {
      void load()
    }
  },
  { immediate: true },
)

async function load() {
  const id = transferId.value
  if (!id) {
    return
  }
  loading.value = true
  detail.value = null
  track.value = []
  try {
    const [d, t] = await Promise.all([fetchTransferDetail(id), fetchTransferTrack(id)])
    detail.value = d
    track.value = t
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

function goBack() {
  router.back()
}

function statusTagType(value: string) {
  const c = statusColor(value)
  if (c === 'green') {
    return 'success'
  }
  if (c === 'red') {
    return 'danger'
  }
  if (c === 'orange') {
    return 'warning'
  }
  if (c === 'blue') {
    return 'primary'
  }
  return 'info'
}

function emergencyTagType(value: string) {
  if (value === 'CRITICAL') {
    return 'danger'
  }
  if (value === 'URGENT') {
    return 'warning'
  }
  return 'info'
}

function trackType(action: string) {
  if (action === 'cancel') {
    return 'danger'
  }
  if (action === 'complete') {
    return 'success'
  }
  return 'primary'
}

function canStart() {
  return detail.value?.status === 'DRAFT' || detail.value?.status === 'SUBMITTED'
}

function canFinish() {
  const s = detail.value?.status
  return s === 'ACCEPTED' || s === 'DISPATCHED' || s === 'ARRIVED'
}

function canCancel() {
  const s = detail.value?.status
  return s === 'DRAFT' || s === 'SUBMITTED'
}

/** 页面动作 → 转诊状态机动作（POST /transfers/{id}/actions） */
const TRANSFER_ACTION_MAP: Record<'start' | 'finish' | 'cancel', TransferAction> = {
  start: 'submit',
  finish: 'complete',
  cancel: 'cancel',
}

async function runAction(action: 'start' | 'finish' | 'cancel', title: string) {
  if (!detail.value || acting.value) {
    return
  }
  try {
    await ElMessageBox.confirm(`确认${title}？`, title, {
      confirmButtonText: '确认',
      cancelButtonText: '取消',
      type: 'warning',
    })
  } catch {
    return
  }
  acting.value = true
  try {
    // 转诊动作走转运模块自身接口，不再借用会诊 mock（会诊单 ID 与转运单 ID 语义不同）
    await transferAction(detail.value.id, {
      action: TRANSFER_ACTION_MAP[action],
      version: detail.value.version,
    })
    ElMessage.success(`${title}成功`)
    await load()
  } catch (error) {
    showActionError(error)
  } finally {
    acting.value = false
  }
}
</script>

<template>
  <section class="feature-page transfer-detail-view">
    <header class="td-header">
      <div class="td-header__left">
        <el-button text @click="goBack">
          <el-icon><ArrowLeft /></el-icon>
          返回列表
        </el-button>
        <h1 class="td-header__title">
          转诊详情
          <span v-if="detail" class="td-header__no">{{ detail.transferNo }}</span>
          <el-tag v-if="detail" :type="statusTagType(detail.status)" size="small">
            {{ statusLabel(detail.status) }}
          </el-tag>
        </h1>
      </div>
      <div v-if="detail && (canStart() || canFinish() || canCancel())" class="td-header__actions">
        <el-button
          v-if="canCancel()"
          type="danger"
          plain
          :loading="acting"
          @click="runAction('cancel', '取消会诊')"
        >
          取消
        </el-button>
        <el-button
          v-if="canFinish()"
          type="success"
          :loading="acting"
          @click="runAction('finish', '结束会诊')"
        >
          完成转诊
        </el-button>
        <el-button
          v-if="canStart()"
          type="primary"
          :loading="acting"
          @click="runAction('start', '开始会诊')"
        >
          开始
        </el-button>
      </div>
    </header>

    <div v-loading="loading" class="td-body">
      <template v-if="detail">
        <el-descriptions :column="2" border size="small" class="td-desc">
          <el-descriptions-item label="转诊编号" :span="2">
            {{ detail.transferNo }}
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <el-tag :type="statusTagType(detail.status)" size="small">
              {{ statusLabel(detail.status) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="转诊方向">
            {{ directionLabel(detail.direction) }}
          </el-descriptions-item>
          <el-descriptions-item label="患者">{{ detail.patientName }}</el-descriptions-item>
          <el-descriptions-item label="性别 / 年龄">
            {{ formatGender(detail.patientGender) }} / {{ detail.patientAge }} 岁
          </el-descriptions-item>
          <el-descriptions-item label="转出机构">{{ detail.fromHospital }}</el-descriptions-item>
          <el-descriptions-item label="转出科室">{{ detail.fromDept }}</el-descriptions-item>
          <el-descriptions-item label="转入机构">{{ detail.toHospital }}</el-descriptions-item>
          <el-descriptions-item label="转入科室">{{ detail.toDept }}</el-descriptions-item>
          <el-descriptions-item label="紧急程度">
            <el-tag :type="emergencyTagType(detail.emergency)" size="small">
              {{ emergencyLabel(detail.emergency) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="联系电话">{{ detail.contactPhone }}</el-descriptions-item>
          <el-descriptions-item label="床位号">{{ detail.bedNo }}</el-descriptions-item>
          <el-descriptions-item label="初步诊断">{{ detail.diagnosis }}</el-descriptions-item>
          <el-descriptions-item label="转诊原因" :span="2">
            {{ detail.reason }}
          </el-descriptions-item>
          <el-descriptions-item label="随车人员">
            {{ detail.escortName ?? '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="救护车">
            {{ detail.ambulanceNo ?? '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="接收医生">
            {{ detail.receiverDoctor ?? '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="患者去向">
            {{ detail.patientDestination ?? '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="预计到达">
            {{ formatDate(detail.expectedArriveAt) || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="发起时间">
            {{ formatDate(detail.createdAt) }}
          </el-descriptions-item>
          <el-descriptions-item label="最后更新">
            {{ formatDate(detail.updatedAt) }}
          </el-descriptions-item>
          <el-descriptions-item v-if="detail.remark" label="备注" :span="2">
            {{ detail.remark }}
          </el-descriptions-item>
          <el-descriptions-item v-if="detail.cancelReason" label="取消原因" :span="2">
            {{ detail.cancelReason }}
          </el-descriptions-item>
        </el-descriptions>

        <section class="td-track">
          <h3 class="td-track__title">转诊轨迹</h3>
          <el-timeline v-if="track.length">
            <el-timeline-item
              v-for="node in track"
              :key="node.id"
              :type="trackType(node.action)"
              :timestamp="formatDate(node.time)"
              placement="top"
            >
              <div class="td-track-node">
                <div class="td-track-node__head">
                  <span class="td-track-node__title">{{ node.title }}</span>
                  <span class="td-track-node__operator">{{ node.operator }}</span>
                </div>
                <p v-if="node.remark" class="td-track-node__remark">{{ node.remark }}</p>
              </div>
            </el-timeline-item>
          </el-timeline>
          <el-empty v-else description="暂无轨迹记录" :image-size="60" />
        </section>
      </template>

      <el-empty v-else-if="!loading" description="未找到该转诊记录" :image-size="80" />
    </div>
  </section>
</template>

<style scoped lang="scss">
.transfer-detail-view {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-height: 0;
  overflow-y: auto;
}

.td-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--spacing-lg);

  &__left {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
  }

  &__title {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    margin: 0;
    font-size: var(--font-size-xl);
    font-weight: 600;

    &__no {
      font-size: var(--font-size-base);
      font-weight: 500;
      color: var(--el-text-color-secondary);
    }
  }

  &__actions {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    flex-shrink: 0;
  }
}

.td-body {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-height: 200px;
}

.td-desc {
  background: var(--el-bg-color);
  border-radius: var(--border-radius-base);
}

.td-track {
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
  padding: var(--spacing-lg);

  &__title {
    margin: 0 0 var(--spacing-md);
    font-size: var(--font-size-base);
    font-weight: 600;
  }
}

.td-track-node {
  &__head {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
  }

  &__title {
    font-size: var(--font-size-sm);
    font-weight: 600;
  }

  &__operator {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__remark {
    margin: var(--spacing-xs) 0 0;
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}
</style>

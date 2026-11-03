<script setup lang="ts">
import type { TransferDetail, TransferTrackNode } from '@/shared/api/hospital-transfer-api'
import { computed, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { fetchTransferDetail, fetchTransferTrack } from '@/shared/api/hospital-transfer-api'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  /** 当前查看的转诊 id，详情与轨迹均按 id 独立请求 */
  transferId: number | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  /** 编辑草稿（仅 DRAFT 可触发） */
  edit: [row: TransferDetail]
}>()

const { label: statusLabel, color: statusColor } = useDict('transfer_status')
const { label: directionLabel } = useDict('transfer_direction')
const { label: emergencyLabel } = useDict('emergency_level')

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const loading = ref(false)
const detail = ref<TransferDetail | null>(null)
const track = ref<TransferTrackNode[]>([])

watch(
  () => [props.modelValue, props.transferId] as const,
  () => {
    void load()
  },
)

async function load() {
  const id = props.transferId
  if (!props.modelValue || !id) {
    return
  }
  loading.value = true
  detail.value = null
  track.value = []
  try {
    const [detailData, trackData] = await Promise.all([
      fetchTransferDetail(id),
      fetchTransferTrack(id),
    ])
    detail.value = detailData
    track.value = trackData
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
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

function handleEdit() {
  if (!detail.value) {
    return
  }
  emit('edit', detail.value)
  visible.value = false
}
</script>

<template>
  <el-drawer v-model="visible" title="转诊详情" size="620px" :close-on-click-modal="false">
    <div v-loading="loading" class="transfer-detail">
      <template v-if="detail">
        <el-descriptions :column="2" border size="small" class="transfer-detail__desc">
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

        <section class="transfer-detail__track">
          <h3 class="transfer-detail__track-title">转诊轨迹</h3>
          <el-timeline v-if="track.length">
            <el-timeline-item
              v-for="node in track"
              :key="node.id"
              :type="trackType(node.action)"
              :timestamp="formatDate(node.time)"
              placement="top"
            >
              <div class="transfer-detail__node">
                <div class="transfer-detail__node-head">
                  <span class="transfer-detail__node-title">{{ node.title }}</span>
                  <span class="transfer-detail__node-operator">{{ node.operator }}</span>
                </div>
                <p v-if="node.remark" class="transfer-detail__node-remark">{{ node.remark }}</p>
              </div>
            </el-timeline-item>
          </el-timeline>
          <el-empty v-else description="暂无轨迹记录" :image-size="60" />
        </section>
      </template>

      <el-empty v-else-if="!loading" description="未找到该转诊记录" :image-size="80" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
      <el-button v-if="detail?.status === 'DRAFT'" type="primary" @click="handleEdit">
        编辑草稿
      </el-button>
    </template>
  </el-drawer>
</template>

<style scoped lang="scss">
.transfer-detail {
  min-height: 200px;

  &__desc {
    margin-bottom: var(--spacing-xl);
  }

  &__track-title {
    margin: 0 0 var(--spacing-md);
    font-size: var(--font-size-base);
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  &__node-head {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
  }

  &__node-title {
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  &__node-operator {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__node-remark {
    margin: var(--spacing-xs) 0 0;
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}
</style>

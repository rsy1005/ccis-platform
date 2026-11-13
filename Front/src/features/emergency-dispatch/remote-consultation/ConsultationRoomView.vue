<!-- 路由 /consultations/:id/room · 远程会诊工作区（兜底查看页）· 患者面板 + 参会人，入会统一跳会诊室前端 -->
<script setup lang="ts">
import type {
  ConsultationDoctor,
  ConsultationRoomView,
  ConsultationStatus,
  ConsultationWorkspacePermissions,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { ArrowLeft, WarningFilled } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ConsultationOpinionDrawer from '@/features/emergency-dispatch/remote-consultation/components/ConsultationOpinionDrawer.vue'
import ConsultationRoomPanel from '@/features/emergency-dispatch/remote-consultation/components/ConsultationRoomPanel.vue'
import { consultationRoomRoleLabel } from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import {
  enterConsultationRoom,
  normalizeConsultationJoinUrl,
} from '@/features/emergency-dispatch/remote-consultation/utils/consultation-room-entry'
import {
  fetchConsultationDoctors,
  fetchConsultationJoinUrl,
  fetchConsultationWorkspace,
  finishConsultation,
  startConsultation,
} from '@/shared/api/consultation-api'
import {
  fetchGrassrootsConsultationRoom,
  finishGrassrootsConsultation,
} from '@/shared/api/grassroots-consultation-api'
import { showActionError } from '@/utils/request'

const STATUS_LABEL: Record<ConsultationStatus, string> = {
  PENDING: '待开始',
  WAITING_ACCEPT: '待会诊',
  ONGOING: '会诊中',
  FINISHED: '已结束',
  CANCELED: '已取消',
}

const STATUS_TAG: Record<ConsultationStatus, 'info' | 'success' | 'danger' | 'warning'> = {
  PENDING: 'warning',
  WAITING_ACCEPT: 'danger',
  ONGOING: 'success',
  FINISHED: 'info',
  CANCELED: 'danger',
}

/** 基层会诊不可进入工作区的原因；空字符串表示可以进入。 */
const GRASSROOTS_BLOCK_REASON: Record<ConsultationStatus, string> = {
  PENDING: '该会诊尚未被接收，暂不能进入会诊工作区。',
  WAITING_ACCEPT: '该会诊正在值班队列中等待会诊，暂不能进入会诊工作区。',
  ONGOING: '',
  FINISHED: '该会诊已结束，无法再次进入会诊工作区。',
  CANCELED: '该会诊已取消，无法进入会诊工作区。',
}

const EMPTY_PERMISSIONS: ConsultationWorkspacePermissions = {
  canAccept: false,
  canStart: false,
  canFinish: false,
  canHandover: false,
}

const route = useRoute()
const router = useRouter()
const consultationId = computed(() => String(route.params.id))
const isGrassroots = computed(() => route.name === 'grassroots-consultation-room')

const detail = ref<ConsultationRoomView | null>(null)
/** 01B §3.16 工作区权限：按钮按后端返回置灰，不再按 status 自行推断 */
const permissions = ref<ConsultationWorkspacePermissions>({ ...EMPTY_PERMISSIONS })
const blockedReason = ref('')
const loading = ref(false)
const entering = ref(false)
const starting = ref(false)
const finishing = ref(false)
const opinionVisible = ref(false)

// —— 邀请专家入会（01B §3.7：房主可指定 userId 签发 GUEST 链接，默认 30 分钟）——
const inviteVisible = ref(false)
const inviteLoading = ref(false)
const inviteSubmitting = ref(false)
const inviteDoctorId = ref('')
const inviteDoctors = ref<ConsultationDoctor[]>([])

const onlineCount = computed(
  () => detail.value?.roomParticipants.filter((p) => p.online).length ?? 0,
)

/** 会诊室入口是否可用：已结束 / 已取消不再签链接，只读查看。 */
const canEnterRoom = computed(() => {
  const status = detail.value?.status
  return !isGrassroots.value && status !== 'FINISHED' && status !== 'CANCELED'
})

/** 结束按钮：远程会诊走 permissions，基层会诊（演示模块）按状态判断 */
const canFinishRoom = computed(() =>
  isGrassroots.value ? detail.value?.status === 'ONGOING' : permissions.value.canFinish,
)

const roomHint = computed(() => {
  const status = detail.value?.status
  if (status === 'FINISHED') {
    return '会诊已结束，会诊室已关闭，仅可查看会诊记录。'
  }
  if (status === 'CANCELED') {
    return '会诊已取消，会诊室已关闭，仅可查看会诊记录。'
  }
  return '音视频会诊在会诊室前端进行，点击「进入会诊室」后按 01B §4.4 现场签发入会链接。'
})

onMounted(() => {
  void load()
})

watch(
  () => route.fullPath,
  () => {
    void load()
  },
)

async function load() {
  loading.value = true
  blockedReason.value = ''
  detail.value = null
  permissions.value = { ...EMPTY_PERMISSIONS }
  try {
    if (isGrassroots.value) {
      const room = await fetchGrassrootsConsultationRoom(consultationId.value)
      const reason = GRASSROOTS_BLOCK_REASON[room.status]
      if (reason) {
        blockedReason.value = `${room.consultationNo} · ${room.patientName}：${reason}`
        return
      }
      detail.value = room
      return
    }

    // 01B §3.16：工作区一次拿齐详情 + 房间 + 入会链接 + 权限；进入工作区不再自动开始会诊
    const workspace = await fetchConsultationWorkspace(consultationId.value)
    permissions.value = workspace.permissions
    if (!workspace.room) {
      throw new Error('会诊房间尚未创建，请稍后重试')
    }
    detail.value = workspace.room
  } catch (error) {
    blockedReason.value =
      error instanceof Error && error.message ? error.message : '无法进入该会诊工作区。'
  } finally {
    loading.value = false
  }
}

function statusText(status: ConsultationStatus) {
  return STATUS_LABEL[status]
}

function statusTag(status: ConsultationStatus) {
  return STATUS_TAG[status]
}

function goBack() {
  router.back()
}

/** 进入会诊室前端：主系统只负责跳转，不在本地渲染音视频。 */
async function handleEnterRoom() {
  if (entering.value) {
    return
  }
  entering.value = true
  try {
    await enterConsultationRoom(consultationId.value)
  } catch (error) {
    showActionError(error)
  } finally {
    entering.value = false
  }
}

/** 01B §4.2：用户点「开始」才推进状态，不再进入工作区即自动开始。 */
async function handleStart() {
  if (starting.value) {
    return
  }
  starting.value = true
  try {
    await startConsultation(consultationId.value)
    ElMessage.success('会诊已开始')
    await load()
  } catch (error) {
    showActionError(error)
  } finally {
    starting.value = false
  }
}

async function handleFinish() {
  if (finishing.value) {
    return
  }
  finishing.value = true
  try {
    if (isGrassroots.value) {
      await finishGrassrootsConsultation(consultationId.value)
    } else {
      // 01B §3.6：结束会诊走专用动作接口，时间字段以接口为准，前端不补值
      await finishConsultation(consultationId.value)
    }
    ElMessage.success('会诊已结束')
    await load()
  } catch (error) {
    showActionError(error)
  } finally {
    finishing.value = false
  }
}

async function openInvite() {
  inviteVisible.value = true
  inviteDoctorId.value = ''
  inviteLoading.value = true
  try {
    const page = await fetchConsultationDoctors({ pageNum: 1, pageSize: 50 })
    inviteDoctors.value = page.list
  } catch (error) {
    inviteDoctors.value = []
    showActionError(error)
  } finally {
    inviteLoading.value = false
  }
}

async function submitInvite() {
  if (!inviteDoctorId.value) {
    ElMessage.warning('请选择要邀请的专家')
    return
  }
  inviteSubmitting.value = true
  try {
    const link = await fetchConsultationJoinUrl(consultationId.value, inviteDoctorId.value)
    const joinUrl = normalizeConsultationJoinUrl(link.joinUrl)
    try {
      await navigator.clipboard.writeText(joinUrl)
      ElMessage.success(`受邀专家入会链接已复制，有效期至 ${link.expireAt}`)
    } catch {
      ElMessage.info(joinUrl)
    }
    inviteVisible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    inviteSubmitting.value = false
  }
}
</script>

<template>
  <section v-loading="loading" class="feature-page room">
    <template v-if="detail">
      <header class="room__bar">
        <el-button text :icon="ArrowLeft" @click="goBack">返回</el-button>
        <div class="room__id">
          <span class="room__id-label">房间号</span>
          <span class="room__id-value">{{ detail.consultationNo }}</span>
        </div>
        <span class="room__patient">当前会诊患者：{{ detail.patientName || '—' }}</span>
        <el-tag :type="statusTag(detail.status)" size="small">
          {{ statusText(detail.status) }}
        </el-tag>
        <span class="room__online">{{ onlineCount }} 人在线</span>
        <div class="room__bar-actions">
          <el-button size="small" @click="opinionVisible = true">过程意见</el-button>
          <el-button
            v-if="!isGrassroots && canEnterRoom"
            size="small"
            @click="openInvite"
          >
            邀请专家入会
          </el-button>
          <el-button
            v-if="permissions.canStart"
            size="small"
            type="primary"
            :loading="starting"
            @click="handleStart"
          >
            开始会诊
          </el-button>
          <el-button
            v-if="canFinishRoom"
            size="small"
            type="danger"
            :loading="finishing"
            @click="handleFinish"
          >
            结束会诊
          </el-button>
        </div>
      </header>

      <div class="room__body">
        <div class="room__stage">
          <div class="room__stage-head">
            <h2 class="room__stage-title">会诊室</h2>
            <el-tag :type="detail.rtcStatus === 'ONLINE' ? 'success' : 'info'" size="small">
              {{ detail.rtcStatus === 'ONLINE' ? '音视频已连接' : '音视频未连接' }}
            </el-tag>
          </div>
          <p class="room__stage-desc">{{ roomHint }}</p>
          <el-button
            v-if="canEnterRoom"
            type="primary"
            size="large"
            :loading="entering"
            @click="handleEnterRoom"
          >
            进入会诊室
          </el-button>

          <div class="room__participants">
            <div v-for="p in detail.roomParticipants" :key="p.id" class="room__participant">
              <span class="room__avatar">{{ p.name.slice(0, 1) }}</span>
              <span class="room__participant-name">{{ p.name }}</span>
              <span class="room__participant-dept">{{ p.departmentName }}</span>
              <span class="room__role">{{ consultationRoomRoleLabel(p.role) }}</span>
              <span class="room__participant-status">
                {{ p.online ? '在线' : '待加入' }}
              </span>
            </div>
            <el-empty
              v-if="detail.roomParticipants.length === 0"
              description="暂无参会人员"
              :image-size="64"
            />
          </div>
        </div>

        <ConsultationRoomPanel :detail="detail" />
      </div>
    </template>

    <div v-else-if="blockedReason" class="room__blocked">
      <el-icon class="room__blocked-icon"><WarningFilled /></el-icon>
      <h2 class="room__blocked-title">无法进入会诊工作区</h2>
      <p class="room__blocked-reason">{{ blockedReason }}</p>
      <el-button type="primary" @click="goBack">返回会诊队列</el-button>
    </div>

    <ConsultationOpinionDrawer v-model="opinionVisible" :consultation="detail" />

    <!-- 邀请专家：01B §3.7 指定 userId 签发 GUEST 链接（30 分钟），与「我自己入会」区分 -->
    <el-dialog v-model="inviteVisible" title="邀请专家入会" width="460px">
      <el-form label-width="90px">
        <el-form-item label="受邀专家" required>
          <el-select
            v-model="inviteDoctorId"
            v-loading="inviteLoading"
            class="room__invite-select"
            placeholder="选择专家"
            filterable
          >
            <el-option
              v-for="doctor in inviteDoctors"
              :key="doctor.userId"
              :label="`${doctor.name}${doctor.deptName ? ` · ${doctor.deptName}` : ''}`"
              :value="doctor.userId"
            />
          </el-select>
        </el-form-item>
      </el-form>
      <p class="room__invite-hint">
        将生成受邀专家专用的 30 分钟入会链接，请通过站内消息发送给对方。
      </p>
      <template #footer>
        <el-button @click="inviteVisible = false">取消</el-button>
        <el-button type="primary" :loading="inviteSubmitting" @click="submitInvite">
          生成并复制链接
        </el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.room {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 560px;
}

.room__bar {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-md);
}

.room__id {
  display: flex;
  align-items: baseline;
  gap: 6px;
}

.room__id-label {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.room__id-value {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.room__patient,
.room__online {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.room__bar-actions {
  display: flex;
  gap: var(--spacing-sm);
  margin-left: auto;
}

.room__body {
  display: grid;
  flex: 1;
  gap: var(--spacing-md);
  min-height: 0;
  grid-template-columns: minmax(0, 1fr) 340px;
}

.room__stage {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--spacing-md);
  min-height: 420px;
  padding: var(--spacing-xl);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.room__stage-head {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
}

.room__stage-title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.room__stage-desc {
  max-width: 520px;
  margin: 0;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text-secondary);
  text-align: center;
}

.room__participants {
  display: grid;
  width: 100%;
  gap: var(--spacing-sm);
  margin-top: var(--spacing-md);
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
}

.room__participant {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-sm);
}

.room__avatar {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  font-size: var(--font-size-sm);
  color: var(--color-primary);
  background: var(--color-primary-soft);
  border-radius: 50%;
}

.room__participant-name {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.room__participant-dept {
  min-width: 0;
  overflow: hidden;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.room__role {
  flex: none;
  padding: 1px 8px;
  font-size: var(--font-size-xs);
  color: var(--color-secondary);
  background: var(--color-primary-soft);
  border-radius: 999px;
}

.room__participant-status {
  flex: none;
  margin-left: auto;
  font-size: var(--font-size-xs);
  color: var(--color-success);
}

.room__blocked {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: var(--spacing-xl);
  text-align: center;
}

.room__blocked-icon {
  font-size: 40px;
  color: var(--color-warning);
}

.room__blocked-title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.room__blocked-reason {
  max-width: 460px;
  margin: 0;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text-secondary);
}

.room__invite-select {
  width: 100%;
}

.room__invite-hint {
  margin: 0;
  font-size: var(--font-size-xs);
  line-height: 1.6;
  color: var(--color-text-secondary);
}

@media (width <= 900px) {
  .room__body {
    grid-template-columns: 1fr;
  }
}
</style>

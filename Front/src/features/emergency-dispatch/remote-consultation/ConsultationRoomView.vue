<!-- 路由 /consultations/:id/room · 远程会诊工作区：视频画面 + 患者面板，支持过程意见、现签入会链接分享与结束会诊 -->
<script setup lang="ts">
import type {
  ConsultationRoomView,
  ConsultationStatus,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { ArrowLeft, Microphone, VideoCamera, WarningFilled } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ConsultationOpinionDrawer from '@/features/emergency-dispatch/remote-consultation/components/ConsultationOpinionDrawer.vue'
import ConsultationRoomPanel from '@/features/emergency-dispatch/remote-consultation/components/ConsultationRoomPanel.vue'
import { consultationRoomRoleLabel } from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import {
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
  PENDING: '等待中',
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

const route = useRoute()
const router = useRouter()
const consultationId = computed(() => String(route.params.id))
const isGrassroots = computed(() => route.name === 'grassroots-consultation-room')

const detail = ref<ConsultationRoomView | null>(null)
/** 入会链接为短时效，点击分享时现签，不做缓存 */
const joinLinkLoading = ref(false)
const blockedReason = ref('')
const loading = ref(false)
const finishing = ref(false)
/** 会诊过程意见抽屉（与列表页同一套接口） */
const opinionVisible = ref(false)
const micOn = ref(true)
const cameraOn = ref(false)
const cameraError = ref('')
const startingCamera = ref(false)
const localVideoRef = ref<HTMLVideoElement | null>(null)
let cameraStream: MediaStream | null = null
/** 页面切换或卸载时使尚未返回的 getUserMedia 失效。 */
let cameraRequestToken = 0

const onlineCount = computed(
  () => detail.value?.roomParticipants.filter((p) => p.online).length ?? 0,
)

onMounted(() => {
  void load()
})

onBeforeUnmount(stopCamera)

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
  stopCamera()
  try {
    if (isGrassroots.value) {
      const room = await fetchGrassrootsConsultationRoom(consultationId.value)
      const reason = GRASSROOTS_BLOCK_REASON[room.status]
      if (reason) {
        blockedReason.value = `${room.consultationNo} · ${room.patientName}：${reason}`
        return
      }
      detail.value = room
      void startCamera()
      return
    }

    // 01B §3.16：工作区一次拿齐详情 + 房间 + 入会链接 + 权限
    const workspace = await fetchConsultationWorkspace(Number(consultationId.value))
    if (!workspace.room) {
      throw new Error('会诊房间尚未创建，请稍后重试')
    }
    let room = workspace.room
    if (room.status === 'PENDING') {
      // 01B §3.5：进入工作区即开始（已接单待开始 → 会诊中）
      await startConsultation(String(consultationId.value))
      room = { ...room, status: 'ONGOING', startedAt: new Date().toISOString() }
    }
    detail.value = room
    void startCamera()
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

/** 调起前置摄像头，仅采集视频，不主动申请麦克风权限。 */
async function startCamera() {
  if (startingCamera.value || cameraStream) {
    return
  }
  if (!window.isSecureContext) {
    cameraError.value = '当前页面未使用 HTTPS，浏览器禁止调用摄像头，请通过 HTTPS 访问'
    cameraOn.value = false
    return
  }
  if (!navigator.mediaDevices?.getUserMedia) {
    cameraError.value = '当前浏览器不支持调用摄像头'
    cameraOn.value = false
    return
  }
  startingCamera.value = true
  cameraError.value = ''
  const token = cameraRequestToken
  try {
    const stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'user' },
      audio: false,
    })
    if (token !== cameraRequestToken) {
      stream.getTracks().forEach((track) => track.stop())
      return
    }
    cameraStream = stream
    cameraOn.value = true
    await nextTick()
    const video = localVideoRef.value
    if (video) {
      video.srcObject = stream
      void video.play().catch(() => undefined)
    }
  } catch {
    cameraError.value = '无法调用前置摄像头，请检查浏览器权限、设备或页面嵌入权限'
    cameraOn.value = false
    ElMessage.error(cameraError.value)
  } finally {
    if (token === cameraRequestToken) {
      startingCamera.value = false
    }
  }
}

function stopCamera() {
  cameraRequestToken += 1
  cameraStream?.getTracks().forEach((track) => track.stop())
  cameraStream = null
  if (localVideoRef.value) {
    localVideoRef.value.srcObject = null
  }
  cameraOn.value = false
  startingCamera.value = false
}

async function toggleCamera() {
  if (cameraOn.value) {
    stopCamera()
    return
  }
  await startCamera()
}

async function handleFinish() {
  if (!detail.value || finishing.value) {
    return
  }
  finishing.value = true
  try {
    if (isGrassroots.value) {
      await finishGrassrootsConsultation(consultationId.value)
      detail.value = {
        ...detail.value,
        status: 'FINISHED',
        finishedAt: new Date().toISOString(),
      }
    } else {
      // 01B §3.6：结束会诊走专用动作接口
      await finishConsultation(String(consultationId.value))
      detail.value = {
        ...detail.value,
        status: 'FINISHED',
        finishedAt: new Date().toISOString(),
      }
    }
    ElMessage.success('会诊已结束')
    setTimeout(() => router.back(), 600)
  } catch (error) {
    showActionError(error)
  } finally {
    finishing.value = false
  }
}

async function writeJoinUrl(url: string, expireAt?: string) {
  try {
    await navigator.clipboard.writeText(url)
    ElMessage.success(expireAt ? `入会链接已复制，有效期至 ${expireAt}` : '入会链接已复制')
  } catch {
    ElMessage.info(url)
  }
}

/** 分享入会链接：01B §3.7 现场签一次短时效链接，过期需重新点击。 */
async function copyJoinUrl() {
  if (joinLinkLoading.value) {
    return
  }
  joinLinkLoading.value = true
  try {
    if (isGrassroots.value) {
      await writeJoinUrl(`${location.origin}${route.fullPath}`)
      return
    }
    const link = await fetchConsultationJoinUrl(consultationId.value)
    await writeJoinUrl(link.joinUrl, link.expireAt)
  } catch (error) {
    showActionError(error)
  } finally {
    joinLinkLoading.value = false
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
          <el-button size="small" :loading="joinLinkLoading" @click="copyJoinUrl">
            分享入会链接
          </el-button>
          <el-button
            v-if="detail.status !== 'FINISHED'"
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
        <div class="room__video-area">
          <div class="room__video-grid">
            <div class="room__cell room__cell--self">
              <video
                v-show="cameraOn"
                ref="localVideoRef"
                class="room__local-video"
                autoplay
                playsinline
                muted
              />
              <div v-if="!cameraOn" class="room__local-fallback">
                <span class="room__avatar">我</span>
                <span class="room__cell-name">{{ cameraError || '摄像头已关闭' }}</span>
              </div>
              <span class="room__role">本地画面</span>
            </div>
            <div
              v-for="p in detail.roomParticipants"
              :key="p.id"
              class="room__cell"
              :class="{ 'is-speaking': p.speaking }"
            >
              <span class="room__avatar">{{ p.name.slice(0, 1) }}</span>
              <span class="room__cell-name">{{ p.name }}</span>
              <span v-if="p.speaking" class="room__speaking">发言中</span>
              <span class="room__role">{{ consultationRoomRoleLabel(p.role) }}</span>
            </div>
          </div>

          <div class="room__controls">
            <button
              type="button"
              class="room__ctrl"
              :class="{ 'is-off': !micOn }"
              @click="micOn = !micOn"
            >
              <el-icon><Microphone /></el-icon>
              {{ micOn ? '麦克风' : '已静音' }}
            </button>
            <button
              type="button"
              class="room__ctrl"
              :class="{ 'is-off': !cameraOn }"
              :disabled="startingCamera"
              @click="toggleCamera"
            >
              <el-icon><VideoCamera /></el-icon>
              {{ startingCamera ? '正在开启' : cameraOn ? '摄像头' : '已关闭' }}
            </button>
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

.room__patient {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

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

.room__video-area {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 420px;
  overflow: hidden;
  background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
  border-radius: var(--border-radius-lg);
}

.room__video-grid {
  display: grid;
  gap: 14px;
  width: 100%;
  max-width: 720px;
  padding: 24px;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
}

.room__cell {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  aspect-ratio: 16 / 10;
  background: rgba(2, 8, 24, 0.6);
  border: 1px solid rgba(103, 232, 249, 0.3);
  border-radius: 8px;

  &.is-speaking {
    border-color: #26d7ff;
    box-shadow: 0 0 12px rgba(38, 215, 255, 0.35);
  }
}

.room__cell--self {
  overflow: hidden;
  border-color: rgba(38, 215, 255, 0.55);
}

.room__local-video {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  background: #000;
  transform: scaleX(-1);
}

.room__local-fallback {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 0 12px;
  text-align: center;
}

.room__avatar {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  font-size: 22px;
  color: #e6f1ff;
  background: rgba(38, 215, 255, 0.18);
  border-radius: 50%;
}

.room__cell-name {
  font-size: 13px;
  color: #f0f9ff;
}

.room__speaking {
  position: absolute;
  top: 8px;
  left: 8px;
  padding: 2px 8px;
  font-size: 11px;
  color: #fff;
  background: var(--color-success);
  border-radius: 4px;
}

.room__role {
  position: absolute;
  right: 8px;
  bottom: 8px;
  padding: 2px 8px;
  font-size: 11px;
  color: #cfe3f7;
  background: rgba(2, 8, 24, 0.6);
  border-radius: 4px;
}

.room__controls {
  position: absolute;
  right: 0;
  bottom: 0;
  left: 0;
  display: flex;
  justify-content: center;
  gap: 16px;
  padding: 12px;
  background: linear-gradient(180deg, rgba(2, 8, 24, 0), rgba(2, 8, 24, 0.7));
}

.room__ctrl {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 14px;
  font-size: 13px;
  color: #e6f1ff;
  cursor: pointer;
  background: rgba(2, 8, 24, 0.6);
  border: 1px solid rgba(103, 232, 249, 0.35);
  border-radius: 999px;

  &.is-off {
    color: #94a3b8;
    border-color: rgba(148, 163, 184, 0.4);
  }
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

@media (width <= 900px) {
  .room__body {
    grid-template-columns: 1fr;
  }
}
</style>

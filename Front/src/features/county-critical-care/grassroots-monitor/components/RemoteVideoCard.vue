<script setup lang="ts">
import type { ConsultationRequest } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { Grid, Tickets } from '@element-plus/icons-vue'
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'

const props = defineProps<{
  session: ConsultationRequest
  institutionName: string
}>()

defineEmits<{
  click: [session: ConsultationRequest]
  start: [session: ConsultationRequest]
  alert: [session: ConsultationRequest]
}>()

const router = useRouter()

/** 视频会话在线状态由会诊单 rtcStatus 驱动。 */
const online = computed(() => props.session.rtcStatus === 'ONLINE')

/** 单卡片收起状态：收起后仅显示窄条摘要，点击窄条或「展开」恢复 */
const collapsed = ref(false)

/** 房间名称缺失时退化为科室名。 */
const roomLabel = computed(() => props.session.roomName ?? props.session.departmentName)

const borderClass = computed(() => (online.value ? 'video-card--online' : 'video-card--offline'))

function openBedMonitor() {
  void router.push({
    name: 'critical-grassroots-bed-monitor',
    params: { feedId: String(props.session.id) },
  })
}

function openArchive() {
  void router.push({
    name: 'critical-grassroots-archive',
    params: { feedId: String(props.session.id) },
  })
}
</script>

<template>
  <div
    class="video-card"
    :class="[borderClass, { 'is-collapsed': collapsed }]"
    @click="$emit('click', session)"
  >
    <!-- 收起态：窄条摘要，点击恢复 -->
    <div v-if="collapsed" class="video-card__bar" @click.stop="collapsed = false">
      <span class="video-card__bar-inst">{{ institutionName }}</span>
      <span class="video-card__bar-info">{{ roomLabel }} · {{ session.patientName }}</span>
      <span v-if="online" class="video-card__bar-live">LIVE</span>
      <button type="button" class="video-card__bar-expand" @click.stop="collapsed = false">
        展开
      </button>
    </div>

    <template v-else>
      <!-- 视频画面区 -->
      <div class="video-card__screen">
        <!-- 左上：机构标签 -->
        <div class="video-card__inst">{{ institutionName }}</div>

        <!-- 中央：播放 SVG 占位 -->
        <button type="button" class="video-card__play" @click.stop="$emit('click', session)">
          <svg viewBox="0 0 48 48" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M16 12.5v23c0 .8.9 1.3 1.6.8l18.5-11.5c.6-.4.6-1.3 0-1.7L17.6 11.7c-.7-.4-1.6 0-1.6.8z"
            />
          </svg>
        </button>

        <!-- 右上：本地告警按钮 -->
        <button type="button" class="video-card__alert" @click.stop="$emit('alert', session)">
          <svg viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M10 2a6 6 0 0 0-6 6v3.586l-.707.707A1 1 0 0 0 4 14h12a1 1 0 0 0 .707-1.707L16 11.586V8a6 6 0 0 0-6-6zM10 18a3 3 0 0 1-3-3h6a3 3 0 0 1-3 3z"
            />
          </svg>
          本地告警
        </button>

        <!-- 右下：床位监护 / 患者档案入口 -->
        <div class="video-card__tools">
          <el-tooltip content="患者档案" placement="top">
            <button type="button" class="video-card__tool" @click.stop="openArchive">
              <el-icon><Tickets /></el-icon>
            </button>
          </el-tooltip>
          <el-tooltip content="床位监护" placement="top">
            <button type="button" class="video-card__tool" @click.stop="openBedMonitor">
              <el-icon><Grid /></el-icon>
            </button>
          </el-tooltip>
        </div>

        <!-- 右下：在线角标 -->
        <span v-if="online" class="video-card__live">LIVE</span>
        <span v-else class="video-card__offline-tag">离线</span>
      </div>

      <!-- 底部信息条 -->
      <footer class="video-card__footer">
        <div class="video-card__info">
          <span class="video-card__room">{{ roomLabel }}</span>
          <span class="video-card__patient">{{ session.patientName }}</span>
        </div>
        <div class="video-card__footer-actions">
          <el-button link size="small" @click.stop="collapsed = true">收起</el-button>
          <el-button
            type="primary"
            link
            size="small"
            class="video-card__start"
            @click.stop="$emit('start', session)"
          >
            发起会诊
          </el-button>
        </div>
      </footer>
    </template>
  </div>
</template>

<style scoped lang="scss">
.video-card {
  --border-accent: #22c55e;
  display: flex;
  flex-direction: column;
  width: 100%;
  border: 2px solid var(--border-accent);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  overflow: hidden;
  cursor: pointer;
  transition:
    transform 0.15s ease,
    box-shadow 0.15s ease;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgb(0 0 0 / 8%);
  }

  &--online {
    animation: border-pulse 2.4s ease-in-out infinite;
  }

  &--offline {
    --border-accent: var(--el-text-color-placeholder);

    .video-card__screen {
      background: linear-gradient(135deg, #475569 0%, #64748b 100%);
    }
  }
}

@keyframes border-pulse {
  0%,
  100% {
    box-shadow: 0 0 0 0 rgb(34 197 94 / 0.5);
  }
  50% {
    box-shadow: 0 0 0 4px rgb(34 197 94 / 0);
  }
}

.video-card__screen {
  position: relative;
  flex: 1;
  min-height: 160px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
}

.video-card__inst {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 3px 10px;
  font-size: 11px;
  font-weight: 500;
  color: #fff;
  background: rgb(0 0 0 / 45%);
  border-radius: 10px;
  backdrop-filter: blur(2px);
  max-width: calc(100% - 100px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.video-card__play {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  border: none;
  border-radius: 50%;
  background: rgb(255 255 255 / 20%);
  color: #fff;
  cursor: pointer;
  backdrop-filter: blur(4px);
  transition: background 0.15s;

  svg {
    width: 28px;
    height: 28px;
  }

  &:hover {
    background: rgb(255 255 255 / 35%);
  }
}

.video-card__alert {
  position: absolute;
  top: 10px;
  right: 10px;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  border: none;
  border-radius: 12px;
  background: #22c55e;
  color: #fff;
  font-size: 11px;
  font-weight: 500;
  cursor: pointer;
  white-space: nowrap;
  transition: background 0.15s;

  svg {
    width: 14px;
    height: 14px;
  }

  &:hover {
    background: #16a34a;
  }
}

.video-card__live,
.video-card__offline-tag {
  position: absolute;
  bottom: 10px;
  right: 10px;
  padding: 2px 8px;
  font-size: 10px;
  font-weight: 600;
  color: #fff;
  border-radius: 8px;
  letter-spacing: 0.5px;
}

.video-card__tools {
  position: absolute;
  bottom: 40px;
  right: 10px;
  display: flex;
  gap: 6px;
}

.video-card__tool {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  padding: 0;
  border: none;
  border-radius: 6px;
  background: rgb(0 0 0 / 35%);
  color: #fff;
  cursor: pointer;
  backdrop-filter: blur(2px);
  transition: background 0.15s;

  &:hover {
    background: var(--el-color-primary);
  }
}

.video-card__live {
  background: var(--el-color-danger);
  animation: live-blink 1.6s ease-in-out infinite;
}

@keyframes live-blink {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

.video-card__offline-tag {
  background: var(--el-text-color-secondary);
}

.video-card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-sm);
  padding: 10px 12px;
  border-top: 1px solid var(--el-border-color-lighter);
  background: var(--el-bg-color);
}

.video-card__footer-actions {
  display: inline-flex;
  align-items: center;
  flex-shrink: 0;
}

/* --- 收起态窄条 --- */
.video-card.is-collapsed {
  cursor: default;

  &:hover {
    transform: none;
    box-shadow: none;
  }
}

.video-card__bar {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  padding: 8px 12px;
  cursor: pointer;

  &:hover {
    background: var(--el-fill-color-lighter);
  }
}

.video-card__bar-inst {
  flex-shrink: 0;
  max-width: 40%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.video-card__bar-info {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.video-card__bar-live {
  flex-shrink: 0;
  padding: 2px 8px;
  font-size: 10px;
  font-weight: 600;
  color: #fff;
  border-radius: 8px;
  letter-spacing: 0.5px;
  background: var(--el-color-danger);
}

.video-card__bar-expand {
  flex-shrink: 0;
  padding: 0;
  border: none;
  background: transparent;
  color: var(--el-color-primary);
  cursor: pointer;
  font-size: var(--font-size-sm);

  &:hover {
    color: var(--el-color-primary-light-3);
  }
}

.video-card__info {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.video-card__start {
  flex-shrink: 0;
}

.video-card__room {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.video-card__patient {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}
</style>

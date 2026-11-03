<script setup lang="ts">
import type { CameraFeed } from '@/features/hospital-warning/department-monitor/types/department-monitor'

defineProps<{
  camera: CameraFeed
}>()

const emit = defineEmits<{
  /** 点击播放，提示演示环境暂未接入实时视频流 */
  play: []
}>()
</script>

<template>
  <section class="stage-wrap">
    <div class="stage" :class="{ 'is-offline': !camera.online }">
      <span class="stage__label">{{ camera.name }} · 实时画面</span>
      <span class="stage__badge" :class="{ 'is-offline': !camera.online }">
        {{ camera.online ? 'LIVE' : 'OFFLINE' }}
      </span>

      <button type="button" class="stage__play" @click="emit('play')">
        <svg viewBox="0 0 48 48" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M16 12.5v23c0 .8.9 1.3 1.6.8l18.5-11.5c.6-.4.6-1.3 0-1.7L17.6 11.7c-.7-.4-1.6 0-1.6.8z"
          />
        </svg>
      </button>
      <span class="stage__hint">视频接入预留位 · 演示画面</span>
      <span class="stage__code">
        {{ camera.code }} · {{ camera.bitrate }} · {{ camera.fps }} fps
      </span>
    </div>

    <div class="stage__foot">
      <span
        >今日录制 <strong>{{ camera.todayClips }}</strong> 段</span
      >
      <span
        >识别事件 <strong>{{ camera.todayEvents }}</strong> 次</span
      >
      <span
        >异常 <strong class="is-danger">{{ camera.abnormalEvents }}</strong> 次</span
      >
      <span class="stage__since">接入时间 {{ camera.accessSince }}</span>
    </div>
  </section>
</template>

<style scoped lang="scss">
.stage-wrap {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
}

.stage {
  position: relative;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 8px;
  align-items: center;
  justify-content: center;
  aspect-ratio: 16 / 9;
  min-height: 300px;
  overflow: hidden;
  background:
    radial-gradient(circle at 78% 20%, rgb(45 212 191 / 20%), transparent 45%),
    linear-gradient(145deg, #0b1220, #12303f 55%, #0f3b3a);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.stage::before {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgb(255 255 255 / 5%) 1px, transparent 1px),
    linear-gradient(90deg, rgb(255 255 255 / 5%) 1px, transparent 1px);
  background-size: 72px 72px;
  content: '';
}

.stage::after {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, transparent 60%, rgb(0 0 0 / 35%));
  content: '';
  pointer-events: none;
}

.stage.is-offline {
  background: linear-gradient(135deg, #334155, #475569);
}

.stage__label,
.stage__badge,
.stage__code {
  position: absolute;
  z-index: 2;
}

.stage__label {
  top: 12px;
  left: 14px;
  padding: 3px 10px;
  overflow: hidden;
  color: #fff;
  font-size: 11px;
  white-space: nowrap;
  text-overflow: ellipsis;
  background: rgb(0 0 0 / 45%);
  border-radius: 999px;
  backdrop-filter: blur(2px);
}

.stage__badge {
  top: 12px;
  right: 14px;
  padding: 2px 9px;
  color: #fff;
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.5px;
  background: var(--color-danger);
  border-radius: 999px;
  animation: stage-blink 1.6s ease-in-out infinite;
}

.stage__badge.is-offline {
  background: rgb(100 116 139 / 90%);
  animation: none;
}

.stage__play {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 58px;
  height: 58px;
  color: #fff;
  cursor: pointer;
  background: rgb(255 255 255 / 18%);
  border: none;
  border-radius: 50%;
  backdrop-filter: blur(4px);
  transition:
    background-color 0.18s ease,
    transform 0.18s ease;
}

.stage__play:hover {
  background: rgb(255 255 255 / 32%);
  transform: scale(1.04);
}

.stage__play svg {
  width: 28px;
  height: 28px;
}

.stage__hint {
  position: relative;
  z-index: 2;
  color: rgb(255 255 255 / 66%);
  font-size: var(--font-size-xs);
}

.stage__code {
  bottom: 10px;
  left: 14px;
  color: rgb(255 255 255 / 58%);
  font-size: 10px;
  letter-spacing: 0.4px;
}

.stage__foot {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-md);
  align-items: center;
  padding: 0 4px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.stage__foot strong {
  color: var(--color-text);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.stage__foot strong.is-danger {
  color: var(--color-danger);
}

.stage__since {
  margin-left: auto;
  color: var(--color-text-placeholder);
}

@keyframes stage-blink {
  0%,
  100% {
    opacity: 1;
  }

  50% {
    opacity: 0.35;
  }
}

@media (width <= 900px) {
  .stage {
    min-height: 220px;
  }
}
</style>

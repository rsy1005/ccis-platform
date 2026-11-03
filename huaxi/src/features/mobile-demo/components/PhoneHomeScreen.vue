<script setup lang="ts">
import { Back, ChatDotRound, Compass, PhoneFilled } from '@element-plus/icons-vue'

interface Props {
  /** 当前时间，格式 HH:mm */
  timeText: string
  /** 当前日期，格式 M月D日星期X */
  dateText: string
}

defineProps<Props>()

const emit = defineEmits<{
  open: [app: 'dialer' | 'messages' | 'browser']
}>()
</script>

<template>
  <div class="home">
    <div class="home__wallpaper" aria-hidden="true">
      <span class="home__shape home__shape--one" />
      <span class="home__shape home__shape--two" />
      <span class="home__shape home__shape--three" />
    </div>

    <div class="home__content">
      <p class="home__clock">{{ timeText }}</p>
      <p class="home__date">{{ dateText }}</p>
      <span class="home__dots" aria-hidden="true"><i /><i /></span>
    </div>

    <div class="home__dock">
      <button class="home__app" type="button" @click="emit('open', 'dialer')">
        <span class="home__app-icon home__app-icon--phone">
          <el-icon :size="22"><PhoneFilled /></el-icon>
        </span>
        <span class="home__app-label">电话</span>
      </button>

      <button class="home__app" type="button" @click="emit('open', 'messages')">
        <span class="home__app-icon home__app-icon--message">
          <el-icon :size="22"><ChatDotRound /></el-icon>
        </span>
        <span class="home__app-label">短信</span>
      </button>

      <button class="home__app" type="button" @click="emit('open', 'browser')">
        <span class="home__app-icon home__app-icon--browser">
          <el-icon :size="22"><Compass /></el-icon>
        </span>
        <span class="home__app-label">浏览器</span>
      </button>
    </div>

    <div class="home__nav" aria-hidden="true">
      <el-icon :size="15"><Back /></el-icon>
      <i class="home__nav-home" />
      <i class="home__nav-square" />
    </div>
  </div>
</template>

<style scoped lang="scss">
.home {
  position: relative;
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
}

.home__wallpaper {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    160deg,
    color-mix(in srgb, var(--color-primary) 6%, var(--color-bg-container)) 0%,
    color-mix(in srgb, var(--color-primary) 22%, var(--color-bg-container)) 100%
  );
}

.home__shape {
  position: absolute;
  background: color-mix(in srgb, var(--color-primary) 24%, transparent);
}

.home__shape--one {
  top: 14%;
  right: -24%;
  width: 78%;
  height: 44%;
  clip-path: polygon(100% 0, 100% 100%, 0 58%);
}

.home__shape--two {
  bottom: -12%;
  left: -18%;
  width: 82%;
  height: 52%;
  clip-path: polygon(0 22%, 100% 100%, 0 100%);
  background: color-mix(in srgb, var(--color-primary) 32%, transparent);
}

.home__shape--three {
  right: -6%;
  bottom: 26%;
  width: 34%;
  height: 22%;
  clip-path: polygon(0 0, 100% 100%, 100% 100%, 18% 100%);
  background: color-mix(in srgb, var(--color-primary) 18%, transparent);
}

.home__content {
  position: relative;
  z-index: 1;
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  padding-top: 42px;
}

.home__clock {
  margin: 0;
  color: var(--color-text);
  font-size: 52px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  letter-spacing: -1px;
  line-height: 1.1;
}

.home__date {
  margin: 14px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
}

.home__dots {
  display: flex;
  gap: 5px;
  margin-top: auto;
  margin-bottom: 14px;
}

.home__dots i {
  width: 5px;
  height: 5px;
  background: var(--color-text-placeholder);
  border-radius: 50%;
}

.home__dots i:first-child {
  background: var(--color-text-secondary);
}

.home__dock {
  position: relative;
  z-index: 1;
  display: flex;
  gap: 18px;
  align-items: flex-end;
  justify-content: center;
  padding: 0 12px 14px;
}

.home__app {
  display: flex;
  flex-direction: column;
  gap: 6px;
  align-items: center;
  padding: 0;
  background: transparent;
  border: none;
  cursor: pointer;
}

.home__app-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 46px;
  height: 46px;
  color: var(--color-on-primary);
  border-radius: 13px;
  box-shadow: var(--shadow-base);
  transition: transform 0.16s ease;
}

.home__app:active .home__app-icon {
  transform: scale(0.94);
}

.home__app-icon--phone {
  background: var(--color-success);
}

.home__app-icon--message {
  background: var(--chart-3);
}

.home__app-icon--browser {
  color: var(--chart-2);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
}

.home__app-label {
  color: var(--color-text);
  font-size: 11px;
}

.home__nav {
  position: relative;
  z-index: 1;
  display: flex;
  gap: 28px;
  align-items: center;
  justify-content: center;
  height: 30px;
  color: var(--color-text-secondary);
}

.home__nav-home {
  width: 34px;
  height: 8px;
  background: color-mix(in srgb, var(--color-text-secondary) 70%, transparent);
  border: 1px solid var(--color-text-secondary);
  border-radius: 4px;
}

.home__nav-square {
  width: 10px;
  height: 10px;
  border: 1px solid var(--color-text-secondary);
  border-radius: 2px;
}
</style>

<script setup lang="ts">
import type { MobileDemoCallKind, MobileDemoRecentCall } from '../types/mobile-demo'
import { Clock, Close, Delete, Grid, PhoneFilled } from '@element-plus/icons-vue'
import { computed, onBeforeUnmount, ref } from 'vue'
import { playDemoKeyTone } from '../composables/useDemoSound'

interface Props {
  /** 最近通话示例 */
  recentCalls: MobileDemoRecentCall[]
  /** 演示声音是否开启 */
  soundOn: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  back: []
}>()

const KEYS = [
  { value: '1', letters: '' },
  { value: '2', letters: 'ABC' },
  { value: '3', letters: 'DEF' },
  { value: '4', letters: 'GHI' },
  { value: '5', letters: 'JKL' },
  { value: '6', letters: 'MNO' },
  { value: '7', letters: 'PQRS' },
  { value: '8', letters: 'TUV' },
  { value: '9', letters: 'WXYZ' },
  { value: '*', letters: '' },
  { value: '0', letters: '+' },
  { value: '#', letters: '' },
]

const CALL_KIND_LABELS: Record<MobileDemoCallKind, string> = {
  in: '呼入',
  out: '呼出',
  missed: '未接',
}

const number = ref('')
const tab = ref<'keypad' | 'recent'>('keypad')
const error = ref('')
const callState = ref<'idle' | 'calling' | 'talking'>('idle')
const callSeconds = ref(0)

const callTimerText = computed(() => {
  const minutes = String(Math.floor(callSeconds.value / 60)).padStart(2, '0')
  const seconds = String(callSeconds.value % 60).padStart(2, '0')
  return `${minutes}:${seconds}`
})

let errorTimer: ReturnType<typeof setTimeout> | undefined
let connectTimer: ReturnType<typeof setTimeout> | undefined
let secondTimer: ReturnType<typeof setInterval> | undefined

function resetTimers() {
  if (errorTimer) {
    clearTimeout(errorTimer)
    errorTimer = undefined
  }
  if (connectTimer) {
    clearTimeout(connectTimer)
    connectTimer = undefined
  }
  if (secondTimer) {
    clearInterval(secondTimer)
    secondTimer = undefined
  }
}

function handleKey(value: string) {
  if (number.value.length >= 15) {
    return
  }
  number.value += value
  error.value = ''
  if (props.soundOn) {
    playDemoKeyTone()
  }
}

function backspace() {
  number.value = number.value.slice(0, -1)
  error.value = ''
}

function startCall() {
  if (!number.value) {
    error.value = '请输入号码后再拨打'
    if (errorTimer) {
      clearTimeout(errorTimer)
    }
    errorTimer = setTimeout(() => {
      error.value = ''
    }, 1800)
    return
  }
  if (props.soundOn) {
    playDemoKeyTone()
  }
  callState.value = 'calling'
  callSeconds.value = 0
  connectTimer = setTimeout(() => {
    callState.value = 'talking'
    secondTimer = setInterval(() => {
      callSeconds.value += 1
    }, 1000)
  }, 1800)
}

function endCall() {
  resetTimers()
  callState.value = 'idle'
  callSeconds.value = 0
}

onBeforeUnmount(resetTimers)
</script>

<template>
  <div class="dialer">
    <header class="app-head">
      <h3 class="app-head__title">电话</h3>
      <button class="app-head__close" type="button" aria-label="返回桌面" @click="emit('back')">
        <el-icon :size="16"><Close /></el-icon>
      </button>
    </header>

    <div v-if="tab === 'keypad'" class="dialer__body">
      <p class="dialer__number" :class="{ 'dialer__number--placeholder': !number }">
        {{ number || '输入号码' }}
      </p>
      <p class="dialer__error" :class="{ 'dialer__error--visible': error }">{{ error || ' ' }}</p>

      <div class="dialer__keys">
        <button
          v-for="key in KEYS"
          :key="key.value"
          class="dialer__key"
          type="button"
          @click="handleKey(key.value)"
        >
          <span class="dialer__key-value">{{ key.value }}</span>
          <span class="dialer__key-letters">{{ key.letters }}</span>
        </button>
      </div>

      <div class="dialer__call-row">
        <button
          class="dialer__delete"
          type="button"
          :disabled="!number"
          aria-label="删除一位"
          @click="backspace"
        >
          <el-icon :size="17"><Delete /></el-icon>
        </button>
        <button class="dialer__call" type="button" aria-label="拨打" @click="startCall">
          <el-icon :size="21"><PhoneFilled /></el-icon>
        </button>
        <span class="dialer__spacer" />
      </div>
    </div>

    <ul v-else class="dialer__recents">
      <li v-for="call in recentCalls" :key="`${call.name}-${call.time}`" class="dialer__recent">
        <span class="dialer__recent-icon" :class="`dialer__recent-icon--${call.kind}`">
          <el-icon :size="15"><PhoneFilled /></el-icon>
        </span>
        <div class="dialer__recent-body">
          <p class="dialer__recent-name">{{ call.name }}</p>
          <p class="dialer__recent-meta">{{ call.number }} · {{ call.time }}</p>
        </div>
        <span class="dialer__recent-kind" :class="`dialer__recent-kind--${call.kind}`">
          {{ CALL_KIND_LABELS[call.kind] }}
        </span>
      </li>
    </ul>

    <footer class="dialer__tabs">
      <button
        class="dialer__tab"
        :class="{ 'dialer__tab--active': tab === 'keypad' }"
        type="button"
        @click="tab = 'keypad'"
      >
        <el-icon :size="17"><Grid /></el-icon>
        <span>拨号键盘</span>
      </button>
      <button
        class="dialer__tab"
        :class="{ 'dialer__tab--active': tab === 'recent' }"
        type="button"
        @click="tab = 'recent'"
      >
        <el-icon :size="17"><Clock /></el-icon>
        <span>最近通话</span>
      </button>
    </footer>

    <div v-if="callState !== 'idle'" class="dialer__overlay">
      <p class="dialer__overlay-status">{{ callState === 'calling' ? '正在呼叫' : '通话中' }}</p>
      <p class="dialer__overlay-number">{{ number }}</p>
      <p v-if="callState === 'talking'" class="dialer__overlay-timer">{{ callTimerText }}</p>
      <button class="dialer__hangup" type="button" aria-label="挂断" @click="endCall">
        <el-icon :size="22"><PhoneFilled /></el-icon>
      </button>
    </div>
  </div>
</template>

<style scoped lang="scss">
.dialer {
  position: relative;
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
  background: var(--color-bg-container);
}

.app-head {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: space-between;
  padding: 8px 12px 4px;
}

.app-head__title {
  margin: 0;
  color: var(--color-text);
  font-size: 18px;
  font-weight: 700;
}

.app-head__close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  padding: 0;
  color: var(--color-text-secondary);
  background: transparent;
  border: none;
  border-radius: 50%;
  cursor: pointer;
}

.app-head__close:hover {
  background: var(--color-bg-hover);
}

.dialer__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
  padding: 0 12px 6px;
}

.dialer__number {
  margin: 8px 0 0;
  overflow: hidden;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  text-align: center;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dialer__number--placeholder {
  color: var(--color-text-placeholder);
  font-size: 18px;
}

.dialer__error {
  height: 14px;
  margin: 2px 0 4px;
  color: var(--color-danger);
  font-size: 10px;
  text-align: center;
  opacity: 0;
  transition: opacity 0.16s ease;
}

.dialer__error--visible {
  opacity: 1;
}

.dialer__keys {
  display: grid;
  flex: 1;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 7px;
  align-content: start;
}

.dialer__key {
  display: flex;
  flex-direction: column;
  gap: 1px;
  align-items: center;
  justify-content: center;
  height: 50px;
  padding: 0;
  color: var(--color-text);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 8px;
  cursor: pointer;
  transition:
    background-color 0.14s ease,
    transform 0.14s ease;
}

.dialer__key:active {
  background: var(--color-bg-hover);
  transform: scale(0.97);
}

.dialer__key-value {
  font-size: 18px;
  line-height: 1;
}

.dialer__key-letters {
  color: var(--color-text-placeholder);
  font-size: 8px;
  letter-spacing: 1px;
  line-height: 1;
}

.dialer__call-row {
  display: grid;
  flex: none;
  grid-template-columns: 44px 1fr 44px;
  align-items: center;
  margin-top: 10px;
}

.dialer__delete {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  padding: 0;
  color: var(--color-text-secondary);
  background: transparent;
  border: none;
  border-radius: 50%;
  cursor: pointer;
}

.dialer__delete:disabled {
  color: var(--color-text-disabled);
  cursor: default;
}

.dialer__call {
  justify-self: center;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 50px;
  height: 50px;
  padding: 0;
  color: var(--color-on-primary);
  background: var(--color-success);
  border: none;
  border-radius: 50%;
  box-shadow: var(--shadow-base);
  cursor: pointer;
  transition: transform 0.14s ease;
}

.dialer__call:active {
  transform: scale(0.95);
}

.dialer__spacer {
  width: 36px;
}

.dialer__recents {
  flex: 1;
  min-height: 0;
  margin: 0;
  padding: 4px 12px;
  overflow-y: auto;
  list-style: none;
}

.dialer__recent {
  display: flex;
  gap: 10px;
  align-items: center;
  padding: 10px 0;
  border-bottom: 1px solid var(--color-border-light);
}

.dialer__recent-icon {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 50%;
}

.dialer__recent-icon--in {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.dialer__recent-icon--out {
  color: var(--color-text-secondary);
  background: var(--color-bg-muted);
}

.dialer__recent-icon--missed {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.dialer__recent-body {
  flex: 1;
  min-width: 0;
}

.dialer__recent-name {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.dialer__recent-meta {
  margin: 3px 0 0;
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.dialer__recent-kind {
  flex: none;
  color: var(--color-text-secondary);
  font-size: 10px;
}

.dialer__recent-kind--missed {
  color: var(--color-danger);
}

.dialer__tabs {
  display: grid;
  flex: none;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  border-top: 1px solid var(--color-border);
}

.dialer__tab {
  display: flex;
  flex-direction: column;
  gap: 3px;
  align-items: center;
  justify-content: center;
  padding: 7px 0;
  color: var(--color-text-secondary);
  font-size: 10px;
  background: transparent;
  border: none;
  cursor: pointer;
}

.dialer__tab--active {
  color: var(--color-primary);
}

.dialer__overlay {
  position: absolute;
  inset: 0;
  z-index: 3;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: color-mix(in srgb, var(--color-text) 88%, transparent);
  backdrop-filter: blur(2px);
}

.dialer__overlay-status {
  margin: 0;
  color: var(--color-text-inverse);
  font-size: var(--font-size-sm);
  opacity: 0.8;
}

.dialer__overlay-number {
  margin: 10px 0 0;
  color: var(--color-text-inverse);
  font-size: 22px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.dialer__overlay-timer {
  margin: 6px 0 0;
  color: var(--color-text-inverse);
  font-size: var(--font-size-xs);
  font-variant-numeric: tabular-nums;
}

.dialer__hangup {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  margin-top: 26px;
  padding: 0;
  color: var(--color-on-primary);
  background: var(--color-danger);
  border: none;
  border-radius: 50%;
  cursor: pointer;
  transform: rotate(135deg);
}
</style>

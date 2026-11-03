<script setup lang="ts">
import type { MobileDemoMessage } from '../types/mobile-demo'
import { ChatDotRound, Close, Promotion } from '@element-plus/icons-vue'
import { nextTick, ref, watch } from 'vue'

interface Props {
  /** 当前角色的会诊短信 */
  message: MobileDemoMessage
}

interface Bubble {
  id: number
  side: 'in' | 'out'
  text: string
  time: string
}

const props = defineProps<Props>()

const emit = defineEmits<{
  back: []
}>()

const QUICK_REPLIES = ['已收到，马上处理', '请补充患者信息']

const bubbles = ref<Bubble[]>([])
const draft = ref('')
const threadRef = ref<HTMLElement | null>(null)

let bubbleSequence = 0

function nowText() {
  const now = new Date()
  return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
}

function resetThread() {
  bubbleSequence = 1
  bubbles.value = [
    { id: bubbleSequence, side: 'in', text: props.message.body, time: props.message.time },
  ]
}

async function scrollToBottom() {
  await nextTick()
  const thread = threadRef.value
  if (thread) {
    thread.scrollTop = thread.scrollHeight
  }
}

function send(text: string) {
  const content = text.trim()
  if (!content) {
    return
  }
  bubbleSequence += 1
  bubbles.value.push({ id: bubbleSequence, side: 'out', text: content, time: nowText() })
  draft.value = ''
  void scrollToBottom()
}

watch(() => props.message, resetThread, { immediate: true })
</script>

<template>
  <div class="messages">
    <header class="app-head">
      <h3 class="app-head__title">信息</h3>
      <button class="app-head__close" type="button" aria-label="返回桌面" @click="emit('back')">
        <el-icon :size="16"><Close /></el-icon>
      </button>
    </header>

    <div class="messages__contact">
      <span class="messages__avatar">
        <el-icon :size="17"><ChatDotRound /></el-icon>
      </span>
      <div class="messages__contact-body">
        <p class="messages__contact-name">{{ message.from }}</p>
        <p class="messages__contact-hint">会诊短信 · 已送达</p>
      </div>
      <span class="messages__badge">1</span>
    </div>

    <div ref="threadRef" class="messages__thread">
      <span class="messages__divider">今天</span>

      <div
        v-for="bubble in bubbles"
        :key="bubble.id"
        class="messages__row"
        :class="`messages__row--${bubble.side}`"
      >
        <div class="messages__bubble">
          <p class="messages__text">{{ bubble.text }}</p>
          <span class="messages__time">{{ bubble.time }}</span>
        </div>
      </div>
    </div>

    <div class="messages__quick">
      <button
        v-for="reply in QUICK_REPLIES"
        :key="reply"
        class="messages__quick-item"
        type="button"
        @click="send(reply)"
      >
        {{ reply }}
      </button>
    </div>

    <form class="messages__composer" @submit.prevent="send(draft)">
      <input v-model="draft" class="messages__input" type="text" placeholder="输入短信内容" />
      <button class="messages__send" type="submit" aria-label="发送">
        <el-icon :size="17"><Promotion /></el-icon>
      </button>
    </form>
  </div>
</template>

<style scoped lang="scss">
.messages {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
  background: var(--color-bg-muted);
}

.app-head {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: space-between;
  padding: 8px 12px 4px;
  background: var(--color-bg-muted);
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

.messages__contact {
  display: flex;
  flex: none;
  gap: 9px;
  align-items: center;
  padding: 8px 12px;
  background: var(--color-bg-container);
  border-top: 1px solid var(--color-border-light);
  border-bottom: 1px solid var(--color-border-light);
}

.messages__avatar {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  color: var(--color-primary);
  background: var(--color-primary-soft);
  border-radius: 8px;
}

.messages__contact-body {
  flex: 1;
  min-width: 0;
}

.messages__contact-name {
  margin: 0;
  overflow: hidden;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.messages__contact-hint {
  margin: 3px 0 0;
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.messages__badge {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  min-width: 16px;
  height: 16px;
  color: var(--color-on-primary);
  font-size: 9px;
  background: var(--color-danger);
  border-radius: 999px;
}

.messages__thread {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 10px;
  min-height: 0;
  padding: 10px 12px;
  overflow-y: auto;
}

.messages__divider {
  align-self: center;
  padding: 1px 7px;
  color: var(--color-text-placeholder);
  font-size: 9px;
  background: color-mix(in srgb, var(--color-text-placeholder) 12%, transparent);
  border-radius: 8px;
}

.messages__row {
  display: flex;
}

.messages__row--out {
  justify-content: flex-end;
}

.messages__bubble {
  max-width: 82%;
  padding: 8px 10px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border-light);
  border-radius: 10px;
  box-shadow: var(--shadow-sm);
}

.messages__row--out .messages__bubble {
  background: var(--color-primary);
  border-color: var(--color-primary);
}

.messages__text {
  margin: 0;
  color: var(--color-text);
  font-size: 11px;
  line-height: 1.6;
  white-space: pre-wrap;
  word-break: break-word;
}

.messages__row--out .messages__text {
  color: var(--color-on-primary);
}

.messages__time {
  display: block;
  margin-top: 4px;
  color: var(--color-text-placeholder);
  font-size: 9px;
  text-align: right;
}

.messages__row--out .messages__time {
  color: var(--color-on-brand-muted);
}

.messages__quick {
  display: flex;
  flex: none;
  flex-wrap: wrap;
  gap: 6px;
  padding: 6px 12px;
}

.messages__quick-item {
  padding: 4px 8px;
  color: var(--color-text-secondary);
  font-size: 10px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 999px;
  cursor: pointer;
}

.messages__quick-item:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.messages__composer {
  display: flex;
  flex: none;
  gap: 8px;
  align-items: center;
  padding: 8px 12px 10px;
  background: var(--color-bg-container);
  border-top: 1px solid var(--color-border-light);
}

.messages__input {
  flex: 1;
  min-width: 0;
  height: 32px;
  padding: 0 10px;
  color: var(--color-text);
  font-size: 11px;
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border-light);
  border-radius: 16px;
  outline: none;
}

.messages__input:focus {
  border-color: var(--color-primary-light);
}

.messages__send {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  padding: 0;
  color: var(--color-on-primary);
  background: var(--color-primary);
  border: none;
  border-radius: 50%;
  cursor: pointer;
}
</style>

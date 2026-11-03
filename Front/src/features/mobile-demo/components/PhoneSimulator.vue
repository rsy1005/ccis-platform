<script setup lang="ts">
import type { MobileDemoRole } from '../types/mobile-demo'
import { Close } from '@element-plus/icons-vue'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import PhoneBrowser from './PhoneBrowser.vue'
import PhoneDialer from './PhoneDialer.vue'
import PhoneHomeScreen from './PhoneHomeScreen.vue'
import PhoneMessages from './PhoneMessages.vue'

interface Props {
  /** 当前演示角色 */
  role: MobileDemoRole
  /** 演示声音是否开启 */
  soundOn: boolean
  /** 是否显示移除按钮（多台手机时） */
  removable: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  remove: []
}>()

type PhoneScreen = 'home' | 'dialer' | 'messages' | 'browser'

const WEEK_LABELS = ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六']

const screen = ref<PhoneScreen>('home')
const now = ref(new Date())

let clockTimer: ReturnType<typeof setInterval> | undefined

const timeText = computed(() => {
  const hours = String(now.value.getHours()).padStart(2, '0')
  const minutes = String(now.value.getMinutes()).padStart(2, '0')
  return `${hours}:${minutes}`
})

const dateText = computed(
  () => `${now.value.getMonth() + 1}月${now.value.getDate()}日${WEEK_LABELS[now.value.getDay()]}`,
)

watch(
  () => props.role.key,
  () => {
    screen.value = 'home'
  },
)

onMounted(() => {
  now.value = new Date()
  clockTimer = setInterval(() => {
    now.value = new Date()
  }, 30_000)
})

onBeforeUnmount(() => {
  if (clockTimer) {
    clearInterval(clockTimer)
  }
})
</script>

<template>
  <div class="phone">
    <div class="phone__screen">
      <div class="phone__camera" aria-hidden="true" />
      <div class="phone__status">
        <span class="phone__status-time">{{ timeText }}</span>
        <div class="phone__status-right">
          <span class="phone__signal" aria-hidden="true"><i /><i /><i /><i /></span>
          <span class="phone__network">5G</span>
          <span class="phone__battery" aria-hidden="true"><i /></span>
        </div>
      </div>

      <PhoneHomeScreen
        v-if="screen === 'home'"
        :time-text="timeText"
        :date-text="dateText"
        @open="screen = $event"
      />
      <PhoneDialer
        v-else-if="screen === 'dialer'"
        :recent-calls="role.recentCalls"
        :sound-on="soundOn"
        @back="screen = 'home'"
      />
      <PhoneMessages
        v-else-if="screen === 'messages'"
        :message="role.message"
        @back="screen = 'home'"
      />
      <PhoneBrowser v-else @back="screen = 'home'" />
    </div>

    <button
      v-if="removable"
      class="phone__remove"
      type="button"
      aria-label="移除这台手机"
      @click="emit('remove')"
    >
      <el-icon :size="12"><Close /></el-icon>
    </button>
  </div>
</template>

<style scoped lang="scss">
.phone {
  position: relative;
  flex: none;
  width: 270px;
  height: 488px;
  padding: 5px;
  background: var(--color-bg-container);
  border: 2px solid var(--color-border-strong);
  border-radius: 26px;
  box-shadow: var(--shadow-lg);
}

.phone__screen {
  position: relative;
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
  background: var(--color-bg-container);
  border-radius: 21px;
}

.phone__camera {
  position: absolute;
  top: 6px;
  left: 50%;
  z-index: 4;
  width: 6px;
  height: 6px;
  background: var(--color-text);
  border-radius: 50%;
  transform: translateX(-50%);
}

.phone__status {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: space-between;
  height: 26px;
  padding: 0 12px;
  color: var(--color-text);
  font-size: 9px;
  font-variant-numeric: tabular-nums;
}

.phone__status-right {
  display: flex;
  gap: 4px;
  align-items: center;
}

.phone__signal {
  display: flex;
  gap: 1px;
  align-items: flex-end;
  height: 8px;
}

.phone__signal i {
  width: 2px;
  background: var(--color-text);
  border-radius: 1px;
}

.phone__signal i:nth-child(1) {
  height: 3px;
}

.phone__signal i:nth-child(2) {
  height: 5px;
}

.phone__signal i:nth-child(3) {
  height: 7px;
}

.phone__signal i:nth-child(4) {
  height: 8px;
}

.phone__network {
  font-size: 8px;
  font-weight: 600;
}

.phone__battery {
  position: relative;
  width: 15px;
  height: 8px;
  padding: 1px;
  border: 1px solid var(--color-text-secondary);
  border-radius: 2px;
}

.phone__battery::after {
  position: absolute;
  top: 2px;
  right: -2px;
  width: 1px;
  height: 3px;
  background: var(--color-text-secondary);
  border-radius: 0 1px 1px 0;
  content: '';
}

.phone__battery i {
  display: block;
  width: 70%;
  height: 100%;
  background: var(--color-text);
  border-radius: 1px;
}

.phone__remove {
  position: absolute;
  top: -7px;
  right: -7px;
  z-index: 5;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  padding: 0;
  color: var(--color-text-secondary);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 50%;
  box-shadow: var(--shadow-sm);
  cursor: pointer;
}

.phone__remove:hover {
  color: var(--color-danger);
  border-color: var(--color-danger);
}
</style>

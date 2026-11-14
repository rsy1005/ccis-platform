<script setup lang="ts">
import { ArrowDown, Bell } from '@element-plus/icons-vue'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { clearSession } from '@/app/session'
import MobileDemoPanel from '@/features/mobile-demo/MobileDemoPanel.vue'
import { useMessageCenterStore } from '@/stores/message-center-store'
import { useUserStore } from '@/stores/user-store'
import { formatDate } from '@/utils/format-date'

/** 未读数轮询间隔：3 秒是演示可感知「即时」的下限，再快收益低、请求量翻倍 */
const INBOX_REFRESH_MS = 3_000

const router = useRouter()
const userStore = useUserStore()
const messageStore = useMessageCenterStore()
const now = ref(new Date())
const mobileDemoVisible = ref(false)
let timer: ReturnType<typeof setInterval> | undefined
let inboxTimer: ReturnType<typeof setInterval> | undefined

const clockText = computed(() => formatDate(now.value, 'YYYY/MM/DD HH:mm:ss'))
const displayName = computed(() => userStore.profile?.name ?? '未登录')
const unreadCount = computed(() => messageStore.unreadCount)

/** 铃铛作为消息中心入口，未读数来自消息中心共享状态 */
function openMessages() {
  void router.push('/warning/messages')
}

onMounted(() => {
  timer = setInterval(() => {
    now.value = new Date()
  }, 1000)
  void messageStore.loadMessages()
  inboxTimer = setInterval(() => {
    // 顶栏只关心红点：轮询仅拉未读数（单接口、走服务端缓存），
    // 列表由消息中心页自己刷新，避免每个页面每 10 秒拉一份完整列表
    void messageStore.refreshUnreadCount().catch(() => {
      // 轮询失败不打扰用户，下一轮自然重试
    })
  }, INBOX_REFRESH_MS)
})

onUnmounted(() => {
  if (timer !== undefined) {
    clearInterval(timer)
  }
  if (inboxTimer !== undefined) {
    clearInterval(inboxTimer)
  }
})

async function handleCommand(command: string) {
  if (command !== 'logout') {
    return
  }
  clearSession()
  await router.replace({ name: 'login' })
}
</script>

<template>
  <header class="app-header">
    <div class="header-left">
      <span class="project-name">华西·一体化指挥中心</span>
      <span class="time">{{ clockText }}</span>
    </div>
    <div class="header-right">
      <div class="header-inbox">
        <button
          type="button"
          class="inbox-trigger"
          aria-label="消息中心"
          title="消息中心"
          @click="openMessages"
        >
          <el-icon :size="22"><Bell /></el-icon>
          <span v-if="unreadCount > 0" class="inbox-trigger__badge">
            {{ unreadCount > 99 ? '99+' : unreadCount }}
          </span>
        </button>
      </div>

      <button type="button" class="header-action" @click="mobileDemoVisible = true">
        手机端演示
      </button>
      <el-dropdown @command="handleCommand">
        <span class="identity">
          身份：{{ displayName }}
          <el-icon><ArrowDown /></el-icon>
        </span>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item command="logout"> 退出登录 </el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </div>
  </header>

  <MobileDemoPanel v-model="mobileDemoVisible" />
</template>

<style scoped lang="scss">
.app-header {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: space-between;
  height: var(--layout-header-height);
  padding: 0 20px;
  color: var(--layout-chrome-text);
  background: var(--layout-chrome-gradient);
  border-bottom: 1px solid var(--layout-chrome-border);
  box-shadow: 0 1px var(--color-shadow-soft);
}

.header-left,
.header-right,
.identity {
  display: flex;
  align-items: center;
}

.header-left {
  gap: 24px;
  align-items: baseline;
}

.header-right {
  gap: 24px;
}

.project-name {
  font-size: 16px;
  font-weight: 600;
}

.time {
  color: var(--layout-chrome-text-muted);
  font-variant-numeric: tabular-nums;
  font-size: 14px;
}

.header-action {
  padding: 0;
  color: inherit;
  font: inherit;
  font-size: 14px;
  white-space: nowrap;
  background: transparent;
  border: none;
  cursor: pointer;
  opacity: 0.92;
}

.header-action:hover {
  text-decoration: underline;
}

.identity {
  gap: 4px;
  color: inherit;
  font-size: 14px;
  cursor: pointer;
}

.header-inbox {
  position: relative;
  display: flex;
  align-items: center;
}

.inbox-trigger {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  padding: 0;
  color: var(--layout-chrome-text);
  background: var(--color-chrome-tint-soft);
  border: 1px solid var(--color-chrome-border);
  border-radius: 50%;
  cursor: pointer;
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease,
    transform 0.18s ease;
}

.inbox-trigger:hover {
  background: var(--layout-chrome-hover-bg);
  border-color: var(--color-chrome-tint-hover);
}

.inbox-trigger:active {
  transform: translateY(1px);
}

.inbox-trigger__badge {
  position: absolute;
  top: -4px;
  right: -6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  color: #fff;
  font-size: 10px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  line-height: 1;
  background: var(--color-danger);
  border: 2px solid var(--color-chrome-active-from);
  border-radius: 999px;
  box-shadow: var(--shadow-sm);
}

@media (width <= 900px) {
  .app-header {
    padding: 0 12px;
  }

  .header-right {
    gap: var(--spacing-md);
  }

  .time {
    display: none;
  }
}

@media (width <= 640px) {
  .header-left {
    min-width: 0;
  }

  .project-name {
    min-width: 0;
    overflow: hidden;
    font-size: 14px;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .identity {
    white-space: nowrap;
  }
}
</style>

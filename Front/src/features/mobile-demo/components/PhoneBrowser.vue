<script setup lang="ts">
import { Back, Compass, CopyDocument, Grid, Refresh } from '@element-plus/icons-vue'
import { onBeforeUnmount, ref } from 'vue'

const emit = defineEmits<{
  back: []
}>()

const address = ref('about:blank')
const draft = ref('')
const openedUrl = ref('')
const copied = ref(false)
const refreshing = ref(false)

let copyTimer: ReturnType<typeof setTimeout> | undefined
let refreshTimer: ReturnType<typeof setTimeout> | undefined

function openAddress(value: string) {
  const target = value.trim()
  if (!target) {
    return
  }
  address.value = target
  openedUrl.value = target
  draft.value = ''
}

function resetTab() {
  address.value = 'about:blank'
  openedUrl.value = ''
}

async function copyAddress() {
  try {
    await navigator.clipboard.writeText(address.value)
  } catch {
    // 演示环境无剪贴板权限时仍给出反馈
  }
  copied.value = true
  if (copyTimer) {
    clearTimeout(copyTimer)
  }
  copyTimer = setTimeout(() => {
    copied.value = false
  }, 1500)
}

function refresh() {
  refreshing.value = true
  if (refreshTimer) {
    clearTimeout(refreshTimer)
  }
  refreshTimer = setTimeout(() => {
    refreshing.value = false
  }, 400)
}

function handleNavBack() {
  if (openedUrl.value) {
    resetTab()
    return
  }
  emit('back')
}

onBeforeUnmount(() => {
  if (copyTimer) {
    clearTimeout(copyTimer)
  }
  if (refreshTimer) {
    clearTimeout(refreshTimer)
  }
})
</script>

<template>
  <div class="browser">
    <header class="browser__bar">
      <button class="browser__icon" type="button" aria-label="返回桌面" @click="emit('back')">
        <el-icon :size="16"><Back /></el-icon>
      </button>

      <label class="browser__address">
        <el-icon :size="13"><Compass /></el-icon>
        <input
          v-model="address"
          class="browser__address-input"
          type="text"
          aria-label="地址栏"
          @keyup.enter="openAddress(address)"
        />
      </label>

      <button
        class="browser__icon"
        :class="{ 'browser__icon--spin': refreshing }"
        type="button"
        aria-label="刷新"
        @click="refresh"
      >
        <el-icon :size="16"><Refresh /></el-icon>
      </button>

      <button class="browser__icon" type="button" aria-label="标签页">
        <el-icon :size="16"><Grid /></el-icon>
      </button>
    </header>

    <div v-if="!openedUrl" class="browser__blank">
      <div class="browser__current">
        <span class="browser__current-url">{{ address }}</span>
        <button class="browser__copy" type="button" @click="copyAddress">
          <el-icon :size="12"><CopyDocument /></el-icon>
          {{ copied ? '已复制' : '复制地址' }}
        </button>
      </div>

      <div class="browser__hero">
        <span class="browser__hero-icon">
          <el-icon :size="34"><Compass /></el-icon>
        </span>
        <p class="browser__hero-title">浏览器</p>
        <p class="browser__hero-hint">新标签页</p>
      </div>
    </div>

    <div v-else class="browser__page">
      <div class="browser__page-head">
        <span>华西 · 一体化指挥中心</span>
        <small>演示页面</small>
      </div>
      <div class="browser__page-body">
        <p class="browser__page-title">网页已打开</p>
        <p class="browser__page-url">{{ openedUrl }}</p>
        <p class="browser__page-note">
          手机端演示仅展示页面切换效果，真实业务页面在指挥中心主界面查看。
        </p>
        <button class="browser__page-reset" type="button" @click="resetTab">返回新标签页</button>
      </div>
    </div>

    <div class="browser__bottom">
      <form v-if="!openedUrl" class="browser__search" @submit.prevent="openAddress(draft)">
        <el-icon :size="15"><Compass /></el-icon>
        <input v-model="draft" type="text" placeholder="搜索或输入网址" />
      </form>
      <p v-else class="browser__bottom-hint">{{ openedUrl }}</p>
    </div>

    <div class="browser__nav" aria-hidden="true">
      <button type="button" class="browser__nav-back" aria-label="返回" @click="handleNavBack">
        <el-icon :size="15"><Back /></el-icon>
      </button>
      <i class="browser__nav-home" />
      <i class="browser__nav-square" />
    </div>
  </div>
</template>

<style scoped lang="scss">
.browser {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
  background: var(--color-bg-muted);
}

.browser__bar {
  display: flex;
  flex: none;
  gap: 5px;
  align-items: center;
  padding: 8px 8px 6px;
  background: var(--color-bg-container);
  border-bottom: 1px solid var(--color-border-light);
}

.browser__icon {
  display: inline-flex;
  flex: none;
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
  transition: transform 0.3s ease;
}

.browser__icon:hover {
  background: var(--color-bg-hover);
}

.browser__icon--spin {
  transform: rotate(360deg);
}

.browser__address {
  display: flex;
  flex: 1;
  gap: 5px;
  align-items: center;
  min-width: 0;
  height: 28px;
  padding: 0 9px;
  color: var(--color-text-secondary);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: 14px;
}

.browser__address-input {
  flex: 1;
  min-width: 0;
  padding: 0;
  color: var(--color-text);
  font-size: 10px;
  background: transparent;
  border: none;
  outline: none;
}

.browser__blank {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
  padding: 8px 8px 0;
}

.browser__current {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
  padding: 8px 10px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border-light);
  border-radius: 8px;
}

.browser__current-url {
  overflow: hidden;
  color: var(--color-text-secondary);
  font-size: 10px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.browser__copy {
  display: inline-flex;
  flex: none;
  gap: 4px;
  align-items: center;
  padding: 2px 0;
  color: var(--color-primary);
  font-size: 10px;
  background: transparent;
  border: none;
  cursor: pointer;
}

.browser__copy:hover {
  text-decoration: underline;
}

.browser__hero {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding-bottom: 26px;
}

.browser__hero-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 64px;
  height: 64px;
  color: var(--chart-2);
  border: 2px solid var(--chart-2);
  border-radius: 50%;
}

.browser__hero-title {
  margin: 14px 0 0;
  color: var(--color-text);
  font-size: 20px;
  font-weight: 700;
}

.browser__hero-hint {
  margin: 4px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.browser__page {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
  margin: 8px 8px 0;
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border-light);
  border-radius: 8px;
}

.browser__page-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  color: var(--color-on-primary);
  font-size: 11px;
  font-weight: 600;
  background: var(--gradient-chrome);
}

.browser__page-head small {
  font-size: 9px;
  font-weight: 400;
  opacity: 0.85;
}

.browser__page-body {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 16px;
  text-align: center;
}

.browser__page-title {
  margin: 0;
  color: var(--color-text);
  font-size: 17px;
  font-weight: 600;
}

.browser__page-url {
  max-width: 100%;
  margin: 8px 0 0;
  overflow: hidden;
  color: var(--color-text-secondary);
  font-size: 10px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.browser__page-note {
  margin: 12px 0 0;
  color: var(--color-text-placeholder);
  font-size: 10px;
  line-height: 1.6;
}

.browser__page-reset {
  margin-top: 16px;
  padding: 5px 12px;
  color: var(--color-primary);
  font-size: 10px;
  background: var(--color-primary-soft);
  border: 1px solid var(--color-primary-light);
  border-radius: 12px;
  cursor: pointer;
}

.browser__bottom {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: center;
  padding: 8px 12px;
}

.browser__search {
  display: flex;
  flex: 1;
  gap: 7px;
  align-items: center;
  height: 34px;
  padding: 0 13px;
  color: var(--color-text-placeholder);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border-light);
  border-radius: 17px;
}

.browser__search input {
  flex: 1;
  min-width: 0;
  color: var(--color-text);
  font-size: 10px;
  background: transparent;
  border: none;
  outline: none;
}

.browser__bottom-hint {
  margin: 0;
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 9px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.browser__nav {
  display: flex;
  flex: none;
  gap: 28px;
  align-items: center;
  justify-content: center;
  height: 30px;
  background: var(--color-bg-container);
  border-top: 1px solid var(--color-border-light);
}

.browser__nav-back {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  padding: 0;
  color: var(--color-text-secondary);
  background: transparent;
  border: none;
  cursor: pointer;
}

.browser__nav-home {
  width: 34px;
  height: 8px;
  background: color-mix(in srgb, var(--color-text-secondary) 70%, transparent);
  border: 1px solid var(--color-text-secondary);
  border-radius: 4px;
}

.browser__nav-square {
  width: 10px;
  height: 10px;
  border: 1px solid var(--color-text-secondary);
  border-radius: 2px;
}
</style>

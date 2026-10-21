<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

// 一级顶部主菜单：直接由路由表的一级 children 生成
const modules = computed(() => router.options.routes.find((item) => item.path === '/')?.children ?? [])

// 当前所属模块由 meta.topNav 决定，用于高亮顶部一级菜单
const activeTopNav = computed(() => route.meta.topNav)
const activeModule = computed(() =>
  modules.value.find((item) => (item.meta?.topNav ?? item.path) === activeTopNav.value),
)

// 二级平铺菜单：当前模块下的所有子页面
const subMenus = computed(() => activeModule.value?.children ?? [])

const topNavIndex = computed(() => (activeModule.value ? `/${activeModule.value.path}` : ''))

function subMenuIndex(childPath) {
  return `/${activeModule.value.path}/${childPath}`
}

function handleLogout() {
  router.push('/login')
}
</script>

<template>
  <el-container class="layout">
    <el-header class="topbar">
      <div class="logo">危急重症救治一体化系统</div>

      <el-menu
        :default-active="topNavIndex"
        mode="horizontal"
        :ellipsis="false"
        router
        class="top-menu"
      >
        <el-menu-item v-for="module in modules" :key="module.path" :index="`/${module.path}`">
          {{ module.meta.title }}
        </el-menu-item>
      </el-menu>

      <el-button link class="logout-btn" @click="handleLogout">退出登录</el-button>
    </el-header>

    <div v-if="subMenus.length" class="subnav">
      <el-menu
        :default-active="route.path"
        mode="horizontal"
        :ellipsis="false"
        router
        class="sub-menu"
      >
        <el-menu-item v-for="child in subMenus" :key="child.path" :index="subMenuIndex(child.path)">
          {{ child.meta.title }}
        </el-menu-item>
      </el-menu>
    </div>

    <el-main :class="{ 'no-padding': route.meta.fullscreen }">
      <router-view />
    </el-main>
  </el-container>
</template>

<style scoped>
.layout {
  height: 100%;
}

.topbar {
  display: flex;
  align-items: center;
  gap: 24px;
  background-color: var(--eccis-primary);
}

.logo {
  flex-shrink: 0;
  font-size: 25px;
  font-weight: 600;
  white-space: nowrap;
  color: #fff;
}

.top-menu {
  flex: 1;
  border-bottom: none;
  --el-menu-bg-color: transparent;
  --el-menu-text-color: rgba(255, 255, 255, 0.85);
  --el-menu-active-color: #fff;
  --el-menu-hover-bg-color: rgba(255, 255, 255, 0.14);
}

.top-menu :deep(.el-menu-item) {
  color: rgba(255, 255, 255, 0.85);
}

.top-menu :deep(.el-menu-item:hover) {
  background-color: rgba(255, 255, 255, 0.14);
  color: #fff;
}

.top-menu :deep(.el-menu-item.is-active) {
  color: #fff;
  background-color: rgba(255, 255, 255, 0.18);
  border-bottom-color: #fff;
}

.logout-btn {
  color: rgba(255, 255, 255, 0.85);
}

.logout-btn:hover {
  color: #fff;
}

.subnav {
  background-color: #fff;
  border-bottom: 1px solid var(--eccis-border);
  padding: 0 20px;
}

.sub-menu {
  border-bottom: none;
  --el-menu-bg-color: transparent;
  --el-menu-text-color: var(--eccis-text-secondary);
  --el-menu-active-color: var(--eccis-primary);
  --el-menu-hover-bg-color: #eef3f1;
}

.sub-menu :deep(.el-menu-item) {
  height: 44px;
  line-height: 44px;
  font-size: 14px;
}

.sub-menu :deep(.el-menu-item.is-active) {
  border-bottom-color: var(--eccis-primary);
  font-weight: 600;
}

.el-main {
  background-color: var(--eccis-bg);
}

.el-main.no-padding {
  padding: 0;
}
</style>

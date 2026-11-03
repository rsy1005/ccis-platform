<script setup lang="ts">
import zhCn from 'element-plus/es/locale/lang/zh-cn'
import { useRequestLoading } from '@/utils/request'

const { loading } = useRequestLoading()
</script>

<template>
  <el-config-provider :locale="zhCn">
    <div v-show="loading" class="app-request-bar" />
    <router-view />
  </el-config-provider>
</template>

<style scoped lang="scss">
.app-request-bar {
  position: fixed;
  top: 0;
  right: 0;
  left: 0;
  z-index: 3000;
  height: 2px;
  background: var(--color-primary);
}
</style>

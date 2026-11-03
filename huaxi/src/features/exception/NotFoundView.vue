<script setup lang="ts">
import { useRouter } from 'vue-router'

const router = useRouter()

function goHome() {
  void router.push('/dispatch')
}
</script>

<template>
  <section class="exception-page">
    <el-result icon="warning" title="页面不存在" sub-title="请检查地址，或返回工作台。">
      <template #extra>
        <el-button type="primary" @click="goHome"> 返回工作台 </el-button>
      </template>
    </el-result>
  </section>
</template>

<style scoped lang="scss">
.exception-page {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  background: var(--color-bg-page);
}
</style>

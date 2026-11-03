<script setup lang="ts">
import AppHeader from '@/app/layouts/AppHeader.vue'
import PageChrome from '@/app/layouts/PageChrome.vue'
import PrimaryNav from '@/app/layouts/PrimaryNav.vue'
</script>

<template>
  <div class="command-layout">
    <AppHeader />
    <PrimaryNav />
    <PageChrome />
    <main class="command-main">
      <router-view />
    </main>
  </div>
</template>

<style scoped lang="scss">
.command-layout {
  display: flex;
  flex-direction: column;
  height: 100%;
}

.command-main {
  flex: 1;
  min-height: 0;
  overflow: auto;
  background: var(--layout-main-bg);
}
</style>

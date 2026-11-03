<script setup lang="ts">
import { ArrowLeft } from '@element-plus/icons-vue'
import { useBackNavigation } from '@/composables/useBackNavigation'

const { target, label, goBack } = useBackNavigation()
</script>

<template>
  <el-button v-if="target" class="page-back" text :icon="ArrowLeft" @click="goBack">
    {{ label }}
  </el-button>
</template>

<style scoped lang="scss">
.page-back {
  padding-left: 0;
  font-size: var(--font-size-base);
  color: var(--color-text-secondary);
}
</style>

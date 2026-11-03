<script setup lang="ts">
const emit = defineEmits<{
  search: []
  reset: []
}>()
</script>

<template>
  <el-form class="search-form" inline @submit.prevent="emit('search')">
    <slot />
    <el-form-item>
      <el-button type="primary" native-type="submit"> 查询 </el-button>
      <el-button native-type="button" @click="emit('reset')"> 重置 </el-button>
    </el-form-item>
  </el-form>
</template>

<style scoped lang="scss">
.search-form {
  margin-bottom: var(--spacing-md);
  padding: var(--spacing-lg) var(--spacing-lg) 0;
  background: var(--color-bg-container);
  border-radius: var(--border-radius-base);
}
</style>

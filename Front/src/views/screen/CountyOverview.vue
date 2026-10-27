<template>
  <div class="screen">
    <el-empty description="县域指挥概览大屏待建设" />
  </div>
</template>

<style scoped>
.screen {
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(circle at 50% 0%, #2f5449 0%, #14221c 70%);
}

.screen :deep(.el-empty__description p) {
  color: #8aafa4;
}
</style>

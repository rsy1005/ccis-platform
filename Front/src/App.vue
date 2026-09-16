<script setup>
import { ref } from 'vue'
import { ElMessage } from 'element-plus'

const count = ref(0)

function greet() {
  ElMessage.success(`Element Plus 已就绪，当前计数：${count.value}`)
}
</script>

<template>
  <el-container style="height: 100%">
    <el-header height="56px" class="header">
      <span class="title">危急重症救治一体化系统</span>
      <el-tag type="success" size="small">Vue 3 + Vite + Element Plus</el-tag>
    </el-header>

    <el-main>
      <el-card shadow="never" style="max-width: 560px; margin: 40px auto">
        <template #header>环境自检</template>

        <el-space direction="vertical" alignment="start" :size="16">
          <el-alert
            title="前端脚手架已搭建完成，Element Plus 组件可正常渲染。"
            type="success"
            :closable="false"
            show-icon
          />

          <el-space :size="12">
            <el-button type="primary" @click="count++">计数 +1</el-button>
            <el-button @click="greet">弹出提示</el-button>
            <el-button type="danger" plain @click="count = 0">重置</el-button>
          </el-space>

          <el-tag size="large">count = {{ count }}</el-tag>
        </el-space>
      </el-card>
    </el-main>
  </el-container>
</template>

<style scoped>
.header {
  display: flex;
  align-items: center;
  gap: 12px;
  background-color: #fff;
  border-bottom: 1px solid #dcdfe6;
}

.title {
  font-size: 18px;
  font-weight: 600;
}
</style>

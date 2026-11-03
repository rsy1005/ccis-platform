<script setup lang="ts">
const emit = defineEmits<{
  idRecognize: []
  createEvent: []
}>()

const PROCESS_STEPS = [
  '现场 / 120 通话登记',
  '通话结束后同步',
  '短信会诊链接',
  '院前远程会诊',
  '当地处置 / 转诊交接',
]
</script>

<template>
  <aside class="register-aside">
    <div class="aside-actions">
      <el-button size="large" @click="emit('idRecognize')">证件识别</el-button>
      <el-button type="primary" plain size="large" @click="emit('createEvent')">
        创建事件
      </el-button>
    </div>

    <section class="process-card">
      <h2 class="process-card__title">院前接入流程</h2>
      <ol class="process-list">
        <li v-for="(step, index) in PROCESS_STEPS" :key="step" class="process-list__item">
          <span class="process-list__index">{{ index + 1 }}</span>
          <span>{{ step }}</span>
        </li>
      </ol>
      <p class="process-card__note">
        院外服务定位：登记后可在会诊队列中关联患者；现场工作台可继续补录体征与附件。
      </p>
    </section>
  </aside>
</template>

<style scoped lang="scss">
.register-aside {
  min-width: 0;
}

.aside-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-md);
}

.aside-actions :deep(.el-button + .el-button) {
  margin-left: 0;
}

.process-card {
  padding: var(--spacing-xl);
  margin-top: var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.process-card__title {
  margin: 0 0 var(--spacing-lg);
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.process-list {
  display: flex;
  flex-direction: column;
  gap: 18px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.process-list__item {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text);
}

.process-list__index {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text-inverse);
  background: var(--color-secondary);
  border-radius: 50%;
}

.process-card__note {
  padding-top: var(--spacing-lg);
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.7;
  color: var(--color-text-secondary);
  border-top: 1px solid var(--color-border);
}
</style>

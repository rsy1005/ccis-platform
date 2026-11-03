<script setup lang="ts">
import type { RegisterVitalSigns } from '@/features/emergency-dispatch/patient-register/types/registration'
import { ElMessage } from 'element-plus'

const vitalSigns = defineModel<RegisterVitalSigns>({ required: true })

function handleVitalDemo() {
  Object.assign(vitalSigns.value, {
    temperature: 36.8,
    heartRate: 96,
    respiratoryRate: 20,
    systolicPressure: 138,
    diastolicPressure: 86,
    oxygenSaturation: 96,
  })
  ElMessage.info('已填入演示体征数据；外部生命体征系统接入后可自动获取。')
}
</script>

<template>
  <section class="vital-form">
    <header class="vital-form__head">
      <h2 class="vital-form__title">生命体征</h2>
      <el-button link type="primary" @click="handleVitalDemo">填入演示数据</el-button>
    </header>

    <div class="vital-form__grid">
      <el-form-item label="体温（℃）">
        <el-input-number
          v-model="vitalSigns.temperature"
          :min="30"
          :max="45"
          :step="0.1"
          :precision="1"
          controls-position="right"
          placeholder="如 36.8"
        />
      </el-form-item>
      <el-form-item label="心率（次/分）">
        <el-input-number
          v-model="vitalSigns.heartRate"
          :min="20"
          :max="250"
          controls-position="right"
          placeholder="如 96"
        />
      </el-form-item>
      <el-form-item label="呼吸（次/分）">
        <el-input-number
          v-model="vitalSigns.respiratoryRate"
          :min="5"
          :max="80"
          controls-position="right"
          placeholder="如 20"
        />
      </el-form-item>
      <el-form-item label="收缩压（mmHg）">
        <el-input-number
          v-model="vitalSigns.systolicPressure"
          :min="40"
          :max="260"
          controls-position="right"
          placeholder="如 138"
        />
      </el-form-item>
      <el-form-item label="舒张压（mmHg）">
        <el-input-number
          v-model="vitalSigns.diastolicPressure"
          :min="30"
          :max="180"
          controls-position="right"
          placeholder="如 86"
        />
      </el-form-item>
      <el-form-item label="血氧饱和度（%）">
        <el-input-number
          v-model="vitalSigns.oxygenSaturation"
          :min="50"
          :max="100"
          controls-position="right"
          placeholder="如 96"
        />
      </el-form-item>
    </div>

    <p class="vital-form__note">当前体征数据来自外部生命体征系统，系统未接入时可手工补录。</p>
  </section>
</template>

<style scoped lang="scss">
.vital-form {
  margin-top: var(--spacing-xl);
}

.vital-form__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);
}

.vital-form__title {
  margin: 0;
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.vital-form__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px var(--spacing-xl);
}

.vital-form__grid :deep(.el-form-item) {
  margin-bottom: 0;
}

.vital-form__note {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text-secondary);
}

@media (width <= 900px) {
  .vital-form__grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>

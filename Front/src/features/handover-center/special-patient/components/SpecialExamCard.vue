<script setup lang="ts">
import type { SpecialPatientCard } from '@/features/handover-center/types/special-patient'
import { ElMessage } from 'element-plus'

defineProps<{
  missing: number
}>()

const card = defineModel<SpecialPatientCard>('card', { required: true })

const MAX_EXAMS = 6

function addExam() {
  if (card.value.exams.length >= MAX_EXAMS) {
    ElMessage.warning(`最多录入 ${MAX_EXAMS} 条特殊检查`)
    return
  }
  card.value.exams.push('')
}

function updateExam(index: number, value: string) {
  card.value.exams[index] = value
}

function removeExam(index: number) {
  card.value.exams.splice(index, 1)
}

function fillFromLedger() {
  ElMessage.info('暂无台账检查数据')
}
</script>

<template>
  <section class="special-card">
    <header class="special-card__head">
      <h2 class="special-card__title">特殊检查</h2>
      <div class="special-card__actions">
        <el-tag size="small" :type="missing ? 'danger' : 'success'" effect="plain">
          {{ missing ? `缺失 ${missing} 项` : '完整' }}
        </el-tag>
        <el-button text size="small" :disabled="card.exams.length >= MAX_EXAMS" @click="addExam">
          添加检查
        </el-button>
      </div>
    </header>

    <div class="special-card__body">
      <p v-if="card.exams.length === 0" class="special-card__empty">暂无特殊检查，请添加</p>
      <div v-for="(exam, index) in card.exams" :key="index" class="special-exam">
        <el-input
          :model-value="exam"
          size="small"
          maxlength="40"
          :placeholder="`检查 ${index + 1}，如胸部 CT`"
          @update:model-value="(value: string) => updateExam(index, value)"
        />
        <el-button text size="small" @click="fillFromLedger">从台账带入</el-button>
        <el-button text size="small" type="danger" @click="removeExam(index)">删除</el-button>
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.special-card {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.special-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-left: 10px;
  margin-bottom: var(--spacing-md);
  border-left: 3px solid var(--color-primary);
}

.special-card__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.special-card__actions {
  display: flex;
  align-items: center;
  gap: 6px;
}

.special-card__body {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
}

.special-card__empty {
  margin: 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.special-exam {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  gap: 6px;
  align-items: center;
}
</style>

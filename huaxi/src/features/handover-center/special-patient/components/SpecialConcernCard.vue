<script setup lang="ts">
import type { SpecialPatientCard } from '@/features/handover-center/types/special-patient'

const props = defineProps<{
  missing: number
}>()

const card = defineModel<SpecialPatientCard>('card', { required: true })

const MAX_CONCERNS = 3

function addConcern() {
  if (card.value.concerns.length >= MAX_CONCERNS) {
    return
  }
  card.value.concerns.push('')
}

function updateConcern(index: number, value: string) {
  card.value.concerns[index] = value
}

function removeConcern(index: number) {
  card.value.concerns.splice(index, 1)
}
</script>

<template>
  <section class="special-card">
    <header class="special-card__head">
      <h2 class="special-card__title">关注问题</h2>
      <div class="special-card__actions">
        <el-tag v-if="props.missing" size="small" type="danger" effect="plain">
          缺失 {{ props.missing }} 项
        </el-tag>
        <el-tag v-else size="small" type="success" effect="plain">完整</el-tag>
        <el-button
          text
          size="small"
          :disabled="card.concerns.length >= MAX_CONCERNS"
          @click="addConcern"
        >
          添加问题
        </el-button>
      </div>
    </header>

    <div class="special-card__body">
      <p v-if="card.concerns.length === 0" class="special-card__empty">
        <span class="special-card__dot" />关注问题必填（1–3 条）
      </p>
      <div v-for="(concern, index) in card.concerns" :key="index" class="special-concern">
        <el-input
          :model-value="concern"
          type="textarea"
          :rows="2"
          size="small"
          maxlength="120"
          show-word-limit
          :placeholder="`关注问题 ${index + 1}`"
          @update:model-value="(value: string) => updateConcern(index, value)"
        />
        <el-button text size="small" type="danger" @click="removeConcern(index)">删除</el-button>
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
  border-left: 3px solid var(--color-danger);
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
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0;
  font-size: var(--font-size-xs);
  color: var(--color-danger);
}

.special-card__dot {
  width: 6px;
  height: 6px;
  background: var(--color-danger);
  border-radius: 50%;
}

.special-concern {
  display: flex;
  align-items: flex-start;
  gap: 6px;
}

.special-concern .el-textarea {
  flex: 1;
}
</style>

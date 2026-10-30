<script setup lang="ts">
import type { ValidationIssue } from '@/features/handover-center/types/handover-sheet'

interface DiffItem {
  key: string
  sectionKey: string
  text: string
}

interface SpecialPatientRef {
  id: string
  name: string
  bedNo: string
}

defineProps<{
  issues: ValidationIssue[]
  diffs: DiffItem[]
  specialPatients: SpecialPatientRef[]
  specialLoading: boolean
}>()

const emit = defineEmits<{
  locate: [sectionKey: string]
  open: [patientId: string]
}>()

const CODE_LABELS: Record<ValidationIssue['code'], string> = {
  ADMIT_MISMATCH: '新入明细不符',
  LEAVE_MISMATCH: '离开明细不符',
  CURRENT_MISMATCH: '人数勾稽不符',
  SPECIAL_EMPTY: '特殊患者叙述缺失',
  NURSE_UNCONFIRMED: '护理指标未确认',
  SIGN_MISSING: '签名缺失',
  SIGN_EXPIRED: '签名超时',
  REQUIRED_EMPTY: '必填项未填',
}
</script>

<template>
  <div class="shift-aside">
    <section class="shift-aside__card">
      <header class="shift-aside__head">
        <h2 class="shift-aside__title">实时校验</h2>
        <el-tag size="small" :type="issues.length ? 'danger' : 'success'" effect="plain">
          {{ issues.length }} 项
        </el-tag>
      </header>
      <p v-if="issues.length === 0" class="shift-aside__empty">校验通过，未发现问题</p>
      <ul v-else class="shift-aside__list">
        <li v-for="(issue, index) in issues" :key="`${issue.code}-${index}`">
          <button
            type="button"
            class="shift-aside__issue"
            :class="`shift-aside__issue--${issue.severity}`"
            @click="issue.sectionKey && emit('locate', issue.sectionKey)"
          >
            <span class="shift-aside__code">{{ CODE_LABELS[issue.code] }}</span>
            <span class="shift-aside__message">{{ issue.message }}</span>
            <span v-if="issue.sectionKey" class="shift-aside__locate">定位</span>
          </button>
        </li>
      </ul>
    </section>

    <section v-if="diffs.length" class="shift-aside__card">
      <header class="shift-aside__head">
        <h2 class="shift-aside__title">差异提示</h2>
      </header>
      <ul class="shift-aside__list">
        <li v-for="diff in diffs" :key="diff.key">
          <div class="shift-aside__diff">
            <span>{{ diff.text }}</span>
            <el-button text size="small" @click="emit('locate', diff.sectionKey)">定位</el-button>
          </div>
        </li>
      </ul>
    </section>

    <section class="shift-aside__card">
      <header class="shift-aside__head">
        <h2 class="shift-aside__title">特殊患者</h2>
        <el-tag size="small" type="info" effect="plain">{{ specialPatients.length }} 人</el-tag>
      </header>
      <p v-if="specialLoading" class="shift-aside__empty">名单加载中…</p>
      <p v-else-if="specialPatients.length === 0" class="shift-aside__empty">本科室暂无特殊患者</p>
      <ul v-else class="shift-aside__list">
        <li v-for="patient in specialPatients" :key="patient.id">
          <button type="button" class="shift-aside__patient" @click="emit('open', patient.id)">
            <span class="shift-aside__patient-name">{{ patient.name }}</span>
            <span class="shift-aside__patient-bed">{{ patient.bedNo || patient.id }}</span>
          </button>
        </li>
      </ul>
    </section>
  </div>
</template>

<style scoped lang="scss">
.shift-aside {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.shift-aside__card {
  padding: var(--spacing-md);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.shift-aside__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
  border-bottom: 1px solid var(--color-border-light);
}

.shift-aside__title {
  padding-left: 8px;
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
  border-left: 3px solid var(--color-primary);
}

.shift-aside__empty {
  margin: 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.shift-aside__list {
  padding: 0;
  margin: 0;
  list-style: none;
}

.shift-aside__issue {
  display: block;
  width: 100%;
  padding: 8px 10px;
  margin-bottom: 6px;
  text-align: left;
  cursor: pointer;
  background: var(--color-bg-muted);
  border: none;
  border-left: 2px solid var(--color-danger);
  border-radius: var(--border-radius-sm);
}

.shift-aside__issue--warning {
  border-left-color: var(--color-warning);
}

.shift-aside__code {
  display: block;
  font-size: var(--font-size-xs);
  font-weight: 600;
  color: var(--color-danger);
}

.shift-aside__issue--warning .shift-aside__code {
  color: var(--color-warning);
}

.shift-aside__message {
  display: block;
  margin-top: 2px;
  font-size: var(--font-size-xs);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.shift-aside__locate {
  display: block;
  margin-top: 2px;
  font-size: var(--font-size-xs);
  color: var(--color-primary);
}

.shift-aside__diff {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  padding: 6px 0;
  font-size: var(--font-size-xs);
  color: var(--color-danger);
  border-bottom: 1px dashed var(--color-border-light);
}

.shift-aside__patient {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding: 9px 10px;
  margin-bottom: 4px;
  cursor: pointer;
  background: var(--color-bg-muted);
  border: none;
  border-radius: var(--border-radius-sm);
}

.shift-aside__patient:hover {
  background: var(--color-bg-active);
}

.shift-aside__patient-name {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.shift-aside__patient-bed {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>

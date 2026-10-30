<script setup lang="ts">
import type {
  TemplateCheckIssue,
  TemplateCheckKind,
  TemplateCheckResult,
} from '@/features/handover-center/types/handover-export'
import { computed } from 'vue'

const props = defineProps<{
  check: TemplateCheckResult | null
  loading: boolean
}>()

const emit = defineEmits<{
  open: [issue: TemplateCheckIssue]
}>()

interface KindMeta {
  key: TemplateCheckKind
  title: string
  tone: 'danger' | 'warning'
  emptyText: string
}

const KINDS: KindMeta[] = [
  { key: 'SECTION_MISSING', title: '区块缺失', tone: 'danger', emptyText: '无缺失区块' },
  { key: 'FIELD_MISSING', title: '必填字段未填', tone: 'danger', emptyText: '必填字段均已填写' },
  { key: 'SPECIAL_EMPTY', title: '空特殊患者', tone: 'danger', emptyText: '特殊患者病情叙述完整' },
  { key: 'SHEET_UNLOCKED', title: '未锁定交班单', tone: 'warning', emptyText: '全部交班单已锁定' },
]

const passed = computed(() => props.check?.passed ?? true)

const issueGroups = computed(() =>
  KINDS.map((kind) => ({
    ...kind,
    items: (props.check?.issues ?? []).filter((issue) => issue.kind === kind.key),
  })),
)

function openIssue(issue: TemplateCheckIssue) {
  if (!issue.jumpable) {
    return
  }
  emit('open', issue)
}
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">导出前置校验</h2>
      <div class="panel-head__right">
        <el-tag v-if="!check" type="info" size="small">待校验</el-tag>
        <el-tag v-else :type="passed ? 'success' : 'danger'" size="small">
          {{ passed ? '校验通过' : '存在阻断项' }}
        </el-tag>
        <span v-if="check" class="panel-hint">
          共 {{ check.issues.length }} 项，点击「定位」直达单元 · 患者
        </span>
      </div>
    </div>

    <div v-loading="loading" class="check-grid">
      <div v-for="group in issueGroups" :key="group.key" class="check-block">
        <div class="check-block__head">
          <span class="check-dot" :class="`check-dot--${group.tone}`" />
          <span class="check-block__title">{{ group.title }}</span>
          <span class="check-block__count">{{ group.items.length }}</span>
        </div>
        <p v-if="group.tone === 'warning' && group.items.length > 0" class="check-tip">
          将导出带水印预览版
        </p>
        <ul v-if="group.items.length > 0" class="check-list" :class="`check-list--${group.tone}`">
          <li v-for="issue in group.items" :key="issue.id">
            <span class="check-list__text">{{ issue.message }}</span>
            <el-button
              v-if="issue.jumpable"
              class="check-list__jump"
              link
              type="primary"
              size="small"
              @click="openIssue(issue)"
            >
              定位
            </el-button>
          </li>
        </ul>
        <p v-else class="check-empty">{{ group.emptyText }}</p>
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel-head {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.panel-head__right {
  display: flex;
  gap: 8px;
  align-items: center;
}

.panel-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel-hint {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.check-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 12px;
  min-height: 90px;
}

.check-block {
  padding: 12px 14px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.check-block__head {
  display: flex;
  gap: 6px;
  align-items: center;
}

.check-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.check-dot--danger {
  background: var(--el-color-danger);
}

.check-dot--warning {
  background: var(--el-color-warning);
}

.check-block__title {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.check-block__count {
  margin-left: auto;
  color: var(--color-text-secondary);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
}

.check-tip {
  margin: 8px 0 0;
  color: var(--el-color-warning);
  font-size: 11px;
}

.check-list {
  padding-left: 16px;
  margin: 8px 0 0;
  font-size: 11px;
  line-height: 1.8;
}

.check-list--danger {
  color: var(--el-color-danger-dark-2);
}

.check-list--warning {
  color: var(--el-color-warning-dark-2);
}

.check-list__text {
  word-break: break-all;
}

.check-list__jump {
  margin-left: 6px;
  font-size: 11px;
}

.check-empty {
  margin: 8px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}
</style>

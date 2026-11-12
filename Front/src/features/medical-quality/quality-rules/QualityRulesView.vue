<script setup lang="ts">
import type {
  QualityIndicator,
  QualityRule,
  RuleDetail,
  RulePayload,
  RuleRunRecord,
  RuleStatus,
  RuleSummary,
  RuleTestResult,
} from './types/quality-rule'
import { ArrowDown, Plus, Refresh, Search } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { usePagination } from '@/composables/usePagination'
import {
  mockCreateQualityRule,
  mockQualityIndicatorOptions,
  mockQualityRuleDetail,
  mockQualityRules,
  mockRunQualityRule,
  mockTestQualityRule,
  mockUpdateQualityRule,
  mockUpdateQualityRuleStatus,
} from '@/mocks/quality-rule-mock'
import QualityIndicatorCatalog from './components/QualityIndicatorCatalog.vue'
import QualityRuleDetailDialog from './components/QualityRuleDetailDialog.vue'
import QualityRuleFormDialog from './components/QualityRuleFormDialog.vue'
import QualityRuleRunRecords from './components/QualityRuleRunRecords.vue'
import QualityRuleTestDialog from './components/QualityRuleTestDialog.vue'
import {
  RULE_LEVEL_LABELS,
  RULE_LEVEL_TAG_TYPES,
  RULE_OPERATOR_SYMBOLS,
  RULE_WINDOW_LABELS,
} from './constants/quality-rule-options'

type TabKey = 'rules' | 'records' | 'indicators'

const router = useRouter()

const activeTab = ref<TabKey>('rules')
const rows = ref<QualityRule[]>([])
const summary = ref<RuleSummary>({
  total: 0,
  enabled: 0,
  disabled: 0,
  lastRunAt: '—',
})
const loading = ref(false)
const keyword = ref('')
const status = ref<RuleStatus | ''>('')
const indicatorCode = ref('')
const pagination = usePagination({ pageSize: 5 })
const indicators = ref<QualityIndicator[]>([])
const indicatorMap = ref<Record<string, QualityIndicator>>({})

const formVisible = ref(false)
const formSubmitting = ref(false)
const editing = ref<QualityRule | null>(null)

const detailVisible = ref(false)
const detailLoading = ref(false)
const detail = ref<RuleDetail | null>(null)

const testVisible = ref(false)
const testLoading = ref(false)
const testRuleName = ref('')
const testResult = ref<RuleTestResult | null>(null)

const runRecordsRef = ref<InstanceType<typeof QualityRuleRunRecords> | null>(null)

let searchTimer: ReturnType<typeof setTimeout> | undefined

async function load() {
  loading.value = true
  try {
    const result = await mockQualityRules({
      ...pagination.params.value,
      keyword: keyword.value,
      status: status.value,
      indicatorCode: indicatorCode.value,
    })
    rows.value = result.list
    summary.value = result.summary
    pagination.setTotal(result.total)
  } finally {
    loading.value = false
  }
}

async function loadIndicatorOptions() {
  indicators.value = await mockQualityIndicatorOptions()
  indicatorMap.value = Object.fromEntries(
    indicators.value.map((indicator) => [indicator.code, indicator]),
  )
}

function conditionText(rule: QualityRule) {
  const indicator = indicatorMap.value[rule.indicatorCode]
  const unit = indicator?.unit ?? ''
  return `${RULE_OPERATOR_SYMBOLS[rule.operator]} ${rule.threshold} ${unit}`.trim()
}

function searchNow() {
  pagination.resetPage()
  void load()
}

function handleSearch() {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
  searchTimer = setTimeout(searchNow, 250)
}

function resetFilters() {
  keyword.value = ''
  status.value = ''
  indicatorCode.value = ''
  searchNow()
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

function openCreate() {
  editing.value = null
  formVisible.value = true
}

function openEdit(row: QualityRule) {
  editing.value = row
  formVisible.value = true
}

async function openDetail(row: QualityRule) {
  detailVisible.value = true
  detailLoading.value = true
  detail.value = null
  try {
    detail.value = await mockQualityRuleDetail(row.id)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '规则详情加载失败')
    detailVisible.value = false
  } finally {
    detailLoading.value = false
  }
}

async function handleSubmit(payload: RulePayload) {
  formSubmitting.value = true
  try {
    if (editing.value) {
      await mockUpdateQualityRule(editing.value.id, payload)
      ElMessage.success('规则已更新')
    } else {
      await mockCreateQualityRule(payload)
      ElMessage.success('质控规则已创建')
    }
    formVisible.value = false
    await load()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '保存失败')
  } finally {
    formSubmitting.value = false
  }
}

async function toggleStatus(row: QualityRule, enabled: boolean) {
  try {
    await mockUpdateQualityRuleStatus(row.id, enabled ? 'enabled' : 'disabled')
    ElMessage.success(enabled ? '规则已启用' : '规则已停用')
    await load()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '状态更新失败')
  }
}

async function handleTest(row: QualityRule) {
  testVisible.value = true
  testLoading.value = true
  testRuleName.value = row.name
  testResult.value = null
  try {
    testResult.value = await mockTestQualityRule(row.id)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '试跑失败')
    testVisible.value = false
  } finally {
    testLoading.value = false
  }
}

async function handleRun(row: QualityRule) {
  try {
    await ElMessageBox.confirm(
      `确认立即执行「${row.name}」？执行结果将写入运行记录。`,
      '手动执行规则',
      { type: 'warning', confirmButtonText: '执行' },
    )
  } catch {
    return
  }
  try {
    const record: RuleRunRecord = await mockRunQualityRule(row.id)
    ElMessage.success(`执行完成，命中 ${record.matchedCount} 条样本`)
    await load()
    if (activeTab.value === 'records' && runRecordsRef.value) {
      await runRecordsRef.value.reload()
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '执行失败')
  }
}

function handleMore(command: string, row: QualityRule) {
  if (command === 'test') {
    void handleTest(row)
    return
  }
  if (command === 'run') {
    void handleRun(row)
  }
}

watch(status, searchNow)
watch(indicatorCode, searchNow)
watch(keyword, handleSearch)

onMounted(() => {
  void load()
  void loadIndicatorOptions()
})

onBeforeUnmount(() => {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
})
</script>

<template>
  <section v-loading="loading" class="rules-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">质控规则管理</h1>
        <p class="page-head__subtitle">维护指标、触发规则与运行记录，支持试跑和手动执行</p>
      </div>
      <div class="page-head__actions">
        <el-button @click="router.push('/medical-quality/standards')">质控标准管理</el-button>
        <!-- <el-button v-if="activeTab === 'rules'" type="primary" @click="openCreate">
          <el-icon><Plus /></el-icon>
          新增规则
        </el-button> -->
      </div>
    </header>

    <section class="summary-strip">
      <div class="summary-item">
        <span class="summary-item__label">全部规则</span>
        <strong class="summary-item__value">{{ summary.total }}</strong>
        <span class="summary-item__unit">条</span>
      </div>
      <div class="summary-item">
        <span class="summary-item__label">启用中</span>
        <strong class="summary-item__value summary-item__value--success">
          {{ summary.enabled }}
        </strong>
        <span class="summary-item__unit">条</span>
      </div>
      <div class="summary-item">
        <span class="summary-item__label">已停用</span>
        <strong class="summary-item__value">{{ summary.disabled }}</strong>
        <span class="summary-item__unit">条</span>
      </div>
      <div class="summary-item">
        <span class="summary-item__label">最近执行</span>
        <strong class="summary-item__time">{{ summary.lastRunAt }}</strong>
      </div>
    </section>

    <section class="panel">
      <el-tabs v-model="activeTab" class="rule-tabs">
        <el-tab-pane label="规则列表" name="rules">
          <div class="filter-bar">
            <el-input
              v-model="keyword"
              class="filter-bar__search"
              placeholder="搜索规则编码、名称或适用范围"
              clearable
            >
              <template #prefix>
                <el-icon><Search /></el-icon>
              </template>
            </el-input>

            <el-select
              v-model="indicatorCode"
              class="filter-bar__select filter-bar__select--wide"
              placeholder="全部指标"
              filterable
            >
              <el-option value="" label="全部指标" />
              <el-option
                v-for="item in indicators"
                :key="item.code"
                :value="item.code"
                :label="item.name"
              />
            </el-select>

            <el-select v-model="status" class="filter-bar__select" placeholder="全部状态">
              <el-option value="" label="全部状态" />
              <el-option value="enabled" label="启用中" />
              <el-option value="disabled" label="已停用" />
            </el-select>

            <el-button @click="resetFilters">
              <el-icon><Refresh /></el-icon>
              重置
            </el-button>
          </div>

          <el-table :data="rows" class="rule-table">
            <el-table-column prop="code" label="编码" width="80" />
            <el-table-column label="规则名称" min-width="210">
              <template #default="{ row }: { row: QualityRule }">
                <p class="rule-name">{{ row.name }}</p>
                <p class="rule-desc">{{ row.description }}</p>
              </template>
            </el-table-column>
            <el-table-column label="指标 / 条件" min-width="220">
              <template #default="{ row }: { row: QualityRule }">
                <p class="rule-indicator">{{ row.indicatorName }}</p>
                <p class="rule-condition">
                  {{ conditionText(row) }} · {{ RULE_WINDOW_LABELS[row.window] }}
                </p>
              </template>
            </el-table-column>
            <el-table-column label="级别" width="104">
              <template #default="{ row }: { row: QualityRule }">
                <el-tag size="small" :type="RULE_LEVEL_TAG_TYPES[row.level]">
                  {{ RULE_LEVEL_LABELS[row.level] }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column prop="scope" label="适用范围" width="108" />
            <el-table-column label="状态" width="82">
              <template #default="{ row }: { row: QualityRule }">
                <el-switch
                  :model-value="row.status === 'enabled'"
                  @change="(value: string | number | boolean) => toggleStatus(row, Boolean(value))"
                />
              </template>
            </el-table-column>
            <el-table-column label="最近执行" width="152">
              <template #default="{ row }: { row: QualityRule }">
                <p class="rule-last-run">{{ row.lastRunAt }}</p>
                <p class="rule-match">命中 {{ row.matchCount }} 条</p>
              </template>
            </el-table-column>
            <el-table-column label="操作" width="168" align="right">
              <template #default="{ row }: { row: QualityRule }">
                <el-button link type="primary" @click="openDetail(row)">详情</el-button>
                <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
                <el-dropdown
                  trigger="click"
                  @command="(command: string) => handleMore(command, row)"
                >
                  <el-button link type="primary">
                    更多
                    <el-icon><ArrowDown /></el-icon>
                  </el-button>
                  <template #dropdown>
                    <el-dropdown-menu>
                      <el-dropdown-item command="test">试跑</el-dropdown-item>
                      <el-dropdown-item command="run" :disabled="row.status !== 'enabled'">
                        手动执行
                      </el-dropdown-item>
                    </el-dropdown-menu>
                  </template>
                </el-dropdown>
              </template>
            </el-table-column>
          </el-table>

          <el-empty
            v-if="!rows.length && !loading"
            description="暂无符合条件的质控规则"
            :image-size="60"
          />

          <div class="pager">
            <el-pagination
              layout="total, prev, pager, next"
              :current-page="pagination.pageNum.value"
              :page-size="pagination.pageSize.value"
              :total="pagination.total.value"
              @current-change="handlePageChange"
            />
          </div>
        </el-tab-pane>

        <el-tab-pane label="运行记录" name="records">
          <QualityRuleRunRecords v-if="activeTab === 'records'" ref="runRecordsRef" />
        </el-tab-pane>

        <el-tab-pane label="指标清单" name="indicators">
          <QualityIndicatorCatalog v-if="activeTab === 'indicators'" />
        </el-tab-pane>
      </el-tabs>
    </section>

    <QualityRuleFormDialog
      v-model="formVisible"
      :rule="editing"
      :indicators="indicators"
      :submitting="formSubmitting"
      @submit="handleSubmit"
    />

    <QualityRuleDetailDialog v-model="detailVisible" :detail="detail" :loading="detailLoading" />

    <QualityRuleTestDialog
      v-model="testVisible"
      :rule-name="testRuleName"
      :result="testResult"
      :loading="testLoading"
    />
  </section>
</template>

<style scoped lang="scss">
.rules-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: var(--color-text);
}

.page-head {
  display: flex;
  gap: 16px;
  align-items: center;
  justify-content: space-between;
}

.page-head__title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.3;
}

.page-head__subtitle {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.page-head__actions {
  display: flex;
  gap: 10px;
}

.summary-strip {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 16px;
  margin-top: 18px;
}

.summary-item {
  display: flex;
  gap: 4px;
  align-items: baseline;
  padding: 16px 18px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.summary-item__label {
  margin-right: auto;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.summary-item__value {
  color: var(--color-text);
  font-size: 24px;
  font-weight: 600;
  line-height: 1;
  font-variant-numeric: tabular-nums;
}

.summary-item__value--success {
  color: var(--color-success);
}

.summary-item__unit {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.summary-item__time {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.rule-tabs :deep(.el-tabs__header) {
  margin-bottom: 14px;
}

.filter-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  margin-bottom: 12px;
}

.filter-bar__search {
  width: 280px;
}

.filter-bar__select {
  width: 140px;
}

.filter-bar__select--wide {
  width: 180px;
}

.rule-name {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.rule-desc {
  display: -webkit-box;
  margin: 2px 0 0;
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 11px;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 1;
}

.rule-indicator {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.rule-condition {
  margin: 2px 0 0;
  color: var(--color-text-secondary);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
}

.rule-last-run {
  margin: 0;
  color: var(--color-text-secondary);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
}

.rule-match {
  margin: 2px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}
</style>

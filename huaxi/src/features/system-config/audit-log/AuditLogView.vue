<script setup lang="ts">
import type {
  AuditLogQuery,
  AuditLogRow,
  AuditStats,
  LoginLogRow,
  LoginLogType,
} from '@/shared/api/audit-log-api'
import { computed, onMounted, ref } from 'vue'
import { useTable } from '@/composables/useTable'
import AuditDetailDrawer from '@/features/system-config/audit-log/components/AuditDetailDrawer.vue'
import {
  MODULE_OPTIONS,
  RESULT_META,
  RISK_META,
} from '@/features/system-config/audit-log/constants/audit-log-meta'
import { fetchAuditList, fetchAuditStats, fetchLoginLogs } from '@/shared/api/audit-log-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'

type TagType = 'success' | 'danger' | 'warning' | 'info'

const LOGIN_TYPE_META: Record<LoginLogType, { label: string; tag: TagType }> = {
  LOGIN_SUCCESS: { label: '登录成功', tag: 'success' },
  LOGIN_FAILED: { label: '登录失败', tag: 'danger' },
  LOGOUT: { label: '退出登录', tag: 'info' },
  REFRESH_FAILED: { label: '刷新失败', tag: 'warning' },
}

const stats = ref<AuditStats>({ total: 0, danger: 0, sensitive: 0, failed: 0 })
const detailVisible = ref(false)
const currentRow = ref<AuditLogRow | null>(null)
const activeTab = ref<'operation' | 'login'>('operation')
const loginList = ref<LoginLogRow[]>([])
const loginLoading = ref(false)

const riskOptions = Object.entries(RISK_META).map(([value, meta]) => ({ value, label: meta.label }))
const resultOptions = Object.entries(RESULT_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))

const {
  loading,
  list,
  query,
  pageNum,
  pageSize,
  total,
  search,
  searchDebounced,
  reset,
  handlePageChange,
  handlePageSizeChange,
} = useTable<AuditLogRow, AuditLogQuery>({
  defaultQuery: { keyword: '', module: '', riskLevel: '', result: '', dateRange: null },
  fetchFn: (params) => fetchAuditList(params),
})

const dangerOnlyActive = computed(() => query.value.riskLevel === 'danger')

onMounted(() => {
  void loadStats()
  void loadLoginLogs()
})

async function loadStats() {
  stats.value = await fetchAuditStats()
}

async function loadLoginLogs() {
  loginLoading.value = true
  try {
    loginList.value = await fetchLoginLogs()
  } finally {
    loginLoading.value = false
  }
}

function riskMeta(row: AuditLogRow) {
  return RISK_META[row.riskLevel]
}

function resultMeta(row: AuditLogRow) {
  return RESULT_META[row.result]
}

function operatedText(row: AuditLogRow) {
  return formatDate(row.operatedAt, 'YYYY-MM-DD HH:mm:ss')
}

function loginTypeMeta(row: LoginLogRow) {
  return LOGIN_TYPE_META[row.type]
}

function loginTimeText(row: LoginLogRow) {
  return formatDate(row.loginAt, 'YYYY-MM-DD HH:mm:ss')
}

function openDetail(row: AuditLogRow) {
  currentRow.value = row
  detailVisible.value = true
}

function toggleDangerOnly() {
  query.value.riskLevel = dangerOnlyActive.value ? '' : 'danger'
  void search()
}
</script>

<template>
  <section class="feature-page audit-page">
    <header class="audit-page__head">
      <h1 class="page-title">操作审计日志</h1>
      <span class="audit-page__hint">追踪人员操作与登录记录，重点关注危险操作</span>
    </header>

    <el-tabs v-model="activeTab" class="audit-tabs">
      <el-tab-pane label="操作日志" name="operation">
        <div class="audit-stats">
          <div class="audit-stat">
            <span class="audit-stat__num">{{ stats.total }}</span>
            <span class="audit-stat__label">操作总数</span>
          </div>
          <div class="audit-stat audit-stat--danger">
            <span class="audit-stat__num">{{ stats.danger }}</span>
            <span class="audit-stat__label">危险操作</span>
          </div>
          <div class="audit-stat audit-stat--warning">
            <span class="audit-stat__num">{{ stats.sensitive }}</span>
            <span class="audit-stat__label">敏感操作</span>
          </div>
          <div class="audit-stat audit-stat--failed">
            <span class="audit-stat__num">{{ stats.failed }}</span>
            <span class="audit-stat__label">失败操作</span>
          </div>
        </div>

        <SearchForm @search="search" @reset="reset">
          <el-form-item label="关键词">
            <el-input
              v-model="query.keyword"
              clearable
              placeholder="操作人 / 账号 / 操作内容"
              @input="searchDebounced"
            />
          </el-form-item>
          <el-form-item label="操作模块">
            <el-select v-model="query.module" clearable placeholder="全部" @change="search">
              <el-option v-for="item in MODULE_OPTIONS" :key="item" :label="item" :value="item" />
            </el-select>
          </el-form-item>
          <el-form-item label="风险等级">
            <el-select v-model="query.riskLevel" clearable placeholder="全部" @change="search">
              <el-option
                v-for="item in riskOptions"
                :key="item.value"
                :label="item.label"
                :value="item.value"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="操作结果">
            <el-select v-model="query.result" clearable placeholder="全部" @change="search">
              <el-option
                v-for="item in resultOptions"
                :key="item.value"
                :label="item.label"
                :value="item.value"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="操作时间">
            <el-date-picker
              v-model="query.dateRange"
              type="daterange"
              range-separator="至"
              start-placeholder="开始日期"
              end-placeholder="结束日期"
              value-format="YYYY-MM-DD"
              @change="search"
            />
          </el-form-item>
        </SearchForm>

        <DataTable
          class="audit-page__table"
          :data="list"
          :loading="loading"
          :total="total"
          :page-num="pageNum"
          :page-size="pageSize"
          @page-change="handlePageChange"
          @page-size-change="handlePageSizeChange"
        >
          <template #toolbar>
            <el-button
              :type="dangerOnlyActive ? 'danger' : 'info'"
              :plain="!dangerOnlyActive"
              @click="toggleDangerOnly"
            >
              只看危险操作
            </el-button>
          </template>
          <el-table-column label="操作时间" min-width="165">
            <template #default="{ row }">
              {{ operatedText(row) }}
            </template>
          </el-table-column>
          <el-table-column label="操作人" min-width="160">
            <template #default="{ row }">
              <div class="cell-stack">
                <span class="cell-stack__main">{{ row.operatorName }}</span>
                <span class="cell-stack__sub">{{ row.operatorAccount }} · {{ row.dept }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column prop="module" label="操作模块" width="120" />
          <el-table-column prop="action" label="操作内容" min-width="190" />
          <el-table-column label="风险等级" width="100">
            <template #default="{ row }">
              <el-tag :type="riskMeta(row).tag" effect="dark">{{ riskMeta(row).label }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="结果" width="90">
            <template #default="{ row }">
              <el-tag :type="resultMeta(row).tag" effect="light">
                {{ resultMeta(row).label }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="ip" label="来源 IP" width="130" />
          <el-table-column label="操作" width="90" fixed="right">
            <template #default="{ row }">
              <el-button link type="primary" @click="openDetail(row)"> 详情 </el-button>
            </template>
          </el-table-column>
        </DataTable>
      </el-tab-pane>

      <el-tab-pane label="登录日志" name="login">
        <el-table v-loading="loginLoading" :data="loginList" border empty-text="暂无登录日志">
          <el-table-column label="登录时间" min-width="165">
            <template #default="{ row }">
              {{ loginTimeText(row) }}
            </template>
          </el-table-column>
          <el-table-column label="账号" min-width="140">
            <template #default="{ row }">
              <div class="cell-stack">
                <span class="cell-stack__main">{{ row.name }}</span>
                <span class="cell-stack__sub">{{ row.account }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="类型" width="110">
            <template #default="{ row }">
              <el-tag :type="loginTypeMeta(row).tag" effect="light">
                {{ loginTypeMeta(row).label }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="reason" label="失败原因" min-width="140">
            <template #default="{ row }">
              {{ row.reason || '—' }}
            </template>
          </el-table-column>
          <el-table-column prop="device" label="设备" min-width="150" />
          <el-table-column prop="ip" label="来源 IP" width="130" />
        </el-table>
      </el-tab-pane>
    </el-tabs>

    <AuditDetailDrawer v-model="detailVisible" :row="currentRow" />
  </section>
</template>

<style scoped lang="scss">
.audit-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.audit-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.audit-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.audit-tabs {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;

  :deep(.el-tabs__content) {
    flex: 1;
    min-height: 0;
  }

  :deep(.el-tab-pane) {
    height: 100%;
    overflow: auto;
  }
}

.audit-stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);
}

.audit-stat {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);

  &__num {
    font-size: 24px;
    font-weight: 700;
    color: var(--color-text);
    font-variant-numeric: tabular-nums;
  }

  &__label {
    font-size: var(--font-size-sm);
    color: var(--color-text-secondary);
  }

  &--danger .audit-stat__num {
    color: var(--color-danger);
  }

  &--warning .audit-stat__num {
    color: var(--color-warning);
  }

  &--failed .audit-stat__num {
    color: var(--color-secondary);
  }
}

.audit-page__table {
  flex: 1;
}

.cell-stack {
  display: flex;
  flex-direction: column;
  gap: 2px;

  &__main {
    font-weight: 500;
    color: var(--color-text);
  }

  &__sub {
    font-size: var(--font-size-xs);
    color: var(--color-text-secondary);
  }
}
</style>

<!-- 路由 /medical-quality/standards · 质控标准管理主页面 · 摘要卡 + 筛选表格 + 详情/编辑弹窗，数据经 quality-standard-api 获取 -->
<script setup lang="ts">
import type {
  QualityStandard,
  StandardCategory,
  StandardDetail,
  StandardPayload,
  StandardStatus,
  StandardSummary,
} from './types/quality-standard'
import { Refresh, Search } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { usePagination } from '@/composables/usePagination'
import {
  createQualityStandard,
  fetchQualityStandardDetail,
  fetchQualityStandardPage,
  updateQualityStandard,
  updateQualityStandardEnabled,
} from '@/shared/api/quality-standard-api'
import QualityStandardDetailDialog from './components/QualityStandardDetailDialog.vue'
import QualityStandardFormDialog from './components/QualityStandardFormDialog.vue'
import {
  STANDARD_CATEGORY_LABELS,
  STANDARD_CATEGORY_OPTIONS,
  STANDARD_STATUS_LABELS,
  STANDARD_STATUS_OPTIONS,
} from './constants/quality-standard-options'

const router = useRouter()

const rows = ref<QualityStandard[]>([])
const summary = ref<StandardSummary>({
  total: 0,
  enabled: 0,
  disabled: 0,
  archived: 0,
  departments: 0,
})
const loading = ref(false)
const keyword = ref('')
const category = ref<StandardCategory | ''>('')
const status = ref<StandardStatus | ''>('')
const pagination = usePagination({ pageSize: 5 })

const formVisible = ref(false)
const formSubmitting = ref(false)
const editing = ref<QualityStandard | null>(null)

const detailVisible = ref(false)
const detailLoading = ref(false)
const detail = ref<StandardDetail | null>(null)

let searchTimer: ReturnType<typeof setTimeout> | undefined

async function load() {
  loading.value = true
  try {
    const result = await fetchQualityStandardPage({
      ...pagination.params.value,
      keyword: keyword.value,
      category: category.value,
      status: status.value,
    })
    rows.value = result.list
    summary.value = result.summary
    pagination.setTotal(result.total)
  } finally {
    loading.value = false
  }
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
  category.value = ''
  status.value = ''
  searchNow()
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

function openEdit(row: QualityStandard) {
  editing.value = row
  formVisible.value = true
}

async function openDetail(row: QualityStandard) {
  detailVisible.value = true
  detailLoading.value = true
  detail.value = null
  try {
    detail.value = await fetchQualityStandardDetail(row)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '标准详情加载失败')
    detailVisible.value = false
  } finally {
    detailLoading.value = false
  }
}

async function handleSubmit(payload: StandardPayload) {
  formSubmitting.value = true
  try {
    if (editing.value) {
      await updateQualityStandard(editing.value.id, { ...payload, code: editing.value.code })
      ElMessage.success('标准已更新，并生成新版本记录')
    } else {
      await createQualityStandard(payload)
      ElMessage.success('质控标准已创建')
    }
    formVisible.value = false
    await load()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '保存失败')
  } finally {
    formSubmitting.value = false
  }
}

async function toggleStatus(row: QualityStandard, enabled: boolean) {
  try {
    await updateQualityStandardEnabled(row.id, enabled ? 'enabled' : 'disabled')
    ElMessage.success(enabled ? '标准已启用' : '标准已停用')
    await load()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '状态更新失败')
  }
}

async function archive(row: QualityStandard) {
  const archived = row.status === 'archived'
  try {
    await ElMessageBox.confirm(
      archived
        ? `确认恢复「${row.name}」？`
        : `确认归档「${row.name}」？归档后不再参与达标率统计。`,
      archived ? '恢复标准' : '归档标准',
      { type: 'warning', confirmButtonText: archived ? '恢复' : '归档' },
    )
  } catch {
    return
  }
  try {
    await updateQualityStandardEnabled(row.id, archived ? 'enabled' : 'archived')
    ElMessage.success(archived ? '标准已恢复启用' : '标准已归档')
    await load()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '操作失败')
  }
}

watch(category, searchNow)
watch(status, searchNow)
watch(keyword, handleSearch)

onMounted(() => {
  void load()
})

onBeforeUnmount(() => {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
})
</script>

<template>
  <section v-loading="loading" class="standards-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">质控标准管理</h1>
        <p class="page-head__subtitle">维护检查项、启用状态与版本记录，不含评分字段</p>
      </div>
      <div class="page-head__actions">
        <el-button @click="router.push('/medical-quality/rules')">质控规则管理</el-button>
        <!-- <el-button type="primary" @click="openCreate">
          <el-icon><Plus /></el-icon>
          新增标准
        </el-button> -->
      </div>
    </header>

    <section class="summary-strip">
      <div class="summary-item">
        <span class="summary-item__label">全部标准</span>
        <strong class="summary-item__value">{{ summary.total }}</strong>
        <span class="summary-item__unit">项</span>
      </div>
      <div class="summary-item">
        <span class="summary-item__label">启用中</span>
        <strong class="summary-item__value summary-item__value--success">
          {{ summary.enabled }}
        </strong>
        <span class="summary-item__unit">项</span>
      </div>
      <div class="summary-item">
        <span class="summary-item__label">停用 / 归档</span>
        <strong class="summary-item__value">{{ summary.disabled + summary.archived }}</strong>
        <span class="summary-item__unit">项</span>
      </div>
      <div class="summary-item">
        <span class="summary-item__label">覆盖科室</span>
        <strong class="summary-item__value">{{ summary.departments }}</strong>
        <span class="summary-item__unit">个</span>
      </div>
    </section>

    <section class="panel">
      <div class="filter-bar">
        <el-input
          v-model="keyword"
          class="filter-bar__search"
          placeholder="搜索标准编码、名称或科室"
          clearable
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>

        <el-select v-model="category" class="filter-bar__select" placeholder="全部分类">
          <el-option value="" label="全部分类" />
          <el-option
            v-for="item in STANDARD_CATEGORY_OPTIONS"
            :key="item.value"
            :value="item.value"
            :label="item.label"
          />
        </el-select>

        <el-select v-model="status" class="filter-bar__select" placeholder="全部状态">
          <el-option value="" label="全部状态" />
          <el-option
            v-for="item in STANDARD_STATUS_OPTIONS"
            :key="item.value"
            :value="item.value"
            :label="item.label"
          />
        </el-select>

        <el-button @click="resetFilters">
          <el-icon><Refresh /></el-icon>
          重置
        </el-button>
      </div>

      <el-table :data="rows" class="standard-table">
        <el-table-column prop="code" label="标准编码" width="136" />
        <el-table-column label="标准名称" min-width="220">
          <template #default="{ row }: { row: QualityStandard }">
            <p class="standard-name">{{ row.name }}</p>
            <p class="standard-desc">{{ row.description }}</p>
          </template>
        </el-table-column>
        <el-table-column label="分类" width="96">
          <template #default="{ row }: { row: QualityStandard }">
            {{ STANDARD_CATEGORY_LABELS[row.category] }}
          </template>
        </el-table-column>
        <el-table-column prop="applicableScope" label="适用范围" width="120" />
        <el-table-column label="检查项" width="80" align="right">
          <template #default="{ row }: { row: QualityStandard }">
            {{ row.items.length }} 项
          </template>
        </el-table-column>
        <el-table-column label="目标达标率" width="100" align="right">
          <template #default="{ row }: { row: QualityStandard }"> {{ row.targetRate }}% </template>
        </el-table-column>
        <el-table-column label="版本" width="82">
          <template #default="{ row }: { row: QualityStandard }">
            <el-button link type="primary" @click="openDetail(row)">
              {{ row.versionNo }}
            </el-button>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="104">
          <template #default="{ row }: { row: QualityStandard }">
            <el-switch
              v-if="row.status !== 'archived'"
              :model-value="row.status === 'enabled'"
              @change="(value: string | number | boolean) => toggleStatus(row, Boolean(value))"
            />
            <el-tag v-else size="small" type="warning" disable-transitions>
              {{ STANDARD_STATUS_LABELS[row.status] }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="更新时间" width="150">
          <template #default="{ row }: { row: QualityStandard }">
            <p class="updated-at">{{ row.updatedAt }}</p>
            <p class="updated-by">{{ row.updatedBy }}</p>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="158" align="right">
          <template #default="{ row }: { row: QualityStandard }">
            <el-button link type="primary" @click="openDetail(row)">详情</el-button>
            <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
            <el-button
              link
              :type="row.status === 'archived' ? 'success' : 'danger'"
              @click="archive(row)"
            >
              {{ row.status === 'archived' ? '恢复' : '归档' }}
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <el-empty
        v-if="!rows.length && !loading"
        description="暂无符合条件的质控标准"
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
    </section>

    <QualityStandardFormDialog
      v-model="formVisible"
      :standard="editing"
      :submitting="formSubmitting"
      @submit="handleSubmit"
    />

    <QualityStandardDetailDialog
      v-model="detailVisible"
      :detail="detail"
      :loading="detailLoading"
    />
  </section>
</template>

<style scoped lang="scss">
.standards-page {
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
  grid-template-columns: repeat(4, minmax(0, 1fr));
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

.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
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
  width: 150px;
}

.standard-name {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.standard-desc {
  display: -webkit-box;
  margin: 2px 0 0;
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 11px;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 1;
}

.updated-at {
  margin: 0;
  color: var(--color-text-secondary);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
}

.updated-by {
  margin: 2px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}

@media (max-width: 1280px) {
  .summary-strip {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>

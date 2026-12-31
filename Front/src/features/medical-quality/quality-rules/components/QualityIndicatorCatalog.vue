<!-- 子组件 质控规则指标清单 tab · QualityRulesView.vue 调用 · 经 quality-rule-api 分页展示指标目录 -->
<script setup lang="ts">
import type { IndicatorCategory, QualityIndicator } from '../types/quality-rule'
import { Refresh, Search } from '@element-plus/icons-vue'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { fetchQualityIndicatorPage } from '@/shared/api/quality-rule-api'
import {
  INDICATOR_CATEGORY_LABELS,
  INDICATOR_CATEGORY_OPTIONS,
} from '../constants/quality-rule-options'

const rows = ref<QualityIndicator[]>([])
const loading = ref(false)
const keyword = ref('')
const category = ref<IndicatorCategory | ''>('')
const pagination = usePagination({ pageSize: 5 })

let searchTimer: ReturnType<typeof setTimeout> | undefined

async function load() {
  loading.value = true
  try {
    const result = await fetchQualityIndicatorPage({
      ...pagination.params.value,
      keyword: keyword.value,
      category: category.value,
    })
    rows.value = result.list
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

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

watch(category, searchNow)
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
  <div v-loading="loading" class="indicator-catalog">
    <div class="indicator-catalog__filters">
      <el-input
        v-model="keyword"
        class="indicator-catalog__search"
        placeholder="搜索指标编码、名称或来源"
        clearable
      >
        <template #prefix>
          <el-icon><Search /></el-icon>
        </template>
      </el-input>

      <el-select v-model="category" class="indicator-catalog__select" placeholder="全部分类">
        <el-option value="" label="全部分类" />
        <el-option
          v-for="item in INDICATOR_CATEGORY_OPTIONS"
          :key="item.value"
          :value="item.value"
          :label="item.label"
        />
      </el-select>

      <el-button @click="load">
        <el-icon><Refresh /></el-icon>
      </el-button>
    </div>

    <el-table :data="rows" class="indicator-catalog__table">
      <el-table-column prop="code" label="指标编码" width="150" />
      <el-table-column prop="name" label="指标名称" min-width="190" />
      <el-table-column label="分类" width="92">
        <template #default="{ row }: { row: QualityIndicator }">
          {{ INDICATOR_CATEGORY_LABELS[row.category] }}
        </template>
      </el-table-column>
      <el-table-column prop="source" label="数据来源" width="150" />
      <el-table-column prop="unit" label="单位" width="72" />
      <el-table-column prop="description" label="指标说明" min-width="230" />
      <el-table-column label="状态" width="88">
        <template #default="{ row }: { row: QualityIndicator }">
          <el-tag size="small" :type="row.enabled ? 'success' : 'info'">
            {{ row.enabled ? '可用' : '停用' }}
          </el-tag>
        </template>
      </el-table-column>
    </el-table>

    <el-empty
      v-if="!rows.length && !loading"
      description="暂无符合条件的质控指标"
      :image-size="60"
    />

    <div class="indicator-catalog__pager">
      <el-pagination
        layout="total, prev, pager, next"
        :current-page="pagination.pageNum.value"
        :page-size="pagination.pageSize.value"
        :total="pagination.total.value"
        @current-change="handlePageChange"
      />
    </div>
  </div>
</template>

<style scoped lang="scss">
.indicator-catalog {
  min-height: 200px;
}

.indicator-catalog__filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  margin-bottom: 12px;
}

.indicator-catalog__search {
  width: 280px;
}

.indicator-catalog__select {
  width: 150px;
}

.indicator-catalog__pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}
</style>

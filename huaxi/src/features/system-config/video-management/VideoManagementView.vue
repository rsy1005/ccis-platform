<script setup lang="ts">
import type { VideoManageItem } from '@/shared/api/video-manage-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ref } from 'vue'
import { useTable } from '@/composables/useTable'
import VideoManageDialog from '@/features/system-config/video-management/components/VideoManageDialog.vue'
import { deleteVideo, fetchVideoManageList } from '@/shared/api/video-manage-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'

const dialogVisible = ref(false)
const editingItem = ref<VideoManageItem | null>(null)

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
  refresh,
  handlePageChange,
  handlePageSizeChange,
} = useTable<VideoManageItem, { keyword: string }>({
  defaultQuery: { keyword: '' },
  fetchFn: (params) => fetchVideoManageList(params),
})

function durationText(seconds: number) {
  const total = Math.round(seconds)
  const minutes = Math.floor(total / 60)
  const rest = total % 60
  return rest === 0 ? `${minutes} 分钟` : `${minutes} 分 ${rest} 秒`
}

function publishedText(row: VideoManageItem) {
  return formatDate(row.publishedAt, 'YYYY-MM-DD')
}

function openCreate() {
  editingItem.value = null
  dialogVisible.value = true
}

function openEdit(row: VideoManageItem) {
  editingItem.value = row
  dialogVisible.value = true
}

async function handleSaved() {
  await refresh()
}

async function handleDelete(row: VideoManageItem) {
  try {
    await ElMessageBox.confirm(`确认删除视频「${row.title}」？删除后不可恢复。`, '删除视频', {
      type: 'warning',
      confirmButtonText: '删除',
      cancelButtonText: '取消',
    })
  } catch {
    return
  }
  await deleteVideo(row.id)
  ElMessage.success('视频已删除（演示）')
  await refresh()
}
</script>

<template>
  <section class="feature-page video-manage-page">
    <header class="video-manage-page__head">
      <h1 class="page-title">视频管理</h1>
      <span class="video-manage-page__hint">维护宣教视频内容，支持上传 / 编辑 / 删除</span>
    </header>

    <SearchForm @search="search" @reset="reset">
      <el-form-item label="标题">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="请输入标题"
          @input="searchDebounced"
        />
      </el-form-item>
    </SearchForm>

    <DataTable
      class="video-manage-page__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <template #toolbar>
        <el-button type="primary" @click="openCreate"> 上传视频 </el-button>
      </template>
      <el-table-column label="序号" width="80" prop="sortNo" />
      <el-table-column prop="title" label="标题" min-width="240" />
      <el-table-column label="分类" width="120">
        <template #default="{ row }">
          {{ row.categoryName }}
        </template>
      </el-table-column>
      <el-table-column label="时长" width="120">
        <template #default="{ row }">
          {{ durationText(row.durationSeconds) }}
        </template>
      </el-table-column>
      <el-table-column prop="source" label="来源" min-width="180" />
      <el-table-column label="发布日期" width="120">
        <template #default="{ row }">
          {{ publishedText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <div class="row-actions">
            <el-button link type="primary" @click="openEdit(row)"> 编辑 </el-button>
            <el-button link type="danger" @click="handleDelete(row)"> 删除 </el-button>
          </div>
        </template>
      </el-table-column>
    </DataTable>

    <VideoManageDialog v-model="dialogVisible" :item="editingItem" @saved="handleSaved" />
  </section>
</template>

<style scoped lang="scss">
.video-manage-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.video-manage-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.video-manage-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.video-manage-page__table {
  flex: 1;
}

.row-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 var(--spacing-sm);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}
</style>

<script setup lang="ts">
import type { ReservedBed, ReserveStatus } from '@/shared/api/bed-overview-api'
import { onMounted, ref } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { fetchReservedBeds } from '@/shared/api/bed-overview-api'
import { showActionError } from '@/utils/request'

defineProps<{
  hospitals: string[]
}>()

const RESERVE_STATUS_OPTIONS: Array<{ value: ReserveStatus | ''; label: string }> = [
  { value: '', label: '全部状态' },
  { value: 'RESERVED', label: '已预留' },
  { value: 'CONFIRMED', label: '已确认' },
  { value: 'OVERDUE', label: '超时未到' },
  { value: 'CANCELLED', label: '已取消' },
]

const RESERVE_STATUS_META: Record<ReserveStatus, { label: string; type: string }> = {
  RESERVED: { label: '已预留', type: 'primary' },
  CONFIRMED: { label: '已确认', type: 'success' },
  OVERDUE: { label: '超时未到', type: 'warning' },
  CANCELLED: { label: '已取消', type: 'info' },
}

const GENDER_LABELS: Record<string, string> = {
  MALE: '男',
  FEMALE: '女',
}

/** 预留状态元信息，供表格列渲染使用 */
function reserveMeta(status: ReserveStatus) {
  return RESERVE_STATUS_META[status]
}

const list = ref<ReservedBed[]>([])
const loading = ref(false)
const hospital = ref('')
const reserveStatus = ref<ReserveStatus | ''>('')
const keyword = ref('')

const pagination = usePagination({ pageSize: 10 })
const { pageNum, pageSize, total } = pagination

/** GET /beds/reserved，服务端分页与筛选。 */
async function load() {
  loading.value = true
  try {
    const result = await fetchReservedBeds({
      ...pagination.params.value,
      hospital: hospital.value,
      reserveStatus: reserveStatus.value,
      keyword: keyword.value,
    })
    list.value = result.list
    pagination.setTotal(result.total)
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  pagination.resetPage()
  void load()
}

function handleReset() {
  hospital.value = ''
  reserveStatus.value = ''
  keyword.value = ''
  pagination.resetPage()
  void load()
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

onMounted(() => {
  void load()
})
</script>

<template>
  <section v-loading="loading" class="bed-reserved">
    <div class="bed-reserved__search">
      <el-form :inline="true" size="default" @submit.prevent>
        <el-form-item label="所属医院">
          <el-select v-model="hospital" placeholder="全部医院" style="width: 190px">
            <el-option label="全部医院" value="" />
            <el-option v-for="name in hospitals" :key="name" :label="name" :value="name" />
          </el-select>
        </el-form-item>
        <el-form-item label="预留状态">
          <el-select v-model="reserveStatus" style="width: 130px">
            <el-option
              v-for="item in RESERVE_STATUS_OPTIONS"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="床位/患者">
          <el-input
            v-model="keyword"
            placeholder="床位号或患者姓名"
            clearable
            style="width: 170px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </div>

    <div class="bed-reserved__table">
      <el-table :data="list" stripe size="default">
        <el-table-column label="医院 / 科室" min-width="180">
          <template #default="{ row }">
            <div class="bed-reserved__org">{{ row.hospital }}</div>
            <div class="bed-reserved__dept">{{ row.deptName }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="bedNo" label="预留床位" width="120" />
        <el-table-column label="患者" width="140">
          <template #default="{ row }">
            {{ row.patientName }}
            <span class="bed-reserved__muted">
              {{ GENDER_LABELS[row.gender] }} / {{ row.age }} 岁
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="diagnosis" label="诊断" min-width="150" show-overflow-tooltip />
        <el-table-column label="预留状态" width="110" align="center">
          <template #default="{ row }">
            <el-tag :type="reserveMeta(row.reserveStatus).type" size="small" effect="light">
              {{ reserveMeta(row.reserveStatus).label }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="reserveTime" label="预留时间" width="100" align="center" />
        <el-table-column prop="expectedAdmitAt" label="预计入院" width="100" align="center" />
        <el-table-column prop="doctorName" label="责任医生" width="110" />
      </el-table>

      <div class="bed-reserved__footer">
        <span class="bed-reserved__total">共 {{ total }} 条预留记录</span>
        <el-pagination
          :current-page="pageNum"
          :page-size="pageSize"
          :total="total"
          layout="prev, pager, next"
          background
          @current-change="handlePageChange"
        />
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.bed-reserved {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);

  &__search {
    padding: var(--spacing-md) var(--spacing-md) 0;
    border-radius: var(--border-radius-base);
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
  }

  &__table {
    padding: var(--spacing-md) var(--spacing-lg);
    border-radius: var(--border-radius-base);
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
  }

  &__org {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
  }

  &__dept {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__muted {
    display: block;
    font-size: 11px;
    color: var(--el-text-color-placeholder);
  }

  &__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: var(--spacing-md);
  }

  &__total {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}
</style>

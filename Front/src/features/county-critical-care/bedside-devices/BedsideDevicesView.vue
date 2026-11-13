<script setup lang="ts">
import type {
  DeviceExtSource,
  DeviceRow,
  DeviceStatus,
  DeviceSyncStatus,
  DeviceTypeCode,
  DeviceTypeOption,
} from '@/shared/api/bedside-devices-api'
import { computed, onMounted, ref } from 'vue'
import { useDict } from '@/composables/useDict'
import { usePagination } from '@/composables/usePagination'
import {
  COLLECTION_STATUS_LABELS,
  EXT_SOURCE_LABELS,
  SYNC_STATUS_LABELS,
  SYNC_STATUS_TAG_TYPES,
} from '@/features/county-critical-care/bedside-devices/bedside-device-display'
import AddDeviceDialog from '@/features/county-critical-care/bedside-devices/components/AddDeviceDialog.vue'
import DeviceDetailDialog from '@/features/county-critical-care/bedside-devices/components/DeviceDetailDialog.vue'
import { fetchDevices, fetchDeviceTypeOptions } from '@/shared/api/bedside-devices-api'
import { showActionError } from '@/utils/request'

type FilterKey = 'ALL' | DeviceStatus

const FILTER_TABS: Array<{ key: FilterKey; label: string; status?: DeviceStatus }> = [
  { key: 'ALL', label: '全部设备' },
  { key: 'IDLE', label: '空闲可领', status: 'IDLE' },
  { key: 'BOUND', label: '已绑定', status: 'BOUND' },
  { key: 'IN_USE', label: '使用中', status: 'IN_USE' },
  { key: 'MAINTENANCE', label: '维修中', status: 'MAINTENANCE' },
]

const { label: statusLabel, color: statusColor } = useDict('device_status')

const devices = ref<DeviceRow[]>([])
const typeOptions = ref<DeviceTypeOption[]>([])
const listLoading = ref(false)
const filterKey = ref<FilterKey>('ALL')
const queryType = ref<DeviceTypeCode | ''>('')
const patientKeyword = ref('')
const dept = ref('')
const codeKeyword = ref('')
const statusCounts = ref<Record<DeviceStatus, number>>({
  IDLE: 0,
  BOUND: 0,
  IN_USE: 0,
  MAINTENANCE: 0,
})

const detailVisible = ref(false)
const activeDeviceId = ref<string | null>(null)
/** 增加设备弹窗显隐 */
const addDeviceVisible = ref(false)

const pagination = usePagination({ pageSize: 10 })
const { pageNum, pageSize, total } = pagination

const typeLabelMap = computed<Record<string, string>>(() =>
  Object.fromEntries(typeOptions.value.map((option) => [option.value, option.label])),
)

function typeLabelOf(typeCode: string) {
  return typeLabelMap.value[typeCode] ?? typeCode
}

/** 镜像字段中文展示，表格列按字符串取映射 */
function extSourceLabel(source: DeviceExtSource) {
  return EXT_SOURCE_LABELS[source] ?? source
}

function syncStatusLabel(status: DeviceSyncStatus) {
  return SYNC_STATUS_LABELS[status] ?? status
}

function syncStatusTagType(status: DeviceSyncStatus) {
  return SYNC_STATUS_TAG_TYPES[status] ?? 'info'
}

/** GET /devices —— 服务端分页与筛选。 */
async function loadDevices() {
  listLoading.value = true
  try {
    const result = await fetchDevices({
      ...pagination.params.value,
      status: filterKey.value === 'ALL' ? '' : filterKey.value,
      typeCode: queryType.value,
      patientKeyword: patientKeyword.value,
      dept: dept.value,
      code: codeKeyword.value,
    })
    devices.value = result.list
    statusCounts.value = result.statusCounts
    pagination.setTotal(result.total)
  } catch (error) {
    devices.value = []
    showActionError(error)
  } finally {
    listLoading.value = false
  }
}

async function loadTypeOptions() {
  try {
    typeOptions.value = await fetchDeviceTypeOptions()
  } catch (error) {
    showActionError(error)
  }
}

function countByStatus(status?: DeviceStatus) {
  return status ? statusCounts.value[status] : total.value
}

function handleFilterTab(key: FilterKey) {
  filterKey.value = key
  pagination.resetPage()
  void loadDevices()
}

function handleQuery() {
  pagination.resetPage()
  void loadDevices()
}

function handleReset() {
  filterKey.value = 'ALL'
  queryType.value = ''
  patientKeyword.value = ''
  dept.value = ''
  codeKeyword.value = ''
  pagination.resetPage()
  void loadDevices()
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void loadDevices()
}

/** 增加设备确认后刷新列表（正式接口就绪后由 confirm 载荷驱动创建） */
function handleDeviceAdded() {
  void loadDevices()
}

/** 详情弹窗内床旁绑定变更后同步刷新列表状态。 */
function handleDetailChanged() {
  void loadDevices()
}

function openDetailDialog(row: DeviceRow) {
  activeDeviceId.value = row.id
  detailVisible.value = true
}

function elTagType(color?: string) {
  if (color === 'red') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'green') {
    return 'success'
  }
  if (color === 'blue') {
    return 'primary'
  }
  return 'info'
}

onMounted(() => {
  void loadDevices()
  void loadTypeOptions()
})
</script>

<template>
  <section class="feature-page devices-view">
    <!-- 顶部标题 -->
    <header class="dv-header">
      <div class="dv-header__title">
        <h1 class="page-title">床旁设备</h1>
        <p class="dv-header__subtitle">
          监护仪、输液泵、摄像头等设备的
          <strong>只读台账</strong>
          。
          <br>
          设备主数据来自外部系统，列表展示
          <strong>镜像来源、外部主键与同步状态</strong>
          ，不提供新增、绑定、使用或巡检操作。
        </p>
      </div>
    </header>

    <!-- 搜索区 -->
    <div class="dv-search">
      <el-form :inline="true" size="default" @submit.prevent>
        <el-form-item label="设备类型">
          <el-select v-model="queryType" placeholder="全部类型" style="width: 150px">
            <el-option label="全部类型" value="" />
            <el-option
              v-for="opt in typeOptions"
              :key="opt.value"
              :label="opt.label"
              :value="opt.value"
            >
              <span class="dv-type-option">{{ opt.label }}</span>
              <span class="dv-type-option__status">
                {{ COLLECTION_STATUS_LABELS[opt.collectionStatus] }}
              </span>
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="患者/医生">
          <el-input v-model="patientKeyword" placeholder="输入姓名搜索" style="width: 160px" />
        </el-form-item>
        <el-form-item label="科室">
          <el-input v-model="dept" placeholder="急诊科/ICU..." style="width: 160px" />
        </el-form-item>
        <el-form-item label="设备编号/序列号">
          <el-input
            v-model="codeKeyword"
            placeholder="DEV-xxx"
            style="width: 160px"
            @keyup.enter="handleQuery"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleQuery">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
          <el-button type="primary" plain @click="addDeviceVisible = true">增加设备</el-button>
        </el-form-item>
      </el-form>
    </div>

    <!-- 状态筛选 tab -->
    <div class="dv-tabs">
      <button
        v-for="tab in FILTER_TABS"
        :key="tab.key"
        type="button"
        class="dv-tab"
        :class="{ 'is-active': filterKey === tab.key }"
        @click="handleFilterTab(tab.key)"
      >
        <span class="dv-tab__label">{{ tab.label }}</span>
        <span class="dv-tab__count">{{ countByStatus(tab.status) }}</span>
      </button>
    </div>

    <!-- 设备列表表格 -->
    <section v-loading="listLoading" class="dv-table">
      <el-table :data="devices" stripe size="default">
        <el-table-column prop="code" label="设备编号" width="150" fixed="left">
          <template #default="{ row }">
            <strong class="dv-code">{{ row.code }}</strong>
          </template>
        </el-table-column>
        <el-table-column label="设备类型" width="100">
          <template #default="{ row }">
            {{ typeLabelOf(row.typeCode) }}
          </template>
        </el-table-column>
        <el-table-column prop="orgDept" label="所属科室" min-width="200" show-overflow-tooltip />
        <el-table-column prop="boundDept" label="绑定科室" width="100">
          <template #default="{ row }">
            {{ row.boundDept || '—' }}
          </template>
        </el-table-column>
        <el-table-column prop="bedNo" label="关联床位" width="100">
          <template #default="{ row }">
            {{ row.bedNo || '—' }}
          </template>
        </el-table-column>
        <el-table-column prop="patientName" label="关联患者" width="100">
          <template #default="{ row }">
            {{ row.patientName || '—' }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="elTagType(statusColor(row.status))" size="small" effect="light">
              {{ statusLabel(row.status) ?? row.status }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="useDuration" label="使用时长" width="100" align="center">
          <template #default="{ row }">
            {{ row.useDuration ?? '—' }}
          </template>
        </el-table-column>
        <el-table-column label="镜像来源" width="110">
          <template #default="{ row }">
            {{ extSourceLabel(row.extSource) }}
          </template>
        </el-table-column>
        <el-table-column prop="extId" label="外部主键" width="150" show-overflow-tooltip />
        <el-table-column label="同步状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="syncStatusTagType(row.syncStatus)" size="small" effect="plain">
              {{ syncStatusLabel(row.syncStatus) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="syncedAt" label="同步时间" width="150" />
        <el-table-column label="操作" width="90" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="openDetailDialog(row)">
              详情
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="dv-table__footer">
        <span class="dv-table__total">共 {{ total }} 台设备</span>
        <el-pagination
          :current-page="pageNum"
          :page-size="pageSize"
          :total="total"
          layout="prev, pager, next"
          background
          @current-change="handlePageChange"
        />
      </div>
    </section>

    <DeviceDetailDialog v-model="detailVisible" :device-id="activeDeviceId" @changed="handleDetailChanged" />

    <!-- 增加设备弹窗：选择设备编号 + 输入接口路径 -->
    <AddDeviceDialog v-model="addDeviceVisible" @confirm="handleDeviceAdded" />
  </section>
</template>

<style scoped lang="scss">
.devices-view {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-xl);
}

/* --- 顶部标题 --- */
.dv-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;

  &__title {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  &__subtitle {
    margin: 0;
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
    line-height: 1.6;

    strong {
      color: var(--el-text-color-primary);
      font-weight: 600;
    }
  }
}

/* --- 搜索区 --- */
.dv-search {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: var(--spacing-md);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
}

.dv-type-option__status {
  float: right;
  margin-left: 12px;
  font-size: 11px;
  color: var(--el-text-color-placeholder);
}

/* --- 筛选 tab --- */
.dv-tabs {
  display: flex;
  gap: var(--spacing-xs);
  padding: var(--spacing-xs);
  border-radius: var(--border-radius-base);
  background: var(--color-bg-container);
}

.dv-tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border: none;
  border-radius: 16px;
  background: transparent;
  color: var(--el-text-color-regular);
  cursor: pointer;
  font-size: var(--font-size-sm);
  transition: background 0.15s;

  &:hover {
    background: var(--el-fill-color);
  }

  &.is-active {
    background: var(--el-color-primary);
    color: #fff;

    .dv-tab__count {
      background: rgb(255 255 255 / 28%);
      color: #fff;
    }
  }

  &__label {
    font-weight: 500;
  }

  &__count {
    min-width: 22px;
    padding: 0 6px;
    border-radius: 10px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-secondary);
    font-size: 11px;
    line-height: 18px;
    text-align: center;
  }
}

/* --- 设备表格 --- */
.dv-table {
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  overflow: hidden;

  &__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: var(--spacing-sm) var(--spacing-md);
    border-top: 1px solid var(--el-border-color-lighter);
  }

  &__total {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.dv-code {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: var(--font-size-sm);
  color: var(--el-color-primary);
}
</style>

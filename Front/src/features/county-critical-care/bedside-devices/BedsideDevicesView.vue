<script setup lang="ts">
import type {
  BedsideDevicesOverview,
  DeviceRow,
  DeviceStatus,
} from '@/shared/api/bedside-devices-api'
import { computed, onMounted, ref } from 'vue'
import { useDict } from '@/composables/useDict'
import BindDeviceDialog from '@/features/county-critical-care/bedside-devices/components/BindDeviceDialog.vue'
import DeviceDetailDialog from '@/features/county-critical-care/bedside-devices/components/DeviceDetailDialog.vue'
import EndUseDialog from '@/features/county-critical-care/bedside-devices/components/EndUseDialog.vue'
import StartUseDialog from '@/features/county-critical-care/bedside-devices/components/StartUseDialog.vue'
import UnbindDeviceDialog from '@/features/county-critical-care/bedside-devices/components/UnbindDeviceDialog.vue'
import { fetchBedsideDevices } from '@/shared/api/bedside-devices-api'
import { showActionError } from '@/utils/request'

type FilterKey = 'ALL' | DeviceStatus

const FILTER_TABS: Array<{ key: FilterKey; label: string; status?: DeviceStatus }> = [
  { key: 'ALL', label: '全部设备' },
  { key: 'IDLE', label: '空闲可领', status: 'IDLE' },
  { key: 'BOUND', label: '已绑定', status: 'BOUND' },
  { key: 'IN_USE', label: '使用中', status: 'IN_USE' },
  { key: 'MAINTENANCE', label: '维修中', status: 'MAINTENANCE' },
]

const TYPE_OPTIONS = ['全部', '监护仪', '输液泵', '除颤仪', '呼吸机', '检测仪']

const { label: statusLabel, color: statusColor } = useDict('device_status')

const overview = ref<BedsideDevicesOverview>({ devices: [], inspections: [] })
const loading = ref(false)
const filterKey = ref<FilterKey>('ALL')
const queryType = ref('全部')

// 弹窗状态
const bindDialogVisible = ref(false)
const startDialogVisible = ref(false)
const endDialogVisible = ref(false)
const detailDialogVisible = ref(false)
const unbindDialogVisible = ref(false)
const activeRow = ref<DeviceRow | null>(null)

async function loadData() {
  loading.value = true
  try {
    overview.value = await fetchBedsideDevices()
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void loadData()
})

const filteredDevices = computed(() => {
  let list = overview.value.devices
  if (filterKey.value !== 'ALL') {
    list = list.filter((d) => d.status === filterKey.value)
  }
  if (queryType.value !== '全部') {
    list = list.filter((d) => d.type === queryType.value)
  }
  return list
})

function countByStatus(status?: DeviceStatus) {
  if (!status) {
    return overview.value.devices.length
  }
  return overview.value.devices.filter((d) => d.status === status).length
}

function handleQuery() {
  // 纯前端筛选，已在 computed 里生效
}

function handleReset() {
  filterKey.value = 'ALL'
  queryType.value = '全部'
}

function openBindDialog(row: DeviceRow) {
  activeRow.value = row
  bindDialogVisible.value = true
}

function openStartDialog(row: DeviceRow) {
  activeRow.value = row
  startDialogVisible.value = true
}

function openEndDialog(row: DeviceRow) {
  activeRow.value = row
  endDialogVisible.value = true
}

function openDetailDialog(row: DeviceRow) {
  activeRow.value = row
  detailDialogVisible.value = true
}

function openUnbindDialog(row: DeviceRow) {
  activeRow.value = row
  unbindDialogVisible.value = true
}

function onDialogSubmitted() {
  void loadData()
}

function elTagType(c: string) {
  if (c === 'red') {
    return 'danger'
  }
  if (c === 'orange') {
    return 'warning'
  }
  if (c === 'green') {
    return 'success'
  }
  if (c === 'blue') {
    return 'primary'
  }
  return 'info'
}
</script>

<template>
  <section v-loading="loading" class="feature-page devices-view">
    <!-- 顶部标题 -->
    <header class="dv-header">
      <div class="dv-header__title">
        <h1 class="page-title">床旁设备与绑定</h1>
        <p class="dv-header__subtitle">
          监护仪、输液泵等设备
          <strong>绑定、使用与归还全周期管理</strong>
          。
          <br />
          <strong class="dv-flow">领用流程：</strong>
          空闲 → 绑定（科室/医生/患者）→ 开始使用（确认医生与时间）→ 结束使用（确认设备状态归还）→
          空闲。 设备状态异常时自动转入维修，并生成巡校验记录。
        </p>
      </div>
    </header>

    <!-- 搜索区 -->
    <div class="dv-search">
      <el-form :inline="true" size="default" @submit.prevent>
        <el-form-item label="设备类型">
          <el-select v-model="queryType" placeholder="全部" style="width: 120px">
            <el-option v-for="t in TYPE_OPTIONS" :key="t" :label="t" :value="t" />
          </el-select>
        </el-form-item>
        <el-form-item label="患者/医生">
          <el-input placeholder="输入姓名搜索" style="width: 160px" />
        </el-form-item>
        <el-form-item label="科室">
          <el-input placeholder="急诊科/ICU..." style="width: 160px" />
        </el-form-item>
        <el-form-item label="设备编号/序列号">
          <el-input placeholder="DEV-xxx" style="width: 160px" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleQuery">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
      <div class="dv-search__actions">
        <el-button>导出</el-button>
        <el-button type="primary">+ 新增设备</el-button>
      </div>
    </div>

    <!-- 状态筛选 tab -->
    <div class="dv-tabs">
      <button
        v-for="tab in FILTER_TABS"
        :key="tab.key"
        type="button"
        class="dv-tab"
        :class="{ 'is-active': filterKey === tab.key }"
        @click="filterKey = tab.key"
      >
        <span class="dv-tab__label">{{ tab.label }}</span>
        <span class="dv-tab__count">{{ countByStatus(tab.status) }}</span>
      </button>
    </div>

    <!-- 设备列表表格 -->
    <section class="dv-table">
      <el-table :data="filteredDevices" stripe size="default">
        <el-table-column prop="code" label="设备编号" width="160">
          <template #default="{ row }">
            <strong class="dv-code">{{ row.code }}</strong>
          </template>
        </el-table-column>
        <el-table-column prop="type" label="设备类型" width="100" />
        <el-table-column prop="orgDept" label="所属科室" min-width="200" show-overflow-tooltip />
        <el-table-column prop="boundDept" label="绑定科室" width="110">
          <template #default="{ row }">
            {{ row.boundDept || '—' }}
          </template>
        </el-table-column>
        <el-table-column prop="bedNo" label="关联床位" width="110">
          <template #default="{ row }">
            {{ row.bedNo || '—' }}
          </template>
        </el-table-column>
        <el-table-column prop="doctorName" label="关联医生" width="110">
          <template #default="{ row }">
            {{ row.doctorName || '—' }}
          </template>
        </el-table-column>
        <el-table-column prop="patientName" label="关联患者" width="110">
          <template #default="{ row }">
            {{ row.patientName || '—' }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="110" align="center">
          <template #default="{ row }">
            <el-tag :type="elTagType(statusColor(row.status) ?? '')" size="small" effect="light">
              {{ statusLabel(row.status) ?? row.status }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="useDuration" label="使用时长" width="110" align="center">
          <template #default="{ row }">
            {{ row.useDuration ?? '—' }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="260" fixed="right">
          <template #default="{ row }">
            <el-button
              v-if="row.status === 'IDLE'"
              type="primary"
              link
              size="small"
              @click="openBindDialog(row)"
            >
              绑定
            </el-button>
            <el-button
              v-if="row.status === 'BOUND'"
              type="success"
              link
              size="small"
              @click="openStartDialog(row)"
            >
              开始使用
            </el-button>
            <el-button
              v-if="row.status === 'IN_USE'"
              type="warning"
              link
              size="small"
              @click="openEndDialog(row)"
            >
              结束使用
            </el-button>
            <el-button type="info" link size="small" @click="openDetailDialog(row)">
              详情
            </el-button>
            <el-button v-if="row.status === 'MAINTENANCE'" type="danger" link size="small">
              维修
            </el-button>
            <el-button
              v-if="row.status === 'IN_USE' || row.status === 'MAINTENANCE'"
              type="danger"
              link
              size="small"
            >
              编辑
            </el-button>
            <el-button
              v-if="row.status === 'BOUND'"
              type="warning"
              link
              size="small"
              @click="openUnbindDialog(row)"
            >
              解绑
            </el-button>
            <el-button v-if="row.status === 'IDLE'" type="info" link size="small"> 编辑 </el-button>
          </template>
        </el-table-column>
      </el-table>
    </section>

    <!-- 设备巡检记录 -->
    <section class="dv-inspections">
      <header class="dv-inspections__header">
        <h2>设备巡检</h2>
        <el-button link type="primary">发起巡检</el-button>
      </header>
      <el-table :data="overview.inspections" stripe size="default">
        <el-table-column prop="deviceCode" label="设备" width="140">
          <template #default="{ row }">
            <strong class="dv-code">{{ row.deviceCode }}</strong>
          </template>
        </el-table-column>
        <el-table-column prop="itemName" label="巡检项" width="180" />
        <el-table-column label="结果" width="100" align="center">
          <template #default="{ row }">
            <span
              class="dv-insp-result"
              :class="{
                'dv-insp-result--abnormal': row.result === '异常',
                'dv-insp-result--normal': row.result === '正常',
              }"
            >
              {{ row.result === '异常' ? '⚠ 异常' : '正常' }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="inspector" label="巡检人" width="110" />
        <el-table-column prop="time" label="时间" width="200">
          <template #default="{ row }">
            {{ new Date(row.time).toLocaleString('zh-CN') }}
          </template>
        </el-table-column>
      </el-table>
    </section>

    <!-- 弹窗 -->
    <BindDeviceDialog v-model="bindDialogVisible" :row="activeRow" @submitted="onDialogSubmitted" />
    <StartUseDialog v-model="startDialogVisible" :row="activeRow" @submitted="onDialogSubmitted" />
    <EndUseDialog v-model="endDialogVisible" :row="activeRow" @submitted="onDialogSubmitted" />
    <UnbindDeviceDialog
      v-model="unbindDialogVisible"
      :row="activeRow"
      @submitted="onDialogSubmitted"
    />
    <DeviceDetailDialog v-model="detailDialogVisible" :row="activeRow" />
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

    .dv-flow {
      color: var(--el-color-primary);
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

  &__actions {
    display: flex;
    gap: var(--spacing-xs);
  }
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
}

.dv-code {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: var(--font-size-sm);
  color: var(--el-color-primary);
}

/* --- 巡检 --- */
.dv-inspections {
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  padding: var(--spacing-md) var(--spacing-lg);
  border: 1px solid var(--el-border-color-lighter);

  &__header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: var(--spacing-sm);

    h2 {
      margin: 0;
      font-size: var(--font-size-base);
      font-weight: 600;
    }
  }
}

.dv-insp-result {
  font-weight: 600;

  &--abnormal {
    color: var(--el-color-danger);
  }

  &--normal {
    color: var(--el-color-success);
  }
}
</style>

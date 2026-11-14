<script setup lang="ts">
import type {
  TransferAction,
  TransferQuery,
  TransferRow,
  TransferStatus,
} from '@/shared/api/hospital-transfer-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import { useTable } from '@/composables/useTable'
import TransferCreateDialog from '@/features/county-critical-care/hospital-transfer/components/TransferCreateDialog.vue'
import TransferHandoverDialog from '@/features/county-critical-care/hospital-transfer/components/TransferHandoverDialog.vue'
import TransferRecordCreateDialog from '@/features/county-critical-care/hospital-transfer/components/TransferRecordCreateDialog.vue'
import { HANDOVER_UNITS } from '@/features/handover-center/types/handover-unit'
import { addPatientEvent, fetchLedgerPatients } from '@/shared/api/handover-api'
import {
  fetchTransferList,
  transferAction,
  TransferVersionConflictError,
} from '@/shared/api/hospital-transfer-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const { label: statusLabel, color: statusColor } = useDict('transfer_status')
const {
  options: directionOptions,
  label: directionLabel,
  color: directionColor,
} = useDict('transfer_direction')
const { options: hospitalOptions } = useDict('hospital')

/** 状态 tab，key 直接对应后端状态码；空串表示「全部」 */
const STATUS_TABS: Array<'' | TransferStatus> = [
  '',
  'DRAFT',
  'SUBMITTED',
  'ACCEPTED',
  'DISPATCHED',
  'ARRIVED',
  'COMPLETED',
  'CANCELED',
]

/** 底部医院胶囊仅展示机构类字典项 */
const HOSPITAL_CHIPS = ['huaxi', 'weiyuan', 'lianjie', 'chuanshi']

const hospitalChips = computed(() =>
  hospitalOptions.value.filter((item) => HOSPITAL_CHIPS.includes(String(item.value))),
)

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
} = useTable<TransferRow, TransferQuery>({
  defaultQuery: { keyword: '', status: [], direction: '', hospital: '' },
  fetchFn: (params) => fetchTransferList(params),
})

const activeTab = ref<'' | TransferStatus>('')

function handleTabChange(name: string | number) {
  const value = String(name) as '' | TransferStatus
  activeTab.value = value
  query.value.status = value ? [value] : []
  void search()
}

/** 纯前端重置筛选条件后重新请求，不调用后端 reset 接口 */
function handleReset() {
  activeTab.value = ''
  void reset()
}

function switchHospital(label: string) {
  query.value.hospital = query.value.hospital === label ? '' : label
  void search()
}

const activeHospital = computed(() => query.value.hospital)

function statusTagType(value: string) {
  const c = statusColor(value)
  if (c === 'green') {
    return 'success'
  }
  if (c === 'red') {
    return 'danger'
  }
  if (c === 'orange') {
    return 'warning'
  }
  if (c === 'blue') {
    return 'primary'
  }
  return 'info'
}

function directionTagType(value: string) {
  const c = directionColor(value)
  if (c === 'green') {
    return 'success'
  }
  if (c === 'orange') {
    return 'warning'
  }
  return 'info'
}

type RowActionKey = 'detail' | 'edit' | 'handover' | 'cancel' | TransferAction

interface RowAction {
  key: RowActionKey
  label: string
  type: '' | 'primary' | 'success' | 'warning' | 'danger'
}

/** 按状态生成操作按钮：详情 + 当前状态可执行的流转动作 */
function rowActions(row: TransferRow): RowAction[] {
  const actions: RowAction[] = [{ key: 'detail', label: '详情', type: '' }]
  switch (row.status) {
    case 'DRAFT':
      actions.push({ key: 'edit', label: '编辑', type: '' })
      actions.push({ key: 'submit', label: '提交', type: 'primary' })
      break
    case 'SUBMITTED':
      actions.push({ key: 'receive', label: '接收', type: 'success' })
      break
    case 'ACCEPTED':
      actions.push({ key: 'dispatch', label: '发车', type: 'primary' })
      break
    case 'DISPATCHED':
      actions.push({ key: 'arrive', label: '到院', type: 'primary' })
      break
    case 'ARRIVED':
      actions.push({ key: 'handover', label: '交接', type: 'primary' })
      break
  }
  if (row.status !== 'COMPLETED' && row.status !== 'CANCELED') {
    actions.push({ key: 'cancel', label: '取消', type: 'danger' })
  }
  return actions
}

const ACTION_LABELS: Record<TransferAction, string> = {
  submit: '转诊申请已提交',
  receive: '已确认接收',
  dispatch: '救护车已发车',
  arrive: '已确认到院',
  complete: '交接已完成',
  cancel: '转诊已取消',
}

const router = useRouter()
const createDialogVisible = ref(false)
const handoverDialogVisible = ref(false)
const recordCreateVisible = ref(false)
const currentRow = ref<TransferRow | null>(null)

function openEdit(row: TransferRow) {
  currentRow.value = row
  createDialogVisible.value = true
}

function openHandover(row: TransferRow) {
  currentRow.value = row
  handoverDialogVisible.value = true
}

function openDetail(row: TransferRow) {
  router.push({ name: 'transfer-detail', params: { id: String(row.id) } })
}

/** POST /transfers/{id}/actions，请求体携带 version */
async function runAction(row: TransferRow, action: TransferAction) {
  try {
    await transferAction(row.id, { action, version: row.version })
    ElMessage.success(ACTION_LABELS[action])
    await refresh()
  } catch (error) {
    if (error instanceof TransferVersionConflictError) {
      ElMessage.warning(error.message)
      await refresh()
      return
    }
    showActionError(error)
  }
}

async function handleCancel(row: TransferRow) {
  try {
    await ElMessageBox.confirm(`确认取消患者「${row.patientName}」的转诊申请？`, '取消转诊', {
      confirmButtonText: '确认取消',
      cancelButtonText: '返回',
      type: 'warning',
    })
  } catch {
    return
  }
  await runAction(row, 'cancel')
}

function handleRowAction(row: TransferRow, key: RowActionKey) {
  if (key === 'detail') {
    openDetail(row)
    return
  }
  if (key === 'edit') {
    openEdit(row)
    return
  }
  if (key === 'handover') {
    openHandover(row)
    return
  }
  if (key === 'cancel') {
    void handleCancel(row)
    return
  }
  void runAction(row, key)
}

function openCreateDirect() {
  const draft = list.value.find((row) => row.status === 'DRAFT')
  if (!draft) {
    ElMessage.info('当前没有待发起的转诊草稿')
    return
  }
  openEdit(draft)
}

async function afterDialogSubmitted() {
  await refresh()
}

/** 交接完成后把转诊单作为 TRANSFER_IN 事件记入交班台账，失败不阻断原流程 */
async function afterHandoverSubmitted() {
  const row = currentRow.value
  await refresh()
  if (!row) {
    return
  }
  try {
    const targetUnit = row.direction === 'DOWN' ? 'OBSERVE' : 'RESCUE'
    const ledgerList = (
      await Promise.all(HANDOVER_UNITS.map((unit) => fetchLedgerPatients(unit)))
    ).flat()
    const ledger = ledgerList.find((patient) => patient.name === row.patientName)
    if (!ledger) {
      console.warn('[handover-sync] 未在交班台账匹配到患者', row.transferNo)
      return
    }
    await addPatientEvent(ledger.id, {
      type: 'TRANSFER_IN',
      targetUnit,
      transferNo: row.transferNo,
    })
    ElMessage.success('已同步记入交班台账')
  } catch {
    ElMessage.warning('交班台账同步失败，不影响转诊流程')
  }
}
</script>

<template>
  <section class="feature-page hospital-transfer-view">
    <!-- 顶部一行：标题+医院胶囊 (左) | 状态tab+发起按钮 (右) -->
    <header class="htv-header">
      <div class="htv-header__left">
        <h1 class="page-title">医院转诊</h1>
        <div class="htv-hospitals">
          <button
            v-for="item in hospitalChips"
            :key="String(item.value)"
            type="button"
            class="htv-hospitals__chip"
            :class="{ 'is-active': activeHospital === item.label }"
            @click="switchHospital(item.label)"
          >
            {{ item.label }}
          </button>
        </div>
      </div>

      <div class="htv-header__right">
        <el-tabs v-model="activeTab" class="htv-tabs" @tab-change="handleTabChange">
          <el-tab-pane v-for="tab in STATUS_TABS" :key="tab" :name="tab">
            <template #label>
              <span>{{ tab ? statusLabel(tab) : '全部' }}</span>
              <span v-if="!tab" class="htv-tabs__count">{{ total }}</span>
            </template>
          </el-tab-pane>
        </el-tabs>
        <el-button type="primary" @click="openCreateDirect">发起转诊申请</el-button>
      </div>
    </header>

    <!-- 查询区 -->
    <SearchForm class="htv-search" @search="search" @reset="handleReset">
      <el-form-item label="关键词">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="转诊编号 / 患者姓名"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="转诊方向">
        <el-select v-model="query.direction" clearable placeholder="全部方向" @change="search">
          <el-option
            v-for="item in directionOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" @click="recordCreateVisible = true"> 新增转诊记录 </el-button>
      </el-form-item>
    </SearchForm>

    <!-- 表格 -->
    <DataTable
      class="htv-table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <el-table-column prop="transferNo" label="转诊编号" width="170" fixed="left" />
      <el-table-column prop="patientName" label="患者" width="90" />
      <el-table-column label="转出机构 / 科室" min-width="200">
        <template #default="{ row }"> {{ row.fromHospital }} · {{ row.fromDept }} </template>
      </el-table-column>
      <el-table-column label="转入机构 / 科室" min-width="200">
        <template #default="{ row }"> {{ row.toHospital }} · {{ row.toDept }} </template>
      </el-table-column>
      <el-table-column prop="reason" label="转诊原因" min-width="220" show-overflow-tooltip />
      <el-table-column label="方向" width="90" align="center">
        <template #default="{ row }">
          <el-tag :type="directionTagType(row.direction)" size="small">
            {{ directionLabel(row.direction) }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="状态" width="100" align="center">
        <template #default="{ row }">
          <el-tag :type="statusTagType(row.status)" size="small">
            {{ statusLabel(row.status) }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="发起时间" width="160">
        <template #default="{ row }">
          {{ formatDate(row.createdAt) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="260" fixed="right" align="center">
        <template #default="{ row }">
          <el-button
            v-for="act in rowActions(row)"
            :key="act.key"
            :type="act.type"
            link
            @click="handleRowAction(row, act.key)"
          >
            {{ act.label }}
          </el-button>
        </template>
      </el-table-column>
    </DataTable>

    <!-- 弹窗 -->
    <TransferCreateDialog
      v-model="createDialogVisible"
      :row="currentRow"
      @submitted="afterDialogSubmitted"
    />
    <TransferHandoverDialog
      v-model="handoverDialogVisible"
      :row="currentRow"
      @submitted="afterHandoverSubmitted"
    />
    <TransferRecordCreateDialog v-model="recordCreateVisible" @created="afterDialogSubmitted" />
  </section>
</template>

<style scoped lang="scss">
.hospital-transfer-view {
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
}

.htv-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  &__left {
    display: flex;
    align-items: center;
    gap: var(--spacing-lg);
    flex-wrap: wrap;
  }

  &__right {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    flex-shrink: 0;
  }
}

.htv-tabs {
  .htv-tabs__count {
    margin-left: var(--spacing-xs);
    padding: 0 6px;
    border-radius: 10px;
    background: var(--el-color-primary-light-5);
    color: var(--el-color-primary);
    font-size: var(--font-size-xs);
    line-height: 18px;
  }
}

.htv-table {
  flex: 1;
}

.htv-hospitals {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  padding: var(--spacing-sm) var(--spacing-md);
  background: var(--color-bg-container);
  border-radius: var(--border-radius-base);

  &__chip {
    padding: 6px 16px;
    border-radius: 20px;
    border: 1px solid var(--el-border-color);
    background: var(--el-bg-color);
    color: var(--el-text-color-regular);
    cursor: pointer;
    font-size: var(--font-size-sm);
    transition: all 0.2s;

    &:hover {
      border-color: var(--el-color-primary);
      color: var(--el-color-primary);
    }

    &.is-active {
      background: var(--el-color-primary);
      border-color: var(--el-color-primary);
      color: #fff;
    }
  }
}

@media (width <= 1200px) {
  .htv-header {
    flex-direction: column;
    align-items: stretch;

    &__right {
      justify-content: flex-end;
    }
  }
}
</style>

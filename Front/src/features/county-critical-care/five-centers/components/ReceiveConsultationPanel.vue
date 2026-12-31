<script setup lang="ts">
import type {
  CenterKey,
  ReceiveConsultationRow,
  ReceiveConsultSource,
  ReceiveConsultStatus,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import { Search } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useDebounceFn } from '@/composables/useDebounce'
import { useDict } from '@/composables/useDict'
import { usePagination } from '@/composables/usePagination'
import {
  acceptReceiveConsultation,
  completeReceiveConsultation,
  fetchReceiveConsultations,
} from '@/shared/api/five-centers-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

type TagType = 'primary' | 'success' | 'warning' | 'danger' | 'info'

interface StatusTab {
  key: ReceiveConsultStatus
  label: string
}

const props = defineProps<{
  centerKey: CenterKey
}>()

const emit = defineEmits<{
  changed: []
}>()

const { label: statusLabel, color: statusColor } = useDict('receive_consult_status')

/** 接收列表固定按「待处理 / 处理中 / 已处理」三个状态分栏。 */
const STATUS_TABS: StatusTab[] = [
  { key: 'PENDING', label: '待处理' },
  { key: 'PROCESSING', label: '处理中' },
  { key: 'PROCESSED', label: '已处理' },
]

const SOURCE_META: Record<ReceiveConsultSource, { label: string; tag: TagType }> = {
  ambulance: { label: '120 车', tag: 'danger' },
  grassroots: { label: '下级机构', tag: 'info' },
}

const rows = ref<ReceiveConsultationRow[]>([])
const loading = ref(false)
const actingId = ref<number | null>(null)
const activeStatus = ref<ReceiveConsultStatus>('PENDING')
const keyword = ref('')
const { pageNum, pageSize, total, setTotal, resetPage, onPageChange } = usePagination({
  pageSize: 5,
})

let requestSeq = 0

watch(
  () => props.centerKey,
  () => {
    activeStatus.value = 'PENDING'
    keyword.value = ''
    resetPage()
    rows.value = []
    void load()
  },
)

watch(activeStatus, () => {
  resetPage()
  void load()
})

const applyKeyword = useDebounceFn(() => {
  resetPage()
  void load()
}, 300)

onMounted(() => {
  void load()
})

const emptyText = computed(() => {
  const tab = STATUS_TABS.find((item) => item.key === activeStatus.value)
  return `暂无${tab?.label ?? ''}的会诊申请`
})

function statusTagType(status: ReceiveConsultStatus): TagType {
  const color = statusColor(status)
  if (color === 'green') {
    return 'success'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'blue') {
    return 'primary'
  }
  return 'info'
}

function sourceMeta(row: ReceiveConsultationRow) {
  return SOURCE_META[row.source]
}

function createdAtText(row: ReceiveConsultationRow) {
  return formatDate(row.createdAt, 'MM-DD HH:mm')
}

async function load() {
  const current = ++requestSeq
  loading.value = true
  try {
    const result = await fetchReceiveConsultations({
      centerCode: props.centerKey,
      status: activeStatus.value,
      keyword: keyword.value.trim(),
      pageNum: pageNum.value,
      pageSize: pageSize.value,
    })
    if (current !== requestSeq) {
      return
    }
    rows.value = result.list
    setTotal(result.total)
  } finally {
    if (current === requestSeq) {
      loading.value = false
    }
  }
}

function handlePageChange(page: number) {
  onPageChange(page)
  void load()
}

async function refresh() {
  await load()
  emit('changed')
}

/** 接收会诊：待处理 → 处理中（请求体携带 version 乐观锁） */
async function handleAccept(row: ReceiveConsultationRow) {
  if (actingId.value !== null) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认接收来自「${row.sourceName}」的患者「${row.patientName}」的会诊申请？`,
      '接收会诊',
      { confirmButtonText: '确认接收', cancelButtonText: '暂不接收', type: 'warning' },
    )
  } catch (error) {
    if (error !== 'cancel') {
      showActionError(error)
    }
    return
  }
  actingId.value = row.id
  try {
    const updated = await acceptReceiveConsultation({
      center: props.centerKey,
      id: row.id,
      version: row.version,
    })
    ElMessage.success(`已接收会诊，${updated.handlerName ?? '值班医生'} 开始处理`)
    await refresh()
  } catch (error) {
    showActionError(error)
  } finally {
    actingId.value = null
  }
}

/** 完成处理：处理中 → 已处理（请求体携带 version 乐观锁） */
async function handleComplete(row: ReceiveConsultationRow) {
  if (actingId.value !== null) {
    return
  }
  let note: string
  try {
    const { value } = await ElMessageBox.prompt(
      `患者「${row.patientName}」由 ${row.handlerName ?? '值班医生'} 接诊，请填写处理意见。`,
      `完成处理 · ${row.consultNo}`,
      {
        confirmButtonText: '完成处理',
        cancelButtonText: '取消',
        inputPlaceholder: '例如：已启动导管室备用，等待患者到院',
        inputValidator: (input: string) => {
          if (!input.trim()) {
            return '请填写处理意见'
          }
          return true
        },
      },
    )
    note = value
  } catch (error) {
    if (error !== 'cancel') {
      showActionError(error)
    }
    return
  }
  actingId.value = row.id
  try {
    await completeReceiveConsultation({
      center: props.centerKey,
      id: row.id,
      version: row.version,
      note,
    })
    ElMessage.success(`会诊 ${row.consultNo} 已处理完毕`)
    await refresh()
  } catch (error) {
    showActionError(error)
  } finally {
    actingId.value = null
  }
}

function handleRecord(row: ReceiveConsultationRow) {
  ElMessageBox.alert(
    `接诊医生：${row.handlerName ?? '—'}\n处理意见：${row.note ?? '—'}\n完成时间：${formatDate(row.handledAt)}`,
    `会诊记录 · ${row.consultNo}`,
    { confirmButtonText: '知道了', showCancelButton: false },
  )
}
</script>

<template>
  <section class="fc-consult">
    <header class="fc-consult__head">
      <h2 class="fc-consult__title">接收会诊</h2>
      <p class="fc-consult__desc">
        接收 120 救护车与下级机构发起的会诊申请，本院作为下级备用接收方。
      </p>
    </header>

    <el-tabs v-model="activeStatus" class="fc-consult__tabs">
      <el-tab-pane v-for="tab in STATUS_TABS" :key="tab.key" :name="tab.key">
        <template #label>
          <span>{{ tab.label }}</span>
        </template>
      </el-tab-pane>
    </el-tabs>

    <div class="fc-consult__body">
      <div class="fc-consult__filter">
        <el-input
          v-model="keyword"
          class="fc-consult__search"
          placeholder="会诊编号、患者、发起方"
          clearable
          @input="applyKeyword"
          @clear="applyKeyword"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
      </div>

      <el-table v-loading="loading" :data="rows" row-key="id" border :empty-text="emptyText">
        <el-table-column prop="consultNo" label="会诊编号" min-width="150" fixed="left" />
        <el-table-column label="来源" width="96" align="center">
          <template #default="{ row }">
            <el-tag :type="sourceMeta(row).tag" size="small" effect="plain">
              {{ sourceMeta(row).label }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="sourceName" label="发起方" min-width="140" show-overflow-tooltip />
        <el-table-column prop="patientName" label="患者" min-width="90" />
        <el-table-column label="性别 / 年龄" width="100" align="center">
          <template #default="{ row }">
            {{ row.gender === 'female' ? '女' : '男' }} / {{ row.age }}
          </template>
        </el-table-column>
        <el-table-column
          prop="chiefComplaint"
          label="主诉 / 初步诊断"
          min-width="200"
          show-overflow-tooltip
        />
        <el-table-column
          prop="initiatorName"
          label="申请人"
          min-width="130"
          show-overflow-tooltip
        />
        <el-table-column label="发起时间" width="100">
          <template #default="{ row }">
            {{ createdAtText(row) }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="90" align="center">
          <template #default="{ row }">
            <el-tag :type="statusTagType(row.status)" size="small">
              {{ statusLabel(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="130" fixed="right" align="center">
          <template #default="{ row }">
            <el-button
              v-if="row.status === 'PENDING'"
              type="primary"
              link
              :loading="actingId === row.id"
              @click="handleAccept(row)"
            >
              接收会诊
            </el-button>
            <el-button
              v-else-if="row.status === 'PROCESSING'"
              type="success"
              link
              :loading="actingId === row.id"
              @click="handleComplete(row)"
            >
              完成处理
            </el-button>
            <el-button v-else link @click="handleRecord(row)"> 记录 </el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="fc-consult__pager">
        <el-pagination
          layout="total, prev, pager, next"
          :current-page="pageNum"
          :page-size="pageSize"
          :total="total"
          @current-change="handlePageChange"
        />
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.fc-consult__head {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: var(--spacing-sm) var(--spacing-lg);
  margin-bottom: var(--spacing-sm);
}

.fc-consult__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.fc-consult__desc {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--el-text-color-secondary);
}

.fc-consult__tabs {
  margin-bottom: var(--spacing-sm);

  :deep(.el-tabs__header) {
    margin-bottom: 0;
  }
}

.fc-consult__body {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
}

.fc-consult__filter {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.fc-consult__search {
  width: 280px;
}

.fc-consult__pager {
  display: flex;
  justify-content: flex-end;
}
</style>

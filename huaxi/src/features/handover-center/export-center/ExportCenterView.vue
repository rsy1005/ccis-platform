<script setup lang="ts">
import type {
  ExportFilter,
  ExportTask,
  ExportTaskStatus,
  TemplateCheckIssue,
  TemplateCheckResult,
  UnitSummaryRow,
} from '@/features/handover-center/types/handover-export'
import type { HandoverUnit, ShiftCode } from '@/features/handover-center/types/handover-unit'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import { useExport } from '@/composables/useExport'
import { EXPORT_TEMPLATES } from '@/features/handover-center/constants/export-templates'
import { HANDOVER_TEMPLATES } from '@/features/handover-center/constants/handover-templates'
import { HANDOVER_UNITS, SHIFT_CODES } from '@/features/handover-center/types/handover-unit'
import {
  checkTemplate,
  createExportTask,
  fetchExportTasks,
  fetchUnitSummary,
  handoverBusinessDate,
} from '@/shared/api/handover-api'
import DataTable from '@/shared/ui/DataTable.vue'
import { formatDate } from '@/utils/format-date'
import TemplateCheckPanel from './components/TemplateCheckPanel.vue'
import UnitSummaryPreview from './components/UnitSummaryPreview.vue'

const { options: unitOptions, label: unitLabel } = useDict('handover_unit')
const { options: shiftOptions, label: shiftLabel } = useDict('handover_shift')
const { loading: downloadLoading, download } = useExport()
const router = useRouter()

const STATUS_LABELS: Record<ExportTaskStatus, string> = {
  GENERATING: '生成中',
  SUCCESS: '成功',
  FAILED: '失败',
}

const STATUS_TAG_TYPES: Record<ExportTaskStatus, 'success' | 'warning' | 'danger'> = {
  GENERATING: 'warning',
  SUCCESS: 'success',
  FAILED: 'danger',
}

const dateRange = ref<[string, string]>([handoverBusinessDate, handoverBusinessDate])
const units = ref<HandoverUnit[]>([...HANDOVER_UNITS])
const shifts = ref<ShiftCode[]>([...SHIFT_CODES])
const templateId = ref(EXPORT_TEMPLATES[0].id)
const historyDate = ref<[string, string] | null>(null)
const historyUnits = ref<HandoverUnit[]>([])
const printVisible = ref(false)

const summaries = ref<Record<HandoverUnit, UnitSummaryRow[]>>({
  RESCUE: [],
  OBSERVE: [],
  FEVER: [],
  EICU: [],
})
const summaryLoading = ref<Record<HandoverUnit, boolean>>({
  RESCUE: false,
  OBSERVE: false,
  FEVER: false,
  EICU: false,
})

const check = ref<TemplateCheckResult | null>(null)
const checkLoading = ref(false)
const exportLoading = ref(false)

const tasks = ref<ExportTask[]>([])
const tasksLoading = ref(false)
const pageNum = ref(1)
const pageSize = ref(10)
const redownloading = ref('')

interface UnitSummaryExport {
  unit: HandoverUnit
  rows: UnitSummaryRow[]
}

const selectedUnits = computed(() => HANDOVER_UNITS.filter((unit) => units.value.includes(unit)))

const selectedShifts = computed(() => SHIFT_CODES.filter((shift) => shifts.value.includes(shift)))

const exportFilter = computed<ExportFilter>(() => ({
  dateFrom: dateRange.value[0],
  dateTo: dateRange.value[1],
  units: [...selectedUnits.value],
  shifts: [...selectedShifts.value],
  templateId: templateId.value,
}))

const exportDisabled = computed(
  () => selectedUnits.value.length === 0 || selectedShifts.value.length === 0,
)

const exportLabel = computed(() =>
  check.value && !check.value.passed ? '导出预览版（带水印）' : '导出交班汇总',
)

const currentTemplate = computed(
  () => EXPORT_TEMPLATES.find((item) => item.id === templateId.value) ?? EXPORT_TEMPLATES[0],
)

const totalTasks = computed(() => tasks.value.length)
const pagedTasks = computed(() =>
  tasks.value.slice((pageNum.value - 1) * pageSize.value, pageNum.value * pageSize.value),
)

function displayUnit(unit: HandoverUnit) {
  return unitLabel(unit) || HANDOVER_TEMPLATES[unit].label
}

function errorText(error: unknown, fallback: string) {
  return error instanceof Error && error.message ? error.message : fallback
}

async function loadSummaries() {
  const target = [...selectedUnits.value]
  if (target.length === 0) {
    summaries.value = { RESCUE: [], OBSERVE: [], FEVER: [], EICU: [] }
    return
  }
  await Promise.all(
    target.map(async (unit) => {
      summaryLoading.value[unit] = true
      try {
        summaries.value[unit] = await fetchUnitSummary(unit, dateRange.value[1])
      } catch (error) {
        summaries.value[unit] = []
        ElMessage.error(errorText(error, `${displayUnit(unit)}汇总加载失败`))
      } finally {
        summaryLoading.value[unit] = false
      }
    }),
  )
}

async function runCheck(): Promise<TemplateCheckResult | null> {
  if (selectedUnits.value.length === 0 || selectedShifts.value.length === 0) {
    check.value = null
    return null
  }
  checkLoading.value = true
  try {
    check.value = await checkTemplate(exportFilter.value)
    return check.value
  } catch (error) {
    check.value = null
    ElMessage.error(errorText(error, '导出前置校验失败'))
    return null
  } finally {
    checkLoading.value = false
  }
}

async function fetchSummariesFor(unitList: HandoverUnit[], date: string) {
  return Promise.all(
    unitList.map(async (unit): Promise<UnitSummaryExport> => ({
      unit,
      rows: await fetchUnitSummary(unit, date),
    })),
  )
}

function csvCell(value: string | number) {
  const text = String(value)
  return /[",\r\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text
}

function buildCsvBlob(list: UnitSummaryExport[]) {
  const lines: Array<Array<string | number>> = [['单元', '项目', '早班', '中班', '夜班', '24h合计']]
  for (const item of list) {
    for (const row of item.rows) {
      lines.push([
        displayUnit(item.unit),
        row.label,
        row.morning,
        row.afternoon,
        row.night,
        row.total,
      ])
    }
  }
  const content = lines.map((line) => line.map(csvCell).join(',')).join('\r\n')
  return new Blob([`\uFEFF${content}`], { type: 'text/csv;charset=utf-8;' })
}

function csvFileName(name: string) {
  return /\.xlsx$/i.test(name) ? name.replace(/\.xlsx$/i, '.csv') : `${name}.csv`
}

async function handleExport() {
  if (exportDisabled.value) {
    ElMessage.warning('请至少选择一个单元和班次')
    return
  }
  const result = await runCheck()
  if (!result) {
    return
  }
  if (!result.passed) {
    try {
      await ElMessageBox.confirm(
        '存在区块缺失、必填字段未填、未锁定交班单或空特殊患者，导出文件将带水印仅供预览。是否继续？',
        '导出预览版',
        { confirmButtonText: '继续导出', cancelButtonText: '返回', type: 'warning' },
      )
    } catch {
      return
    }
  }
  exportLoading.value = true
  try {
    const task = await createExportTask(exportFilter.value)
    const list = await fetchSummariesFor(task.filter.units, task.filter.dateTo)
    await download(() => Promise.resolve(buildCsvBlob(list)), csvFileName(task.fileName))
    ElMessage.success(task.watermark ? '预览版已导出（带水印）' : '交班汇总已导出')
    await loadTasks()
  } catch (error) {
    ElMessage.error(errorText(error, '导出失败'))
  } finally {
    exportLoading.value = false
  }
}

/** 历史记录重新导出：回填筛选条件后复用正式导出流程 */
async function handleReExport(task: ExportTask) {
  dateRange.value = [task.filter.dateFrom, task.filter.dateTo]
  units.value = [...task.filter.units]
  shifts.value = [...task.filter.shifts]
  templateId.value = task.filter.templateId
  await nextTick()
  await handleExport()
}

/** 校验定位：字段级回填报页，患者级回特殊患者页 */
function openIssue(issue: TemplateCheckIssue) {
  if (issue.kind === 'SPECIAL_EMPTY' && issue.patientId) {
    void router.push({ name: 'handover-special', params: { patientId: issue.patientId } })
    return
  }
  void router.push({ name: 'handover-shift', params: { sheetId: issue.sheetId } })
}

function printSheet() {
  window.print()
}

async function loadTasks(resetPage = false) {
  tasksLoading.value = true
  try {
    tasks.value = await fetchExportTasks({
      dateFrom: historyDate.value?.[0],
      dateTo: historyDate.value?.[1],
      units: historyUnits.value.length ? [...historyUnits.value] : undefined,
    })
    if (resetPage) {
      pageNum.value = 1
    }
    const maxPage = Math.max(1, Math.ceil(tasks.value.length / pageSize.value))
    if (pageNum.value > maxPage) {
      pageNum.value = maxPage
    }
  } catch (error) {
    ElMessage.error(errorText(error, '导出历史加载失败'))
  } finally {
    tasksLoading.value = false
  }
}

async function handleRedownload(task: ExportTask) {
  if (task.status !== 'SUCCESS') {
    ElMessage.warning('该任务未成功生成文件，无法下载')
    return
  }
  redownloading.value = task.id
  try {
    const list = await fetchSummariesFor(task.filter.units, task.filter.dateTo)
    await download(() => Promise.resolve(buildCsvBlob(list)), csvFileName(task.fileName))
  } catch (error) {
    ElMessage.error(errorText(error, '重新下载失败'))
  } finally {
    redownloading.value = ''
  }
}

function filterSummary(filter: ExportFilter) {
  const dateText =
    filter.dateFrom === filter.dateTo ? filter.dateFrom : `${filter.dateFrom}~${filter.dateTo}`
  const unitText = filter.units.map(displayUnit).join('、') || '全部单元'
  const shiftText = filter.shifts.map((shift) => shiftLabel(shift)).join('、') || '全部班次'
  const templateText =
    EXPORT_TEMPLATES.find((item) => item.id === filter.templateId)?.label ?? filter.templateId
  return `${dateText} · ${unitText} · ${shiftText} · ${templateText}`
}

function handlePageChange(page: number) {
  pageNum.value = page
}

function handlePageSizeChange(size: number) {
  pageSize.value = size
  pageNum.value = 1
}

watch(
  [units, dateRange],
  () => {
    void loadSummaries()
    void runCheck()
  },
  { deep: true },
)

watch([shifts, templateId], () => {
  void runCheck()
})

onMounted(() => {
  void loadSummaries()
  void runCheck()
  void loadTasks()
})
</script>

<template>
  <section class="export-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">交班本导出</h1>
        <p class="page-head__subtitle">
          按交班日、单元与班次汇总交班本，前置校验通过后导出 CSV（UTF-8 BOM，可用 Excel 打开）
        </p>
      </div>
      <div class="page-head__actions">
        <el-button :loading="checkLoading" @click="runCheck">重新校验</el-button>
        <el-button :disabled="selectedUnits.length === 0" @click="printVisible = true">
          打印预览
        </el-button>
        <el-button
          type="primary"
          :loading="exportLoading || downloadLoading"
          :disabled="exportDisabled"
          @click="handleExport"
        >
          {{ exportLabel }}
        </el-button>
      </div>
    </header>

    <!-- 筛选区 -->
    <section class="panel">
      <el-form label-width="84px" class="filter-form">
        <el-form-item label="交班日">
          <el-date-picker
            v-model="dateRange"
            type="daterange"
            value-format="YYYY-MM-DD"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            unlink-panels
          />
        </el-form-item>
        <el-form-item label="交班单元">
          <el-select v-model="units" multiple collapse-tags placeholder="请选择单元">
            <el-option
              v-for="item in unitOptions"
              :key="String(item.value)"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="班次">
          <el-select v-model="shifts" multiple collapse-tags placeholder="请选择班次">
            <el-option
              v-for="item in shiftOptions"
              :key="String(item.value)"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="导出模板">
          <div class="template-pick">
            <el-select v-model="templateId" placeholder="请选择模板">
              <el-option
                v-for="item in EXPORT_TEMPLATES"
                :key="item.id"
                :label="item.label"
                :value="item.id"
              />
            </el-select>
            <div class="template-preview">
              <span class="template-preview__desc">{{ currentTemplate.description }}</span>
              <div class="template-preview__cols">
                <el-tag
                  v-for="column in currentTemplate.columns"
                  :key="column"
                  size="small"
                  effect="plain"
                >
                  {{ column }}
                </el-tag>
              </div>
              <span class="template-preview__units">
                适用单元：{{ currentTemplate.units.map(displayUnit).join('、') }}
              </span>
            </div>
          </div>
        </el-form-item>
      </el-form>
    </section>

    <!-- 单元汇总预览 -->
    <UnitSummaryPreview
      :units="selectedUnits"
      :summaries="summaries"
      :loading="summaryLoading"
      :date="dateRange[1]"
    />

    <!-- 前置校验 -->
    <TemplateCheckPanel :check="check" :loading="checkLoading" @open="openIssue" />

    <!-- 导出历史 -->
    <DataTable
      :data="pagedTasks"
      :loading="tasksLoading"
      :total="totalTasks"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <template #toolbar>
        <h2 class="panel-title">导出历史</h2>
        <el-date-picker
          v-model="historyDate"
          type="daterange"
          size="small"
          value-format="YYYY-MM-DD"
          range-separator="至"
          start-placeholder="开始日期"
          end-placeholder="结束日期"
          unlink-panels
          class="history-filter"
        />
        <el-select
          v-model="historyUnits"
          multiple
          collapse-tags
          size="small"
          placeholder="全部单元"
          class="history-filter"
        >
          <el-option
            v-for="item in unitOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-button size="small" type="primary" plain @click="loadTasks(true)">查询</el-button>
        <el-button class="refresh-btn" size="small" :loading="tasksLoading" @click="loadTasks()">
          刷新
        </el-button>
      </template>
      <el-table-column label="导出时间" width="170">
        <template #default="{ row }">{{ formatDate(row.createdAt) }}</template>
      </el-table-column>
      <el-table-column prop="operator" label="操作人" width="110" />
      <el-table-column prop="fileName" label="文件名" min-width="220" show-overflow-tooltip />
      <el-table-column label="状态" width="90" align="center">
        <template #default="{ row }">
          <el-tag :type="STATUS_TAG_TYPES[row.status as ExportTaskStatus]" size="small">
            {{ STATUS_LABELS[row.status as ExportTaskStatus] }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="水印" width="90" align="center">
        <template #default="{ row }">
          <el-tag :type="row.watermark ? 'warning' : 'info'" size="small">
            {{ row.watermark ? '水印版' : '正式版' }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="参数摘要" min-width="320" show-overflow-tooltip>
        <template #default="{ row }">{{ filterSummary(row.filter) }}</template>
      </el-table-column>
      <el-table-column label="操作" width="170" align="center" fixed="right">
        <template #default="{ row }">
          <el-button
            link
            type="primary"
            :loading="redownloading === row.id"
            @click="handleRedownload(row)"
          >
            重新下载
          </el-button>
          <el-button link type="primary" @click="handleReExport(row)">重新导出</el-button>
        </template>
      </el-table-column>
    </DataTable>

    <!-- 打印预览：A4 版交班汇总 -->
    <el-dialog v-model="printVisible" title="打印预览" width="860px" append-to-body>
      <div class="print-sheet">
        <header class="print-sheet__head">
          <h1>四川大学华西医院急诊科 · 交班汇总</h1>
          <p>
            {{ dateRange[0] }} 至 {{ dateRange[1] }} ·
            {{ selectedShifts.map((item) => shiftLabel(item)).join('、') }} · 模板：{{
              currentTemplate.label
            }}
          </p>
          <p v-if="check && !check.passed" class="print-sheet__watermark">
            预览版：存在未通过的校验项，打印件仅用于内部核对
          </p>
        </header>
        <section v-for="unit in selectedUnits" :key="unit" class="print-sheet__unit">
          <h2>{{ displayUnit(unit) }}</h2>
          <table>
            <thead>
              <tr>
                <th>项目</th>
                <th>早班</th>
                <th>中班</th>
                <th>夜班</th>
                <th>24h 合计</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in summaries[unit]" :key="row.label">
                <td>{{ row.label }}</td>
                <td class="print-sheet__num">{{ row.morning }}</td>
                <td class="print-sheet__num">{{ row.afternoon }}</td>
                <td class="print-sheet__num">{{ row.night }}</td>
                <td class="print-sheet__num">{{ row.total }}</td>
              </tr>
              <tr v-if="summaries[unit].length === 0">
                <td colspan="5" class="print-sheet__empty">暂无汇总数据</td>
              </tr>
            </tbody>
          </table>
        </section>
        <footer class="print-sheet__foot">筛选条件：{{ filterSummary(exportFilter) }}</footer>
      </div>
      <template #footer>
        <el-button @click="printVisible = false">关闭</el-button>
        <el-button type="primary" @click="printSheet">打印</el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.export-page {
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
  flex-shrink: 0;
}

.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.filter-form {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 2px 24px;
}

.filter-form :deep(.el-select),
.filter-form :deep(.el-date-editor) {
  width: 100%;
}

.template-pick {
  display: flex;
  flex-direction: column;
  gap: 8px;
  width: 100%;
}

.template-preview {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 10px;
  align-items: center;
}

.template-preview__desc,
.template-preview__units {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.template-preview__cols {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.history-filter {
  width: 200px;
}

.print-sheet {
  padding: 4px;
  color: #1d1d1f;
}

.print-sheet__head {
  padding-bottom: 10px;
  margin-bottom: 14px;
  text-align: center;
  border-bottom: 2px solid #1d1d1f;
}

.print-sheet__head h1 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
}

.print-sheet__head p {
  margin: 6px 0 0;
  font-size: 12px;
  color: #555;
}

.print-sheet__watermark {
  color: #c45656;
  font-weight: 600;
}

.print-sheet__unit {
  margin-bottom: 16px;
}

.print-sheet__unit h2 {
  margin: 0 0 6px;
  font-size: 14px;
  font-weight: 600;
}

.print-sheet table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

.print-sheet th,
.print-sheet td {
  padding: 4px 6px;
  text-align: left;
  border: 1px solid #8a8a8a;
}

.print-sheet th {
  font-weight: 600;
  background: #f2f2f2;
}

.print-sheet__num {
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.print-sheet__empty {
  color: #999;
  text-align: center;
}

.print-sheet__foot {
  padding-top: 10px;
  margin-top: 16px;
  font-size: 11px;
  color: #555;
  border-top: 1px dashed #8a8a8a;
}

.refresh-btn {
  margin-left: auto;
}
</style>

<style lang="scss">
@media print {
  body * {
    visibility: hidden;
  }

  .print-sheet,
  .print-sheet * {
    visibility: visible;
  }

  .print-sheet {
    position: fixed;
    top: 0;
    right: 0;
    left: 0;
    padding: 0 8mm;
    background: #fff;
  }

  @page {
    size: A4;
    margin: 12mm;
  }
}
</style>

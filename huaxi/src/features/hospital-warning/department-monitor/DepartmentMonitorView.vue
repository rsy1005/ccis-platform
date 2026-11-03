<script setup lang="ts">
import type {
  BedOccupancyRow,
  DepartmentDetail,
  DepartmentMonitorData,
  DepartmentMonitorTab,
  DepartmentRunRow,
  IcuAlertRow,
  IcuAlertStatus,
  InterventionRecord,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { Bell, Search } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usePagination } from '@/composables/usePagination'
import { ICU_ALERT_STATUS_LABELS } from '@/features/hospital-warning/department-monitor/constants/department-monitor-theme'
import { mockDepartmentDetail } from '@/mocks/department-monitor-detail-mock'
import {
  mockArchiveIntervention,
  mockDepartmentBeds,
  mockDepartmentMonitor,
  mockDepartmentRuns,
  mockIcuAlerts,
  mockInterventions,
  mockReviewIntervention,
} from '@/mocks/department-monitor-mock'
import DepartmentAlertCategories from './components/DepartmentAlertCategories.vue'
import DepartmentBedCards from './components/DepartmentBedCards.vue'
import DepartmentDetailDrawer from './components/DepartmentDetailDrawer.vue'
import DepartmentInterventionList from './components/DepartmentInterventionList.vue'
import DepartmentKpiCards from './components/DepartmentKpiCards.vue'
import DepartmentMonitorAside from './components/DepartmentMonitorAside.vue'
import DepartmentRunTable from './components/DepartmentRunTable.vue'
import DepartmentWarningRanking from './components/DepartmentWarningRanking.vue'

const TABS: Array<{ key: DepartmentMonitorTab; label: string }> = [
  { key: 'linkage', label: '重症联动' },
  { key: 'icu', label: 'ICU 重症监护' },
  { key: 'beds', label: '床位全景' },
  { key: 'icu-alerts', label: 'ICU 预警筛查' },
]

const ICU_STATUS_OPTIONS: Array<{ value: IcuAlertStatus | ''; label: string }> = [
  { value: '', label: '全部状态' },
  { value: 'pending', label: ICU_ALERT_STATUS_LABELS.pending },
  { value: 'processing', label: ICU_ALERT_STATUS_LABELS.processing },
  { value: 'handled', label: ICU_ALERT_STATUS_LABELS.handled },
]

const router = useRouter()
const route = useRoute()
const data = ref<DepartmentMonitorData | null>(null)
const activeTab = ref<DepartmentMonitorTab>('linkage')
const loading = ref(false)
const drawerOpen = ref(false)
const detail = ref<DepartmentDetail | null>(null)
const detailLoading = ref(false)

/** 科室运行概况 / 床位 / ICU 筛查：服务端分页与筛选 */
const runRows = ref<DepartmentRunRow[]>([])
const bedRows = ref<BedOccupancyRow[]>([])
const icuAlerts = ref<IcuAlertRow[]>([])
const tableLoading = ref(false)
const keyword = ref('')
const icuStatus = ref<IcuAlertStatus | ''>('')
const tablePager = usePagination({ pageSize: 5 })
const { pageNum: tablePage, pageSize: tableSize, total: tableTotal } = tablePager

/** 待测评与干预记录：服务端分页 */
const records = ref<InterventionRecord[]>([])
const recordLoading = ref(false)
const recordPager = usePagination({ pageSize: 5 })
const { pageNum: recordPage, pageSize: recordSize, total: recordTotal } = recordPager

const runTitle = computed(() => {
  if (activeTab.value === 'beds') {
    return '科室床位'
  }
  if (activeTab.value === 'icu-alerts') {
    return 'ICU 预警筛查'
  }
  return '科室运行概况'
})

const showBedCards = computed(() => activeTab.value !== 'icu-alerts')

/** 九宫格当前高亮机位，点击“打开监控”时进入该机位 */
const activeCameraId = computed(
  () => data.value?.monitor.tiles.find((tile) => tile.active)?.id ?? 1,
)

const runHint = computed(() => {
  if (activeTab.value === 'beds') {
    return '按科室床位 · 占用 / 预留 / 空床对照'
  }
  if (activeTab.value === 'icu-alerts') {
    return '按评分排序 · 点击患者查看档案'
  }
  return '左侧床号点进床旁 · 待测评行末标注重症 / 床旁'
})

const visibleBedCards = computed(() => {
  if (!data.value) {
    return []
  }
  return activeTab.value === 'icu'
    ? data.value.bedCards.filter((card) => card.key === 'icu')
    : data.value.bedCards
})

function goNotices() {
  void router.push({ path: '/warning/messages', query: { category: 'warning' } })
}

function goPatientDetail(patientId: number) {
  void router.push(`/patients/${patientId}`)
}

async function openDepartment(key: string) {
  drawerOpen.value = true
  detail.value = null
  detailLoading.value = true
  try {
    const result = await mockDepartmentDetail(key)
    if (!result) {
      ElMessage.warning('未找到该科室的详情数据')
      drawerOpen.value = false
      return
    }
    detail.value = result
  } finally {
    detailLoading.value = false
  }
}

/** 抽屉关闭后清掉 hash，避免刷新时再次自动打开 */
function clearDeptHash() {
  if (route.hash) {
    void router.replace({ hash: '' })
  }
}

function openCamera(cameraId: number) {
  void router.push({
    name: 'warning-camera-monitor',
    params: { cameraId: String(cameraId) },
  })
}

function goDevices() {
  void router.push({ path: '/devices' })
}

function goQualityBoard() {
  void router.push({ path: '/medical-quality' })
}

function goBeds() {
  void router.push({ path: '/beds' })
}

watch(drawerOpen, (open) => {
  if (!open) {
    clearDeptHash()
  }
})

/** 运行概况 / 床位 / ICU 筛查各自走后端查询 */
async function loadTable() {
  tableLoading.value = true
  try {
    const query = {
      pageNum: tablePager.pageNum.value,
      pageSize: tablePager.pageSize.value,
      keyword: keyword.value.trim(),
    }
    if (activeTab.value === 'beds') {
      const result = await mockDepartmentBeds(query)
      bedRows.value = result.list
      tablePager.setTotal(result.total)
      return
    }
    if (activeTab.value === 'icu-alerts') {
      const result = await mockIcuAlerts({ ...query, status: icuStatus.value })
      icuAlerts.value = result.list
      tablePager.setTotal(result.total)
      return
    }
    const result = await mockDepartmentRuns(query)
    runRows.value = result.list
    tablePager.setTotal(result.total)
  } finally {
    tableLoading.value = false
  }
}

async function loadInterventions() {
  recordLoading.value = true
  try {
    const result = await mockInterventions({
      pageNum: recordPager.pageNum.value,
      pageSize: recordPager.pageSize.value,
    })
    records.value = result.list
    recordPager.setTotal(result.total)
  } finally {
    recordLoading.value = false
  }
}

function searchTable() {
  tablePager.resetPage()
  void loadTable()
}

function changeTab(tab: DepartmentMonitorTab) {
  activeTab.value = tab
  keyword.value = ''
  icuStatus.value = ''
  tablePager.resetPage()
  void loadTable()
}

function changeTablePage(page: number) {
  tablePager.onPageChange(page)
  void loadTable()
}

function changeRecordPage(page: number) {
  recordPager.onPageChange(page)
  void loadInterventions()
}

async function archive(id: number, version: number) {
  try {
    await mockArchiveIntervention(id, version)
    ElMessage.success('已归档')
    void loadInterventions()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '归档失败')
    void loadInterventions()
  }
}

async function review(id: number, version: number) {
  try {
    await mockReviewIntervention(id, version)
    ElMessage.success('已标记复评')
    void loadInterventions()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '复评失败')
    void loadInterventions()
  }
}

async function load() {
  loading.value = true
  try {
    const result = await mockDepartmentMonitor()
    data.value = result
    const hashKey = route.hash.startsWith('#dept-') ? route.hash.slice(6) : ''
    if (hashKey) {
      void openDepartment(hashKey)
    }
  } finally {
    loading.value = false
  }
}

watch(icuStatus, searchTable)

onMounted(() => {
  void load()
  void loadTable()
  void loadInterventions()
})
</script>

<template>
  <section v-loading="loading" class="feature-page dept-page">
    <header class="page-head">
      <div class="page-head__intro">
        <h1 class="page-head__title">科室监控</h1>
        <p class="page-head__desc">
          院区、科室床位与待测评分区展示 · 数据更新 {{ data?.updatedAt ?? '—' }}
        </p>
      </div>
      <el-button @click="goNotices">
        <el-icon><Bell /></el-icon>
        预警消息
      </el-button>
    </header>

    <template v-if="data">
      <DepartmentKpiCards :summary="data.summary" @notices-click="goNotices" />

      <div class="dept-layout">
        <div class="dept-main">
          <DepartmentAlertCategories
            :categories="data.alertCategories"
            @patient-click="goPatientDetail"
          />

          <section class="section">
            <div class="section__head">
              <h2 class="section__title">{{ runTitle }}</h2>
              <span class="section__hint">更新 {{ data.updatedAt }}</span>
            </div>

            <div class="tabs" role="tablist" aria-label="科室监控视图">
              <button
                v-for="item in TABS"
                :key="item.key"
                type="button"
                role="tab"
                class="tab"
                :class="{ 'tab--active': activeTab === item.key }"
                :aria-selected="activeTab === item.key"
                @click="changeTab(item.key)"
              >
                {{ item.label }}
              </button>
            </div>

            <p class="tab-hint">{{ runHint }}</p>

            <div class="table-filter">
              <el-select
                v-if="activeTab === 'icu-alerts'"
                v-model="icuStatus"
                class="filter-select"
                size="small"
              >
                <el-option
                  v-for="option in ICU_STATUS_OPTIONS"
                  :key="option.label"
                  :label="option.label"
                  :value="option.value"
                />
              </el-select>
              <el-input
                v-else
                v-model="keyword"
                class="filter-input"
                size="small"
                placeholder="按科室 / 院区筛选"
                clearable
                @keyup.enter="searchTable"
                @clear="searchTable"
              >
                <template #prefix>
                  <el-icon><Search /></el-icon>
                </template>
                <template #append>
                  <el-button size="small" @click="searchTable">查询</el-button>
                </template>
              </el-input>
            </div>

            <DepartmentBedCards
              v-if="showBedCards"
              :cards="visibleBedCards"
              @alert-click="goNotices"
              @department-click="openDepartment"
            />

            <div v-loading="tableLoading">
              <DepartmentRunTable
                :active-tab="activeTab"
                :run-rows="runRows"
                :bed-rows="bedRows"
                :icu-alerts="icuAlerts"
                @alerts-click="goNotices"
                @patient-click="goPatientDetail"
                @department-click="openDepartment"
              />

              <el-pagination
                class="table-pager"
                layout="total, prev, pager, next"
                :total="tableTotal"
                :current-page="tablePage"
                :page-size="tableSize"
                @current-change="changeTablePage"
              />
            </div>
          </section>

          <div v-loading="recordLoading">
            <DepartmentInterventionList
              :records="records"
              :total="recordTotal"
              @patient-click="goPatientDetail"
              @archive-record="archive"
              @review-record="review"
            />

            <el-pagination
              class="table-pager"
              layout="total, prev, pager, next"
              :total="recordTotal"
              :current-page="recordPage"
              :page-size="recordSize"
              @current-change="changeRecordPage"
            />
          </div>
        </div>

        <aside class="dept-aside">
          <DepartmentWarningRanking
            :rows="data.runRows"
            @department-click="openDepartment"
            @alerts-click="goNotices"
          />
          <DepartmentMonitorAside
            :monitor="data.monitor"
            @tile-click="openCamera"
            @open-monitor="openCamera(activeCameraId)"
          />
        </aside>
      </div>
    </template>

    <DepartmentDetailDrawer
      v-model="drawerOpen"
      :detail="detail"
      :loading="detailLoading"
      @patient-click="goPatientDetail"
      @alert-click="goNotices"
      @messages-click="goNotices"
      @devices-click="goDevices"
      @tasks-click="goQualityBoard"
      @beds-click="goBeds"
    />
  </section>
</template>

<style scoped lang="scss">
.dept-page {
  min-height: 100%;
  color: var(--color-text);
}

.page-head {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-md);
  align-items: flex-start;
  justify-content: space-between;
}

.page-head__title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.3;
}

.page-head__desc {
  margin: 8px 0 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-sm);
}

.dept-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 320px;
  gap: var(--spacing-lg);
  align-items: start;
  margin-top: var(--spacing-lg);
}

.dept-main {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xl);
  min-width: 0;
}

.dept-aside {
  position: sticky;
  top: var(--spacing-lg);
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.section__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: baseline;
  justify-content: space-between;
  margin: 0 0 12px;
}

.section__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0;
  font-size: var(--font-size-base);
  font-weight: 600;
}

.section__title::before {
  width: 3px;
  height: 14px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.section__hint {
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.tabs {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.tab {
  height: 30px;
  padding: 0 16px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border-strong);
  border-radius: var(--border-radius-sm);
  cursor: pointer;
  transition:
    color 0.18s ease,
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.tab:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.tab--active {
  color: var(--color-text-inverse);
  background: var(--color-primary);
  border-color: var(--color-primary);
}

.tab-hint {
  margin: 8px 0 10px;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.table-filter {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 10px;
}

.filter-input {
  width: 280px;
}

.filter-select {
  width: 150px;
}

.table-pager {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}

@media (width <= 1180px) {
  .dept-layout {
    grid-template-columns: 1fr;
  }

  .dept-aside {
    position: static;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: start;
  }
}

@media (width <= 720px) {
  .dept-aside {
    grid-template-columns: 1fr;
  }
}
</style>

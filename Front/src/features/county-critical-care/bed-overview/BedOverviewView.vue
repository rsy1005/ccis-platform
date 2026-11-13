<script setup lang="ts">
import type {
  BedDeptRow as BedDeptRowData,
  BedListItem,
  BedOverview,
  BedStatus,
  BedTile,
  BedType,
} from '@/shared/api/bed-overview-api'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDict } from '@/composables/useDict'
import { usePagination } from '@/composables/usePagination'
import { useRequest } from '@/composables/useRequest'
import AddBedDialog from '@/features/county-critical-care/bed-overview/components/AddBedDialog.vue'
import BedDeptRow from '@/features/county-critical-care/bed-overview/components/BedDeptRow.vue'
import BedManageDrawer from '@/features/county-critical-care/bed-overview/components/BedManageDrawer.vue'
import BedOverviewSidePanel from '@/features/county-critical-care/bed-overview/components/BedOverviewSidePanel.vue'
import BedReservedPanel from '@/features/county-critical-care/bed-overview/components/BedReservedPanel.vue'
import { fetchBedList, fetchBedOverview } from '@/shared/api/bed-overview-api'
import { showActionError } from '@/utils/request'

type OverviewTab = 'overview' | 'reserved'

const {
  data: overview,
  loading: overviewLoading,
  execute,
} = useRequest<BedOverview, []>(fetchBedOverview)
const { options: bedTypeOptions } = useDict('bed_type')
const { options: bedStatusOptions } = useDict('bed_status')

const activeTab = ref<OverviewTab>('overview')
const beds = ref<BedListItem[]>([])
const listLoading = ref(false)
/** 本院视角：床位全景仅展示本院数据，医院筛选固定不可修改 */
const hospital = ref('威远县人民医院')
const deptType = ref<BedType | ''>('')
const router = useRouter()
const status = ref<BedStatus | ''>('')
const keyword = ref('')
/** 增加床位弹窗显隐 */
const addBedVisible = ref(false)
/** 床位管理抽屉：人工执行状态变化（绑定/换人/转床/解绑/报修） */
const manageVisible = ref(false)
const managedBedId = ref('')

/** 管理抽屉中的床位行：操作后随列表刷新自动更新 */
const managedRow = computed(() => beds.value.find((bed) => bed.id === managedBedId.value) ?? null)

const pagination = usePagination({ pageSize: 20 })
const { pageNum, pageSize, total } = pagination

const stats = computed(() => overview.value?.stats)

/** 当前页床位按医院 / 科室分组渲染，分页与筛选均由服务端完成。 */
const bedGroups = computed(() => {
  const groups: Array<{ hospital: string; depts: BedDeptRowData[] }> = []
  for (const bed of beds.value) {
    let group = groups.find((item) => item.hospital === bed.hospital)
    if (!group) {
      group = { hospital: bed.hospital, depts: [] }
      groups.push(group)
    }
    let dept = group.depts.find((item) => item.deptName === bed.deptName)
    if (!dept) {
      dept = { deptName: bed.deptName, deptType: bed.deptType, beds: [] }
      group.depts.push(dept)
    }
    dept.beds.push(bed)
  }
  return groups
})

/** GET /beds —— 服务端分页与筛选。 */
async function loadBeds() {
  listLoading.value = true
  try {
    const result = await fetchBedList({
      ...pagination.params.value,
      hospital: hospital.value,
      deptType: deptType.value,
      status: status.value,
      keyword: keyword.value,
    })
    beds.value = result.list
    pagination.setTotal(result.total)
  } catch (error) {
    beds.value = []
    showActionError(error)
  } finally {
    listLoading.value = false
  }
}

function handleSearch() {
  pagination.resetPage()
  void loadBeds()
}

function handleReset() {
  deptType.value = ''
  status.value = ''
  keyword.value = ''
  pagination.resetPage()
  void loadBeds()
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void loadBeds()
}

/** 增加床位确认后刷新列表（正式接口就绪后由 confirm 载荷驱动创建） */
function handleBedAdded() {
  void loadBeds()
}

/** 打开床位管理抽屉 */
function handleManage(bed: BedTile) {
  managedBedId.value = bed.id
  manageVisible.value = true
}

/** 床位管理操作完成：刷新列表与全局统计 */
function handleManageChanged() {
  void loadBeds()
  void execute()
}

/** 点击床位直接跳转到床位监护详情页 */
function handleBedClick(bed: BedTile) {
  void router.push({
    name: 'critical-grassroots-bed-monitor',
    params: { feedId: bed.id },
  })
}

onMounted(() => {
  void execute()
  void loadBeds()
})
</script>

<template>
  <div class="feature-page bed-overview">
    <!-- 顶部全局统计 -->
    <section v-loading="overviewLoading" class="bo-header">
      <div class="bo-header__left">
        <h1 class="page-title">床位全景</h1>
        <div class="bo-tabs">
          <button
            type="button"
            class="bo-tab"
            :class="{ 'is-active': activeTab === 'overview' }"
            @click="activeTab = 'overview'"
          >
            床位总览
          </button>
          <button
            type="button"
            class="bo-tab"
            :class="{ 'is-active': activeTab === 'reserved' }"
            @click="activeTab = 'reserved'"
          >
            预留床位
          </button>
        </div>
      </div>
      <div v-if="stats" class="bo-header__stats">
        <div class="bo-stat">
          <div class="bo-stat__num">{{ stats.total }}</div>
          <div class="bo-stat__label">总床位</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--danger">{{ stats.occupied }}</div>
          <div class="bo-stat__label">已占用</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--success">{{ stats.available }}</div>
          <div class="bo-stat__label">空床</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--gray">{{ stats.maintenance }}</div>
          <div class="bo-stat__label">维护中</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num">{{ (stats.utilizationRate * 100).toFixed(1) }}%</div>
          <div class="bo-stat__label">入住率</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--warning">
            {{ (stats.occupancyRate * 100).toFixed(1) }}%
          </div>
          <div class="bo-stat__label">床位占用率</div>
        </div>
      </div>
    </section>

    <!-- 床位总览 -->
    <div v-if="activeTab === 'overview'" v-loading="listLoading" class="bo-body">
      <section class="bo-main">
        <div class="bo-filter">
          <el-form :inline="true" size="default" @submit.prevent>
            <el-form-item label="所属医院">
              <!-- 本院视角：固定展示本院，不可切换 -->
              <el-select v-model="hospital" disabled style="width: 190px">
                <el-option :label="hospital" :value="hospital" />
              </el-select>
            </el-form-item>
            <el-form-item label="科室类型">
              <el-select v-model="deptType" style="width: 130px">
                <el-option label="全部类型" value="" />
                <el-option
                  v-for="opt in bedTypeOptions"
                  :key="opt.value"
                  :label="opt.label"
                  :value="opt.value"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="床位状态">
              <el-select v-model="status" style="width: 120px">
                <el-option label="全部状态" value="" />
                <el-option
                  v-for="opt in bedStatusOptions"
                  :key="opt.value"
                  :label="opt.label"
                  :value="opt.value"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="床号/患者">
              <el-input
                v-model="keyword"
                placeholder="床号或患者姓名"
                clearable
                style="width: 160px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item>
              <el-button type="primary" @click="handleSearch">查询</el-button>
              <el-button @click="handleReset">重置</el-button>
              <el-button type="primary" plain @click="addBedVisible = true">增加床位</el-button>
            </el-form-item>
          </el-form>
        </div>

        <div v-for="group in bedGroups" :key="group.hospital" class="bo-hospital">
          <h2 class="bo-hospital__title">{{ group.hospital }}</h2>
          <div class="bo-hospital__depts">
            <BedDeptRow
              v-for="dept in group.depts"
              :key="`${group.hospital}-${dept.deptName}`"
              :row="dept"
              class="bo-dept-row"
              @bed-click="handleBedClick"
              @manage="handleManage"
            />
          </div>
        </div>

        <el-empty v-if="!bedGroups.length && !listLoading" description="暂无匹配床位" />

        <div class="bo-footer">
          <span class="bo-footer__total">共 {{ total }} 张床位</span>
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

      <BedOverviewSidePanel
        :alerts="overview?.alerts ?? []"
        :vitals="overview?.vitals"
        :monitor="overview?.monitor"
      />

      <!-- 增加床位弹窗：输入床位编号 + 选择所属科室 -->
      <AddBedDialog v-model="addBedVisible" :hospital="hospital" @confirm="handleBedAdded" />
    </div>

    <!-- 预留床位：同样仅展示本院 -->
    <BedReservedPanel v-else :hospitals="[hospital]" />

    <!-- 床位管理抽屉：人工执行状态变化 -->
    <BedManageDrawer v-model="manageVisible" :bed="managedRow" @changed="handleManageChanged" />
  </div>
</template>

<style scoped lang="scss">
.bed-overview {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  padding-bottom: var(--spacing-xl);
}

.bo-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: var(--spacing-md);

  &__left {
    display: flex;
    align-items: center;
    gap: var(--spacing-lg);
    flex-wrap: wrap;
  }

  &__stats {
    display: flex;
    gap: var(--spacing-md);
    flex-wrap: wrap;
  }
}

.bo-stat {
  min-width: 88px;
  padding: 10px 16px;
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  text-align: center;

  &__num {
    font-size: 22px;
    font-weight: 700;
    color: var(--el-color-primary);
    line-height: 1.1;

    &--danger {
      color: var(--el-color-danger);
    }
    &--success {
      color: var(--el-color-success);
    }
    &--warning {
      color: var(--el-color-warning);
    }
    &--gray {
      color: var(--el-text-color-secondary);
    }
  }

  &__label {
    margin-top: 4px;
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.bo-tabs {
  display: flex;
  gap: var(--spacing-xs);
  padding: var(--spacing-xs);
  border-radius: var(--border-radius-base);
  background: var(--color-bg-container);
}

.bo-tab {
  padding: 6px 16px;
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
  }
}

.bo-body {
  display: flex;
  gap: var(--spacing-lg);
  align-items: flex-start;
}

.bo-main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.bo-filter {
  padding: var(--spacing-md) var(--spacing-md) 0;
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
}

.bo-hospital {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding: var(--spacing-lg);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__title {
    margin: 0;
    font-size: var(--font-size-base);
    font-weight: 700;
    color: var(--el-text-color-primary);
    padding-left: 10px;
    border-left: 3px solid var(--el-color-primary);
  }

  &__depts {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
  }
}

.bo-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: var(--spacing-sm) var(--spacing-md);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__total {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}
</style>

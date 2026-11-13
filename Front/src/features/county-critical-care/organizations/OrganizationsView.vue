<script setup lang="ts">
import type { OrgLevel, OrgRow, OrgVerifyStatus } from '@/shared/api/organizations-api'
import { ArrowDown } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'
import { useDebounceFn } from '@/composables/useDebounce'
import { usePagination } from '@/composables/usePagination'
import OrgCreateDialog from '@/features/county-critical-care/organizations/components/OrgCreateDialog.vue'
import OrgDepartmentPanel from '@/features/county-critical-care/organizations/components/OrgDepartmentPanel.vue'
import OrgDetailDialog from '@/features/county-critical-care/organizations/components/OrgDetailDialog.vue'
import OrgEditDialog from '@/features/county-critical-care/organizations/components/OrgEditDialog.vue'
import OrgMemberPanel from '@/features/county-critical-care/organizations/components/OrgMemberPanel.vue'
import OrgRecordPanel from '@/features/county-critical-care/organizations/components/OrgRecordPanel.vue'
import {
  ORG_LEVEL_META,
  ORG_LEVEL_OPTIONS,
  ORG_VERIFY_META,
  ORG_VERIFY_OPTIONS,
} from '@/features/county-critical-care/organizations/constants/org-options'
import {
  fetchCooperationRecords,
  fetchDepartments,
  fetchOrganizations,
  fetchOrgMembers,
  verifyOrg,
} from '@/shared/api/organizations-api'

type DetailTab = 'departments' | 'members' | 'records'

const orgs = ref<OrgRow[]>([])
const loading = ref(false)
const keyword = ref('')
const level = ref<OrgLevel | ''>('')
const verifyStatus = ref<OrgVerifyStatus | ''>('')
const selectedOrg = ref<OrgRow | null>(null)
const detailTab = ref<DetailTab>('departments')
const detailVisible = ref(false)
const editVisible = ref(false)
const createVisible = ref(false)
const statsLoading = ref(false)
const stats = ref({ departments: 0, staff: 0, records: 0 })

const pagination = usePagination({ pageSize: 8 })
const { pageNum, pageSize, total, params, setTotal, resetPage, onPageChange, onPageSizeChange } =
  pagination

const selectedId = computed(() => selectedOrg.value?.id ?? '')

/** 统计口径：科室总数 / 在编人员 / 协作记录均取对应列表接口的 total */
async function loadStats(orgId: string) {
  statsLoading.value = true
  try {
    const [deptResult, memberResult, recordResult] = await Promise.all([
      fetchDepartments({ orgId, keyword: '', status: '', pageNum: 1, pageSize: 1 }),
      fetchOrgMembers({ orgId, keyword: '', status: 'ACTIVE', expert: '', pageNum: 1, pageSize: 1 }),
      fetchCooperationRecords({ orgId, type: '', pageNum: 1, pageSize: 1 }),
    ])
    if (selectedId.value !== orgId) {
      return
    }
    stats.value = {
      departments: deptResult.total,
      staff: memberResult.total,
      records: recordResult.total,
    }
  } finally {
    if (selectedId.value === orgId) {
      statsLoading.value = false
    }
  }
}

function selectOrg(orgId: string) {
  const org = orgs.value.find((item) => item.id === orgId) ?? null
  selectedOrg.value = org
  detailTab.value = 'departments'
  if (org) {
    void loadStats(org.id)
  }
}

async function loadOrgs() {
  loading.value = true
  try {
    const result = await fetchOrganizations({
      keyword: keyword.value,
      level: level.value,
      verifyStatus: verifyStatus.value,
      ...params.value,
    })
    orgs.value = result.list
    setTotal(result.total)
    const current = orgs.value.find((item) => item.id === selectedOrg.value?.id)
    if (current) {
      selectedOrg.value = current
    } else if (orgs.value.length > 0) {
      const preferred = orgs.value.find((item) => item.id === 'org-wy') ?? orgs.value[0]
      selectOrg(preferred.id)
    } else {
      selectedOrg.value = null
    }
  } finally {
    loading.value = false
  }
}

/** 筛选条件变化回到第一页重新请求 */
function searchNow() {
  resetPage()
  void loadOrgs()
}

const searchDebounced = useDebounceFn(searchNow, 300)

function resetFilters() {
  keyword.value = ''
  level.value = ''
  verifyStatus.value = ''
  searchNow()
}

function handlePageChange(page: number) {
  onPageChange(page)
  void loadOrgs()
}

function handlePageSizeChange(size: number) {
  onPageSizeChange(size)
  void loadOrgs()
}

function openDetail() {
  if (!selectedOrg.value) {
    return
  }
  detailVisible.value = true
}

function openEdit() {
  if (!selectedOrg.value) {
    return
  }
  editVisible.value = true
}

async function handleVerify(command: string) {
  const org = selectedOrg.value
  if (!org) {
    return
  }
  const status = command as OrgVerifyStatus
  await verifyOrg(org.id, status)
  ElMessage.success(`核实状态已更新为「${ORG_VERIFY_META[status].label}」（演示）`)
  await loadOrgs()
}

async function handleOrgSaved() {
  await loadOrgs()
}

/** 新增机构成功后回到第一页加载最新列表 */
function handleOrgCreated() {
  searchNow()
}

function handlePanelChanged() {
  if (selectedOrg.value) {
    void loadStats(selectedOrg.value.id)
  }
}

void loadOrgs()
</script>

<template>
  <section v-loading="loading" class="feature-page org-view">
    <!-- 顶部标题 + 筛选 -->
    <header class="org-header">
      <div class="org-header__title">
        <h1 class="page-title">协作机构</h1>
      </div>
      <div class="org-filters">
        <el-input
          v-model="keyword"
          class="org-filters__search"
          clearable
          placeholder="机构名称 / 简称 / 地区"
          @input="searchDebounced"
          @keyup.enter="searchNow"
        />
        <el-select
          v-model="level"
          class="org-filters__select"
          placeholder="全部级别"
          clearable
          @change="searchNow"
        >
          <el-option
            v-for="item in ORG_LEVEL_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-select
          v-model="verifyStatus"
          class="org-filters__select"
          placeholder="全部核实状态"
          clearable
          @change="searchNow"
        >
          <el-option
            v-for="item in ORG_VERIFY_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-button @click="searchNow">查询</el-button>
        <el-button @click="resetFilters">重置</el-button>
        <el-button type="primary" @click="createVisible = true">新增机构</el-button>
      </div>
    </header>

    <!-- 机构列表（服务端分页） -->
    <div class="org-list">
      <div v-if="orgs.length > 0" class="org-cards">
        <button
          v-for="org in orgs"
          :key="org.id"
          type="button"
          class="org-card"
          :class="{ 'is-active': selectedId === org.id }"
          @click="selectOrg(org.id)"
        >
          <div class="org-card__inner">
            <div class="org-card__icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M3 21h18M5 21V9l7-6 7 6v12M9 21v-6h6v6"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
              </svg>
            </div>
            <div class="org-card__info">
              <strong class="org-card__name">{{ org.shortName }}</strong>
              <span class="org-card__level">{{ ORG_LEVEL_META[org.level].label }}</span>
            </div>
          </div>
          <span v-if="org.online" class="org-card__dot">●</span>
          <span v-else class="org-card__dot org-card__dot--off">○</span>
        </button>
      </div>
      <el-empty
        v-else-if="!loading"
        class="org-list__empty"
        description="暂无匹配机构"
        :image-size="60"
      />

      <div class="org-list__pager">
        <el-pagination
          background
          layout="total, sizes, prev, pager, next"
          :total="total"
          :current-page="pageNum"
          :page-size="pageSize"
          :page-sizes="[8, 16, 24]"
          @current-change="handlePageChange"
          @size-change="handlePageSizeChange"
        />
      </div>
    </div>

    <!-- 详情面板 -->
    <section v-if="selectedOrg" class="org-detail">
      <header class="org-detail__head">
        <div class="org-detail__title">
          <h2>{{ selectedOrg.name }}</h2>
          <el-tag size="small" :type="ORG_LEVEL_META[selectedOrg.level].tag" effect="plain">
            {{ ORG_LEVEL_META[selectedOrg.level].label }}
          </el-tag>
          <el-tag size="small" :type="ORG_VERIFY_META[selectedOrg.verifyStatus].tag" effect="light">
            {{ ORG_VERIFY_META[selectedOrg.verifyStatus].label }}
          </el-tag>
          <span class="org-detail__loc">📍 {{ selectedOrg.location }}</span>
        </div>
        <div class="org-detail__actions">
          <el-button type="primary" @click="openDetail">查看详情</el-button>
          <el-button @click="openEdit">修改机构</el-button>
          <el-dropdown trigger="click" @command="handleVerify">
            <el-button>
              核实状态
              <el-icon class="el-icon--right"><ArrowDown /></el-icon>
            </el-button>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item
                  v-for="item in ORG_VERIFY_OPTIONS"
                  :key="item.value"
                  :command="item.value"
                >
                  {{ item.label }}
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </header>

      <!-- 统计摘要 -->
      <div v-loading="statsLoading" class="org-stats">
        <div class="org-stat">
          <span class="org-stat__num">{{ stats.departments }}</span>
          <span class="org-stat__label">科室总数</span>
        </div>
        <div class="org-stat">
          <span class="org-stat__num">{{ stats.staff }}</span>
          <span class="org-stat__label">在编人员</span>
        </div>
        <div class="org-stat">
          <span class="org-stat__num">{{ stats.records }}</span>
          <span class="org-stat__label">协作记录</span>
        </div>
      </div>

      <!-- Tab 切换 -->
      <div class="org-detail__tabs">
        <button
          type="button"
          class="org-tab"
          :class="{ 'is-active': detailTab === 'departments' }"
          @click="detailTab = 'departments'"
        >
          科室设置
        </button>
        <button
          type="button"
          class="org-tab"
          :class="{ 'is-active': detailTab === 'members' }"
          @click="detailTab = 'members'"
        >
          本科室人员
        </button>
        <button
          type="button"
          class="org-tab"
          :class="{ 'is-active': detailTab === 'records' }"
          @click="detailTab = 'records'"
        >
          协作记录
        </button>
      </div>

      <OrgDepartmentPanel
        v-if="detailTab === 'departments'"
        :org-id="selectedId"
        @changed="handlePanelChanged"
      />
      <OrgMemberPanel
        v-else-if="detailTab === 'members'"
        :org-id="selectedId"
        @changed="handlePanelChanged"
      />
      <OrgRecordPanel v-else :org-id="selectedId" />
    </section>

    <el-empty v-else description="请从上方选择一家机构查看详情" />

    <OrgDetailDialog v-model="detailVisible" :org-id="selectedId" />
    <OrgEditDialog v-model="editVisible" :org-id="selectedId" @saved="handleOrgSaved" />
    <OrgCreateDialog v-model="createVisible" @saved="handleOrgCreated" />
  </section>
</template>

<style scoped lang="scss" src="./organizations-view.scss"></style>

<script setup lang="ts">
import type { Component, ComponentPublicInstance } from 'vue'
import type {
  CenterKey,
  CenterModuleRow,
  CenterPanel,
  CenterPatient,
  CenterPatientFilter,
  OrgMeta,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import {
  AlarmClock,
  Female,
  FirstAidKit,
  OfficeBuilding,
  Stopwatch,
  Sunny,
} from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { useRequest } from '@/composables/useRequest'
import CenterPatientPanel from '@/features/county-critical-care/five-centers/components/CenterPatientPanel.vue'
import ReceiveConsultationPanel from '@/features/county-critical-care/five-centers/components/ReceiveConsultationPanel.vue'
import {
  FIVE_CENTER_LIST,
  ORG_LEVEL_LABELS,
  ORG_LIST,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import { fetchCenterPanel, fetchCenterPatients } from '@/shared/api/five-centers-api'

/** 机构选择条图标（取 Element Plus 中含义相近的图标） */
const ORG_ICONS: Record<string, Component> = {
  dehe: OfficeBuilding,
  qingxi: OfficeBuilding,
  weiyuan: OfficeBuilding,
  neijiang: OfficeBuilding,
  huaxi: OfficeBuilding,
}

/** 五大中心页签图标。取 Element Plus 中含义相近的图标。 */
const CENTER_ICONS: Record<CenterKey, Component> = {
  chestPain: Stopwatch,
  stroke: AlarmClock,
  trauma: FirstAidKit,
  maternal: Female,
  neonatal: Sunny,
}

interface AuxRow {
  id: string
  name: string
  desc: string
}

/** 底部「辅助功能管理」固定行，对应线上的基础功能管理表。 */
const AUX_ROWS: AuxRow[] = [
  { id: 'view', name: '视图显示控制', desc: '患者列表支持卡片、列表两种显示模式。' },
  { id: 'mobile', name: '患者与手机端', desc: '患者数据与手机端小程序实时同步。' },
  { id: 'assist', name: '辅助中心', desc: '按功能模块独立开关辅助能力。' },
]

const activeOrg = ref<OrgMeta>(ORG_LIST[2]) // 默认选中「威远县医院」（县级医院）
const activeCenter = ref<CenterKey>('chestPain')
const displayMode = ref<'card' | 'table'>('table')
const configVisible = ref(false)
const displayDraft = ref<'card' | 'table'>('table')

const patientSectionRef = ref<ComponentPublicInstance | null>(null)
const consultSectionRef = ref<ComponentPublicInstance | null>(null)

const {
  data: panel,
  loading: panelLoading,
  execute: loadPanel,
} = useRequest<CenterPanel, [CenterKey, string?]>(fetchCenterPanel)

const patients = ref<CenterPatient[]>([])
const patientsLoading = ref(false)
const patientFilters = ref<CenterPatientFilter>({ keyword: '', stage: '' })
const {
  pageNum: patientPageNum,
  pageSize: patientPageSize,
  total: patientTotal,
  setTotal: setPatientTotal,
  resetPage: resetPatientPage,
  onPageChange: onPatientPageChange,
} = usePagination({ pageSize: 5 })

let patientSeq = 0

watch([activeCenter, activeOrg], ([center, org]) => {
  void loadPanel(center, org.key)
})

watch(activeCenter, () => {
  patientFilters.value = { keyword: '', stage: '' }
  resetPatientPage()
  void loadPatients()
})

onMounted(() => {
  void loadPanel(activeCenter.value, activeOrg.value.key)
  void loadPatients()
})

async function loadPatients() {
  const current = ++patientSeq
  patientsLoading.value = true
  try {
    const result = await fetchCenterPatients({
      centerCode: activeCenter.value,
      keyword: patientFilters.value.keyword,
      stage: patientFilters.value.stage,
      pageNum: patientPageNum.value,
      pageSize: patientPageSize.value,
    })
    if (current !== patientSeq) {
      return
    }
    patients.value = result.list
    setPatientTotal(result.total)
  } finally {
    if (current === patientSeq) {
      patientsLoading.value = false
    }
  }
}

function handlePatientFilter(filter: CenterPatientFilter) {
  patientFilters.value = filter
  resetPatientPage()
  void loadPatients()
}

function handlePatientPageChange(page: number) {
  onPatientPageChange(page)
  void loadPatients()
}

const activeCenterMeta = computed(
  () => FIVE_CENTER_LIST.find((item) => item.key === activeCenter.value) ?? FIVE_CENTER_LIST[0],
)

const stats = computed(() => panel.value?.stats)

const moduleRows = computed<CenterModuleRow[]>(() => {
  const reportConfigured = stats.value?.reportConfigured ?? false
  return [
    {
      id: 'patients',
      name: '患者列表',
      summary: `在管患者 ${patientTotal.value} 人，含对应值班医生`,
      enabled: true,
      action: 'enter-patients',
      actionLabel: '进入',
    },
    {
      id: 'consultations',
      name: '接收会诊',
      summary: `待处理 ${stats.value?.pendingCount ?? 0} 件（120 车 / 下级机构发起）`,
      enabled: true,
      action: 'enter-consultations',
      actionLabel: '进入',
    },
    {
      id: 'timeline',
      name: '时间轴管理',
      summary: '关键时间节点自动采集',
      enabled: true,
      action: 'demo',
      actionLabel: '记录',
    },
    {
      id: 'report',
      name: '数据上报衔接',
      summary: reportConfigured ? '已对接县级质控平台' : '尚未配置上报通道',
      enabled: reportConfigured,
      action: 'config-report',
      actionLabel: '本地配置',
    },
  ]
})

function switchCenter(key: CenterKey) {
  activeCenter.value = key
}

function refreshPanel() {
  void loadPanel(activeCenter.value, activeOrg.value.key)
}

function scrollToSection(target: ComponentPublicInstance | null) {
  target?.$el.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function handleModuleAction(row: CenterModuleRow) {
  if (row.action === 'enter-patients') {
    scrollToSection(patientSectionRef.value)
    return
  }
  if (row.action === 'enter-consultations') {
    scrollToSection(consultSectionRef.value)
    return
  }
  if (row.action === 'config-report') {
    ElMessage.info('数据上报衔接尚未开放配置。')
    return
  }
  ElMessage.info('时间轴管理为演示功能。')
}

function handleAuxConfig(row: AuxRow) {
  if (row.id !== 'view') {
    ElMessage.info('该配置为演示功能，当前保持默认设置。')
    return
  }
  displayDraft.value = displayMode.value
  configVisible.value = true
}

function saveDisplayConfig() {
  displayMode.value = displayDraft.value
  configVisible.value = false
  ElMessage.success('已保存本地显示配置。')
}
</script>

<template>
  <section class="feature-page five-centers">
    <h1 class="page-title">五大中心</h1>

    <!-- 机构选择条 -->
    <nav class="fc-orgs" aria-label="选择机构">
      <button
        v-for="org in ORG_LIST"
        :key="org.key"
        type="button"
        class="fc-org"
        :class="{ 'is-active': activeOrg.key === org.key }"
        @click="activeOrg = org"
      >
        <el-icon class="fc-org__icon">
          <component :is="ORG_ICONS[org.key]" />
        </el-icon>
        <span class="fc-org__name">{{ org.name }}</span>
        <span class="fc-org__level">{{ ORG_LEVEL_LABELS[org.level] }}</span>
      </button>
    </nav>

    <!-- 中心页签 -->
    <nav class="fc-tabs">
      <button
        v-for="center in FIVE_CENTER_LIST"
        :key="center.key"
        type="button"
        class="fc-tabs__item"
        :class="{ 'is-active': activeCenter === center.key }"
        @click="switchCenter(center.key)"
      >
        <el-icon class="fc-tabs__icon">
          <component :is="CENTER_ICONS[center.key]" />
        </el-icon>
        <span>{{ center.label }}</span>
      </button>
    </nav>

    <!-- 中心统计 -->
    <section v-loading="panelLoading" class="fc-panel-head">
      <header class="fc-panel-head__title">
        <h2>{{ activeCenterMeta.label }}</h2>
        <el-tag size="small" effect="plain">承接科室：{{ activeCenterMeta.departmentName }}</el-tag>
      </header>
      <div class="fc-stats">
        <div class="fc-stat">
          <div class="fc-stat__num">{{ stats?.callCount ?? 0 }}</div>
          <div class="fc-stat__label">120 呼叫数量</div>
        </div>
        <div class="fc-stat">
          <div class="fc-stat__num fc-stat__num--danger">{{ stats?.pendingCount ?? 0 }}</div>
          <div class="fc-stat__label">待处理</div>
        </div>
        <div class="fc-stat">
          <div class="fc-stat__num fc-stat__num--success">{{ stats?.respondedCount ?? 0 }}</div>
          <div class="fc-stat__label">已响应</div>
        </div>
        <div class="fc-stat">
          <div class="fc-stat__num fc-stat__num--muted">
            {{ stats?.reportConfigured ? '已接入' : '待配置' }}
          </div>
          <div class="fc-stat__label">数据上报衔接</div>
        </div>
      </div>
    </section>

    <!-- 患者列表 + 对应值班医生 -->
    <CenterPatientPanel
      ref="patientSectionRef"
      :key="activeCenter"
      :duty="panel?.duty ?? null"
      :list="patients"
      :total="patientTotal"
      :page-num="patientPageNum"
      :page-size="patientPageSize"
      :loading="panelLoading || patientsLoading"
      :display-mode="displayMode"
      @filter-change="handlePatientFilter"
      @page-change="handlePatientPageChange"
    />

    <!-- 接收会诊（120 车 / 下级机构发起） -->
    <ReceiveConsultationPanel
      ref="consultSectionRef"
      :center-key="activeCenter"
      @changed="refreshPanel"
    />

    <!-- 中心功能模块 -->
    <section class="fc-modules">
      <header class="fc-modules__head">
        <h2 class="fc-modules__title">中心功能模块</h2>
        <span class="fc-modules__meta">当前中心未接入的能力会显示为待配置</span>
      </header>
      <el-table :data="moduleRows" row-key="id" border>
        <el-table-column prop="name" label="模块名称" min-width="140" />
        <el-table-column prop="summary" label="待办 / 配置" min-width="240" />
        <el-table-column label="状态" width="110" align="center">
          <template #default="{ row }">
            <el-tag :type="row.enabled ? 'success' : 'info'" size="small">
              {{ row.enabled ? '已启用' : '待配置' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120" align="center">
          <template #default="{ row }">
            <el-button link type="primary" @click="handleModuleAction(row)">
              {{ row.actionLabel }}
            </el-button>
          </template>
        </el-table-column>
      </el-table>
    </section>

    <!-- 辅助功能管理 -->
    <section class="fc-aux">
      <header class="fc-aux__head">
        <h2 class="fc-aux__title">辅助功能管理</h2>
        <span class="fc-aux__meta">基础功能管理 · 辅助接入</span>
      </header>
      <el-table :data="AUX_ROWS" row-key="id" border>
        <el-table-column prop="name" label="功能" min-width="160" />
        <el-table-column prop="desc" label="说明" min-width="300" />
        <el-table-column label="操作" width="120" align="center">
          <template #default="{ row }">
            <el-button link type="primary" @click="handleAuxConfig(row)"> 本地配置 </el-button>
          </template>
        </el-table-column>
      </el-table>
      <p class="fc-aux__note">
        页面统计与模块状态为演示数据；「本地配置」仅调整本机显示偏好，不会同步到其他端。
      </p>
    </section>

    <!-- 本地配置弹窗 -->
    <el-dialog v-model="configVisible" title="本地配置" width="420px">
      <el-form label-width="96px">
        <el-form-item label="患者列表">
          <el-radio-group v-model="displayDraft">
            <el-radio value="table">列表</el-radio>
            <el-radio value="card">卡片</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="configVisible = false">取消</el-button>
        <el-button type="primary" @click="saveDisplayConfig">保存</el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.five-centers {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xl);
}

/* --- 机构选择条 --- */
.fc-orgs {
  display: flex;
  gap: var(--spacing-sm);
  padding: var(--spacing-sm);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  overflow-x: auto;
}

.fc-org {
  flex: 1;
  min-width: 120px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  padding: 12px var(--spacing-sm);
  border: 1px solid var(--el-border-color);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  cursor: pointer;
  transition:
    background 0.18s,
    border-color 0.18s,
    box-shadow 0.18s;

  &:hover {
    border-color: var(--el-color-primary);
  }

  &.is-active {
    background: var(--el-color-primary);
    border-color: var(--el-color-primary);
    box-shadow: 0 4px 12px rgb(13 148 136 / 22%);

    .fc-org__icon,
    .fc-org__name {
      color: #fff;
    }

    .fc-org__level {
      color: rgb(255 255 255 / 78%);
    }
  }

  &__icon {
    font-size: 22px;
    color: var(--el-color-primary);
  }

  &__name {
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--el-text-color-primary);
    white-space: nowrap;
  }

  &__level {
    font-size: 11px;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
  }
}

.fc-tabs {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: var(--spacing-md);

  &__item {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-sm);
    padding: 14px var(--spacing-md);
    font-size: var(--font-size-base);
    color: var(--el-text-color-regular);
    background: var(--color-bg-container);
    border: 1px solid var(--el-border-color);
    border-radius: var(--border-radius-base);
    cursor: pointer;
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

  &__icon {
    font-size: 18px;
  }
}

.fc-panel-head__title {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);

  h2 {
    margin: 0;
    font-size: var(--font-size-lg);
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
}

.fc-stats {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: var(--spacing-md);
}

.fc-stat {
  padding: var(--spacing-lg) var(--spacing-xl);
  background: var(--color-bg-container);
  border-left: 4px solid var(--el-color-primary);
  border-radius: var(--border-radius-base);

  &__num {
    font-size: 24px;
    font-weight: 600;
    line-height: 1.2;
    color: var(--el-color-primary);

    &--danger {
      color: var(--el-color-danger);
    }

    &--success {
      color: var(--el-color-success);
    }

    &--muted {
      font-size: var(--font-size-base);
      font-weight: 500;
      color: var(--el-text-color-secondary);
    }
  }

  &__label {
    margin-top: var(--spacing-xs);
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }
}

.fc-modules__head,
.fc-aux__head {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: var(--spacing-sm) var(--spacing-lg);
  margin-bottom: var(--spacing-md);
}

.fc-modules__title,
.fc-aux__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.fc-modules__meta,
.fc-aux__meta {
  font-size: var(--font-size-sm);
  color: var(--el-text-color-secondary);
}

.fc-aux__note {
  margin: var(--spacing-sm) 0 0;
  font-size: var(--font-size-xs);
  color: var(--el-text-color-placeholder);
}

@media (width <= 1100px) {
  .fc-tabs {
    grid-template-columns: repeat(2, 1fr);
  }

  .fc-stats {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>

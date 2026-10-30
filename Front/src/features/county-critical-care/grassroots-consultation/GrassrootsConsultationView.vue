<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationStatus,
  GrassrootsConsultationForm,
  GrassrootsConsultationRow,
} from '@/shared/api/grassroots-consultation-api'
import { ElMessage } from 'element-plus'
import { onMounted, reactive, ref } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { CONSULTATION_TYPE_LABELS } from '@/features/county-critical-care/grassroots-consultation/constants/grassroots-consultation-theme'
import {
  createGrassrootsConsultation,
  fetchGrassrootsConsultations,
} from '@/shared/api/grassroots-consultation-api'
import { formatGender } from '@/utils/gender'
import { showActionError } from '@/utils/request'

// --- 常量 ---
const ORG_OPTIONS = [
  '德赫村卫生室',
  '清溪镇中心卫生院',
  '威远县新场镇卫生院',
  '威远县连界镇卫生院',
  '威远县界牌镇卫生院',
  '威远县人民医院',
]
const DEPT_OPTIONS = ['观察床', '综合内科', '急诊科', 'ICU', '神经内科', '呼吸科']
const EXPERT_OPTIONS = [
  '唐耘熳（华西）',
  '梁鹏（华西）',
  '康焰（华西）',
  '周杰（华西）',
  '陈茂（华西）',
  '邓勇（华西）',
  '张佳美（威远县医院）',
  '王志强（威远县医院）',
]

const STATUS_TABS: Array<{ key: 'ALL' | ConsultationStatus; label: string }> = [
  { key: 'ALL', label: '全部' },
  { key: 'PENDING', label: '待接收' },
  { key: 'IN_PROGRESS', label: '会诊中' },
  { key: 'ENDED', label: '已结束' },
  { key: 'CANCELLED', label: '已取消' },
]

// --- 状态 ---
const loading = ref(false)
const creating = ref(false)
const rows = ref<GrassrootsConsultationRow[]>([])
const activeTab = ref<'ALL' | ConsultationStatus>('ALL')
const page = ref(1)
const pageSize = 5

// --- 发起表单 ---
interface SubmitForm {
  patientName: string
  gender: Gender
  age: number | null
  chiefComplaint: string
  sourceOrg: string
  sourceDept: string
  targetExpert: string
  notes: string
}

const EMPTY_FORM: SubmitForm = {
  patientName: '',
  gender: 'male',
  age: null,
  chiefComplaint: '',
  sourceOrg: '',
  sourceDept: '',
  targetExpert: '',
  notes: '',
}

const formRef = ref<FormInstance>()
const form = reactive<SubmitForm>({ ...EMPTY_FORM })

const rules: FormRules<SubmitForm> = {
  patientName: [requiredText('请输入患者姓名')],
  age: [requiredSelect('请输入年龄')],
  chiefComplaint: [requiredText('请输入主诉')],
  sourceOrg: [requiredSelect('请选择就诊医院')],
  sourceDept: [requiredSelect('请选择申请科室')],
  targetExpert: [requiredSelect('请选择会诊医生')],
}

function resetForm() {
  Object.assign(form, { ...EMPTY_FORM })
  void formRef.value?.resetFields()
}

// --- 加载 ---
async function load() {
  loading.value = true
  try {
    rows.value = await fetchGrassrootsConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void load()
})

// --- 筛选 + 分页 ---
const filteredRows = () => {
  const all = rows.value
  const filtered = activeTab.value === 'ALL' ? all : all.filter((r) => r.status === activeTab.value)
  return filtered
}

const pagedRows = () => {
  const start = (page.value - 1) * pageSize
  return filteredRows().slice(start, start + pageSize)
}

function countByStatus(s: ConsultationStatus) {
  return rows.value.filter((r) => r.status === s).length
}

// --- 提交 ---
async function handleSubmit() {
  if (!formRef.value || creating.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  creating.value = true
  try {
    const created = await createGrassrootsConsultation({
      patientName: form.patientName,
      gender: form.gender,
      age: form.age,
      chiefComplaint: form.chiefComplaint,
      sourceOrg: form.sourceOrg,
      sourceDept: form.sourceDept,
      targetExpert: form.targetExpert,
      notes: form.notes,
    } as GrassrootsConsultationForm)
    rows.value = [created, ...rows.value]
    resetForm()
    ElMessage.success(`已为 ${created.patientName} 发起会诊，编号 ${created.code}`)
  } catch (error) {
    showActionError(error)
  } finally {
    creating.value = false
  }
}

// --- 工具 ---
function statusTagType(
  s: ConsultationStatus,
): 'info' | 'warning' | 'success' | 'danger' | undefined {
  if (s === 'PENDING') {
    return 'warning'
  }
  if (s === 'IN_PROGRESS') {
    return undefined
  }
  if (s === 'ENDED') {
    return 'success'
  }
  return 'info'
}

function statusTagColor(s: ConsultationStatus) {
  if (s === 'IN_PROGRESS') {
    return '#0d9488'
  }
  return undefined
}

function statusText(s: ConsultationStatus) {
  if (s === 'PENDING') {
    return '待接收'
  }
  if (s === 'IN_PROGRESS') {
    return '会诊中'
  }
  if (s === 'ENDED') {
    return '已结束'
  }
  return '已取消'
}

function handleTabSwitch(key: 'ALL' | ConsultationStatus) {
  activeTab.value = key
  page.value = 1
}
</script>

<template>
  <section v-loading="loading" class="feature-page gc-view">
    <!-- 顶部标题 -->
    <header class="gc-header">
      <div class="gc-header__title">
        <h1 class="page-title">基层会诊</h1>
        <p class="gc-header__subtitle">
          县域上下级双向会诊通道，支持基层卫生院向县医院、华西医院发起远程会诊、双向转诊会诊。
          <br />
          会诊申请实时接收、统一排队、分级响应。
        </p>
      </div>
    </header>

    <!-- 发起会诊表单 -->
    <section class="gc-form-card">
      <header class="gc-form-card__head">
        <h2 class="gc-form-card__title">发起会诊</h2>
        <span class="gc-form-card__hint">填写会诊申请，确认后自动进入会诊队列</span>
      </header>
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" class="gc-form">
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="患者" prop="patientName">
              <el-input v-model="form.patientName" placeholder="请输入患者姓名" clearable />
            </el-form-item>
          </el-col>
          <el-col :span="4">
            <el-form-item label="性别" prop="gender">
              <el-select v-model="form.gender" class="gc-form__full">
                <el-option label="男" value="male" />
                <el-option label="女" value="female" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="4">
            <el-form-item label="年龄" prop="age">
              <el-input-number
                v-model="form.age"
                :min="0"
                :max="120"
                class="gc-form__full"
                controls-position="right"
              />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="主诉">
              <el-input
                v-model="form.chiefComplaint"
                placeholder="请输入主要症状描述（如 突发胸痛2小时）"
                clearable
              />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="就诊医院" prop="sourceOrg">
              <el-select
                v-model="form.sourceOrg"
                placeholder="请选择就诊医院"
                filterable
                clearable
                class="gc-form__full"
              >
                <el-option v-for="o in ORG_OPTIONS" :key="o" :label="o" :value="o" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="4">
            <el-form-item label="申请科室" prop="sourceDept">
              <el-select
                v-model="form.sourceDept"
                placeholder="科室"
                filterable
                clearable
                class="gc-form__full"
              >
                <el-option v-for="d in DEPT_OPTIONS" :key="d" :label="d" :value="d" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="4">
            <el-form-item label="会诊专家" prop="targetExpert">
              <el-select
                v-model="form.targetExpert"
                placeholder="专家"
                filterable
                clearable
                class="gc-form__full"
              >
                <el-option v-for="e in EXPERT_OPTIONS" :key="e" :label="e" :value="e" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="备注说明">
              <el-input v-model="form.notes" placeholder="选填，可附病情补充" clearable />
            </el-form-item>
          </el-col>
        </el-row>
        <div class="gc-form__actions">
          <el-button type="primary" :loading="creating" @click="handleSubmit">发起会诊</el-button>
          <el-button @click="resetForm">取消</el-button>
        </div>
      </el-form>
    </section>

    <!-- 会诊队列 tab -->
    <section class="gc-tabs-card">
      <header class="gc-tabs-card__head">
        <h2 class="gc-tabs-card__title">会诊队列</h2>
        <span class="gc-tabs-card__count">共 {{ filteredRows().length }} 条</span>
      </header>

      <div class="gc-tabs">
        <button
          v-for="tab in STATUS_TABS"
          :key="tab.key"
          type="button"
          class="gc-tab"
          :class="{ 'is-active': activeTab === tab.key }"
          @click="handleTabSwitch(tab.key)"
        >
          <span class="gc-tab__label">{{ tab.label }}</span>
          <span class="gc-tab__count">
            {{ tab.key === 'ALL' ? rows.length : countByStatus(tab.key) }}
          </span>
        </button>
      </div>

      <el-table :data="pagedRows()" stripe size="default" class="gc-table">
        <el-table-column prop="code" label="会诊编号" width="150">
          <template #default="{ row }">
            <span class="gc-code">{{ row.code }}</span>
          </template>
        </el-table-column>
        <el-table-column label="会诊类型" width="120" align="center">
          <template #default="{ row }: { row: GrassrootsConsultationRow }">
            {{ CONSULTATION_TYPE_LABELS[row.type] }}
          </template>
        </el-table-column>
        <el-table-column label="患者" width="140">
          <template #default="{ row }">
            <strong>{{ row.patientName }}</strong>
            <span class="gc-patient-meta">{{ formatGender(row.gender) }} · {{ row.age }}岁</span>
          </template>
        </el-table-column>
        <el-table-column label="来源" min-width="180" show-overflow-tooltip>
          <template #default="{ row }">
            {{ row.sourceOrg }}
            <template v-if="row.sourceDept"> · {{ row.sourceDept }}</template>
          </template>
        </el-table-column>
        <el-table-column label="目标专家" width="150" show-overflow-tooltip>
          <template #default="{ row }">
            {{ row.targetExpert }}
          </template>
        </el-table-column>
        <el-table-column prop="chiefComplaint" label="主诉" min-width="200" show-overflow-tooltip />
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag
              v-if="row.status !== 'IN_PROGRESS'"
              :type="statusTagType(row.status)"
              size="small"
              effect="light"
            >
              {{ statusText(row.status) }}
            </el-tag>
            <el-tag v-else size="small" effect="dark" :color="statusTagColor(row.status)">
              {{ statusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="申请时间" width="160" align="center">
          <template #default="{ row }">
            {{ row.applyTime }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link size="small">查看详情</el-button>
            <el-button v-if="row.status === 'IN_PROGRESS'" type="success" link size="small">
              进入会诊
            </el-button>
            <el-button v-if="row.status === 'PENDING'" type="warning" link size="small">
              患者转诊
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="gc-pagination">
        <el-pagination
          v-model:current-page="page"
          :page-size="pageSize"
          :total="filteredRows().length"
          layout="prev, pager, next, jumper"
          background
        />
      </div>
    </section>
  </section>
</template>

<style scoped lang="scss">
/* —— 全部 scoped，不影响其他页面 —— */
.gc-view {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-xl);
}

/* --- 顶部 --- */
.gc-header {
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
  }
}

/* --- 表单卡片 --- */
.gc-form-card {
  padding: var(--spacing-md) var(--spacing-lg);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: var(--spacing-md);
  }

  &__title {
    margin: 0;
    font-size: var(--font-size-base);
    font-weight: 600;
  }

  &__hint {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.gc-form__full {
  width: 100%;
}

.gc-form__actions {
  display: flex;
  gap: var(--spacing-xs);
  justify-content: flex-start;
  padding-left: 100px;
  margin-top: var(--spacing-sm);
}

/* --- 队列卡片 --- */
.gc-tabs-card {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  padding: var(--spacing-md) var(--spacing-lg);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__head {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  &__title {
    margin: 0;
    font-size: var(--font-size-base);
    font-weight: 600;
  }

  &__count {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

/* --- tab --- */
.gc-tabs {
  display: flex;
  gap: var(--spacing-xs);
  padding: var(--spacing-xs);
  border-radius: var(--border-radius-sm);
  background: var(--color-bg-container);
  align-self: flex-start;
}

.gc-tab {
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

    .gc-tab__count {
      background: rgb(255 255 255 / 28%);
      color: #fff;
    }
  }

  &__label {
    font-weight: 500;
  }

  &__count {
    min-width: 20px;
    padding: 0 6px;
    border-radius: 10px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-secondary);
    font-size: 11px;
    line-height: 18px;
    text-align: center;
  }
}

/* --- 表格 --- */
.gc-table {
  :deep(.el-table__fixed-right-patch) {
    background: var(--el-bg-color);
  }
}

.gc-code {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: var(--font-size-sm);
  color: var(--el-color-primary);
}

.gc-patient-meta {
  display: block;
  font-size: 11px;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
}

/* --- 分页 --- */
.gc-pagination {
  display: flex;
  justify-content: flex-end;
  padding-top: var(--spacing-sm);
}
</style>

<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationMode,
  ConsultationStatus,
  GrassrootsConsultationForm,
  GrassrootsConsultationRow,
} from '@/shared/api/grassroots-consultation-api'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { useConsultationQueueActions } from '@/features/county-critical-care/grassroots-consultation/composables/use-consultation-queue-actions'
import {
  CONSULTATION_TYPE_LABELS,
  consultationStatusTagColor as statusTagColor,
  consultationStatusTagType as statusTagType,
  consultationStatusText as statusText,
} from '@/features/county-critical-care/grassroots-consultation/constants/grassroots-consultation-theme'
import TransferCreateDialog from '@/features/county-critical-care/hospital-transfer/components/TransferCreateDialog.vue'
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

/** 专家台账：专家会诊模式按「会诊科室」过滤可选专家 */
const EXPERTS: Array<{ name: string; dept: string }> = [
  { name: '唐耘熳（华西）', dept: '综合内科' },
  { name: '梁鹏（华西）', dept: '急诊科' },
  { name: '康焰（华西）', dept: 'ICU' },
  { name: '周杰（华西）', dept: '神经内科' },
  { name: '陈茂（华西）', dept: '观察床' },
  { name: '邓勇（华西）', dept: '呼吸科' },
  { name: '张佳美（威远县医院）', dept: '综合内科' },
  { name: '王志强（威远县医院）', dept: '急诊科' },
]
const EXPERT_OPTIONS = EXPERTS.map((item) => item.name)

/** 当前登录机构（模拟从用户上下文自动带入） */
const CURRENT_ORG = '威远县新场镇卫生院'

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
const { transferDialogVisible, transferRow, transferringId, enterConsultation, handleTransfer } =
  useConsultationQueueActions()

// --- 发起模式：普通会诊 / 紧急求助 ---
const mode = ref<ConsultationMode>('normal')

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
  sourceOrg: CURRENT_ORG,
  sourceDept: '',
  targetExpert: '',
  notes: '',
}

const formRef = ref<FormInstance>()
const form = reactive<SubmitForm>({ ...EMPTY_FORM })

/** 根据模式动态生成校验规则 */
const rules = computed<FormRules<SubmitForm>>(() => {
  if (mode.value === 'expert') {
    // 专家会诊：病情描述 + 会诊科室 + 按科室指定专家
    return {
      chiefComplaint: [requiredText('请描述病情')],
      sourceDept: [requiredSelect('请选择会诊科室')],
      targetExpert: [requiredSelect('请选择会诊专家')],
    }
  }
  if (mode.value === 'emergency') {
    // 紧急：只要求现场情况
    return {
      chiefComplaint: [requiredText('请简要描述现场情况')],
    }
  }
  // 普通会诊：保持原有必填项
  return {
    patientName: [requiredText('请输入患者姓名')],
    age: [requiredSelect('请输入年龄')],
    chiefComplaint: [requiredText('请输入主诉')],
    sourceOrg: [requiredSelect('请选择就诊医院')],
    sourceDept: [requiredSelect('请选择申请科室')],
    targetExpert: [requiredSelect('请选择会诊医生')],
  }
})

/** 专家会诊：会诊科室决定可选专家范围 */
const expertOptionsByDept = computed(() =>
  form.sourceDept
    ? EXPERTS.filter((item) => item.dept === form.sourceDept).map((item) => item.name)
    : [],
)

function resetForm() {
  Object.assign(form, { ...EMPTY_FORM })
  void formRef.value?.resetFields()
}

/** 切换模式时重置表单，同时 sourceOrg 保持自动带入 */
watch(mode, () => {
  Object.assign(form, { ...EMPTY_FORM })
  void formRef.value?.clearValidate()
})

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
      mode: mode.value,
    } as GrassrootsConsultationForm)
    rows.value = [created, ...rows.value]
    resetForm()
    if (mode.value === 'emergency') {
      ElMessage.success(`紧急求助已提交，编号 ${created.code}，华西值班专家将尽快响应`)
    } else if (mode.value === 'expert') {
      ElMessage.success(`专家会诊已提交，编号 ${created.code}，${form.targetExpert}将响应`)
    } else {
      ElMessage.success(`已为 ${created.patientName} 发起会诊，编号 ${created.code}`)
    }
  } catch (error) {
    showActionError(error)
  } finally {
    creating.value = false
  }
}

// --- 工具 ---
function handleTabSwitch(key: 'ALL' | ConsultationStatus) {
  activeTab.value = key
  page.value = 1
}

/** 表格里显示患者信息，兼容 age=null 场景 */
function formatPatientAge(age?: number | null) {
  if (age == null) {
    return '年龄未知'
  }
  return `${age}岁`
}

/** 表格里显示来源机构，兼容空值 */
function formatSourceOrg(org?: string) {
  return org || '—'
}

/** 表格/详情里显示患者姓名，空值时使用临时患者占位 */
function formatPatientName(name?: string | null) {
  if (!name || name.trim() === '') {
    return '临时患者'
  }
  return name
}

// --- 详情弹窗 ---
const detailVisible = ref(false)
const currentDetail = ref<GrassrootsConsultationRow | null>(null)

function openDetail(row: GrassrootsConsultationRow) {
  currentDetail.value = row
  detailVisible.value = true
}

/** 详情弹窗内「主诉」区块标题按模式区分 */
const detailChiefTitle = computed(() => {
  if (!currentDetail.value) {
    return '主诉'
  }
  if (currentDetail.value.mode === 'emergency') {
    return '现场情况'
  }
  if (currentDetail.value.mode === 'expert') {
    return '病情描述'
  }
  return '主诉'
})

function closeDetail() {
  detailVisible.value = false
  currentDetail.value = null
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
          <br>
          会诊申请实时接收、统一排队、分级响应。
        </p>
      </div>
    </header>

    <!-- 发起会诊表单 -->
    <section class="gc-form-card" :class="{ 'is-emergency': mode === 'emergency' }">
      <header class="gc-form-card__head">
        <div class="gc-form-card__title-wrap">
          <h2 class="gc-form-card__title">发起会诊</h2>
          <span v-if="mode === 'emergency'" class="gc-form-card__hint">
            紧急求助：填写最少信息即可提交，华西值班专家自动响应
          </span>
          <span v-else-if="mode === 'expert'" class="gc-form-card__hint">
            专家会诊：先选会诊科室，再按科室指定专家发起会诊
          </span>
          <span v-else class="gc-form-card__hint"> 填写会诊申请，确认后自动进入会诊队列 </span>
        </div>
        <!-- 模式切换 -->
        <div class="gc-mode-switch">
          <button
            type="button"
            class="gc-mode-btn"
            :class="{ 'is-active': mode === 'normal' }"
            @click="mode = 'normal'"
          >
            <span class="gc-mode-btn__label">普通会诊</span>
          </button>
          <button
            type="button"
            class="gc-mode-btn"
            :class="{ 'is-active': mode === 'expert' }"
            @click="mode = 'expert'"
          >
            <span class="gc-mode-btn__label">专家会诊</span>
          </button>
          <button
            type="button"
            class="gc-mode-btn gc-mode-btn--emergency"
            :class="{ 'is-active': mode === 'emergency' }"
            @click="mode = 'emergency'"
          >
            <span class="gc-mode-btn__dot" />
            <span class="gc-mode-btn__label">紧急求助</span>
          </button>
        </div>
      </header>

      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" class="gc-form">
        <!-- 紧急模式：只突出「现场情况」，其余字段压缩成一行简介；普通模式保持完整三列布局 -->
        <template v-if="mode === 'emergency'">
          <!-- 紧急模式主行：现场情况大输入框 -->
          <el-row :gutter="16">
            <el-col :span="24">
              <el-form-item label="现场情况" prop="chiefComplaint" label-width="100px">
                <el-input
                  v-model="form.chiefComplaint"
                  type="textarea"
                  :rows="3"
                  placeholder="请简要描述现场情况（如：患者突发意识丧失、心率45、现场已心肺复苏2分钟）"
                />
              </el-form-item>
            </el-col>
          </el-row>
          <!-- 紧急模式辅助行：其余信息（全部选填） -->
          <el-row :gutter="16">
            <el-col :span="6">
              <el-form-item label="患者姓名">
                <el-input v-model="form.patientName" placeholder="选填" clearable />
              </el-form-item>
            </el-col>
            <el-col :span="4">
              <el-form-item label="年龄">
                <el-input-number
                  v-model="form.age"
                  :min="0"
                  :max="120"
                  class="gc-form__full"
                  controls-position="right"
                />
              </el-form-item>
            </el-col>
            <el-col :span="7">
              <el-form-item label="就诊医院">
                <el-select
                  v-model="form.sourceOrg"
                  placeholder="已自动带入，可修改"
                  filterable
                  clearable
                  class="gc-form__full"
                >
                  <el-option v-for="o in ORG_OPTIONS" :key="o" :label="o" :value="o" />
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="7">
              <el-form-item label="会诊专家">
                <el-select
                  v-model="form.targetExpert"
                  placeholder="不选将分配值班专家"
                  filterable
                  clearable
                  class="gc-form__full"
                >
                  <el-option v-for="e in EXPERT_OPTIONS" :key="e" :label="e" :value="e" />
                </el-select>
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="16">
            <el-col :span="24">
              <el-form-item label="备注说明">
                <el-input v-model="form.notes" placeholder="选填，可附补充信息" clearable />
              </el-form-item>
            </el-col>
          </el-row>
        </template>

        <!-- 专家会诊：字段与紧急求助相近，但需先选会诊科室、再按科室过滤专家 -->
        <template v-else-if="mode === 'expert'">
          <el-row :gutter="16">
            <el-col :span="24">
              <el-form-item label="病情描述" prop="chiefComplaint" label-width="100px">
                <el-input
                  v-model="form.chiefComplaint"
                  type="textarea"
                  :rows="3"
                  placeholder="请描述病情（如：反复胸闷1周，加重伴气促1天，基层心电图提示 ST 段改变）"
                />
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="16">
            <el-col :span="6">
              <el-form-item label="患者姓名">
                <el-input v-model="form.patientName" placeholder="选填" clearable />
              </el-form-item>
            </el-col>
            <el-col :span="4">
              <el-form-item label="年龄">
                <el-input-number
                  v-model="form.age"
                  :min="0"
                  :max="120"
                  class="gc-form__full"
                  controls-position="right"
                />
              </el-form-item>
            </el-col>
            <el-col :span="7">
              <el-form-item label="就诊医院">
                <el-select
                  v-model="form.sourceOrg"
                  placeholder="已自动带入，可修改"
                  filterable
                  clearable
                  class="gc-form__full"
                >
                  <el-option v-for="o in ORG_OPTIONS" :key="o" :label="o" :value="o" />
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="7">
              <el-form-item label="会诊科室" prop="sourceDept">
                <el-select
                  v-model="form.sourceDept"
                  placeholder="请选择会诊科室"
                  filterable
                  clearable
                  class="gc-form__full"
                  @change="form.targetExpert = ''"
                >
                  <el-option v-for="d in DEPT_OPTIONS" :key="d" :label="d" :value="d" />
                </el-select>
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="16">
            <el-col :span="12">
              <el-form-item label="会诊专家" prop="targetExpert">
                <el-select
                  v-model="form.targetExpert"
                  :placeholder="form.sourceDept ? '请选择该科室专家' : '请先选择会诊科室'"
                  :disabled="!form.sourceDept"
                  filterable
                  clearable
                  class="gc-form__full"
                >
                  <el-option v-for="e in expertOptionsByDept" :key="e" :label="e" :value="e" />
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="备注说明">
                <el-input v-model="form.notes" placeholder="选填，可附病情资料说明" clearable />
              </el-form-item>
            </el-col>
          </el-row>
        </template>

        <!-- 普通会诊：标准完整布局 -->
        <template v-else>
          <!-- 第一行：患者信息 -->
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
              <el-form-item label="主诉" prop="chiefComplaint">
                <el-input
                  v-model="form.chiefComplaint"
                  placeholder="请输入主要症状描述（如 突发胸痛2小时）"
                  clearable
                />
              </el-form-item>
            </el-col>
          </el-row>
          <!-- 第二行：来源 + 目标专家 -->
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
        </template>

        <div class="gc-form__actions">
          <el-button
            v-if="mode === 'emergency'"
            type="danger"
            :loading="creating"
            @click="handleSubmit"
          >
            🚨 紧急求助
          </el-button>
          <el-button
            v-else-if="mode === 'expert'"
            type="primary"
            :loading="creating"
            @click="handleSubmit"
          >
            发起专家会诊
          </el-button>
          <el-button v-else type="primary" :loading="creating" @click="handleSubmit">
            发起会诊
          </el-button>
          <el-button @click="resetForm">取消</el-button>
          <span v-if="mode === 'emergency'" class="gc-emergency-hint">
            未选专家将自动进入华西值班队列
          </span>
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
        <el-table-column prop="code" label="会诊编号" width="180">
          <template #default="{ row }">
            <span class="gc-code" :class="{ 'gc-code--emergency': row.mode === 'emergency' }">
              {{ row.code }}
            </span>
            <el-tag
              v-if="row.mode === 'emergency'"
              type="danger"
              size="small"
              effect="light"
              class="gc-emergency-tag"
            >
              紧急
            </el-tag>
            <el-tag
              v-else-if="row.mode === 'expert'"
              type="primary"
              size="small"
              effect="light"
              class="gc-emergency-tag"
            >
              专家
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="会诊类型" width="120" align="center">
          <template #default="{ row }: { row: GrassrootsConsultationRow }">
            {{ CONSULTATION_TYPE_LABELS[row.type] }}
          </template>
        </el-table-column>
        <el-table-column label="患者" width="160">
          <template #default="{ row }">
            <strong>{{ formatPatientName(row.patientName) }}</strong>
            <span v-if="!row.patientName" class="gc-patient-temp">紧急求助</span>
            <span class="gc-patient-meta">
              {{ formatGender(row.gender) }} · {{ formatPatientAge(row.age) }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="来源" min-width="180" show-overflow-tooltip>
          <template #default="{ row }">
            {{ formatSourceOrg(row.sourceOrg) }}
            <template v-if="row.sourceDept"> · {{ row.sourceDept }}</template>
          </template>
        </el-table-column>
        <el-table-column label="目标专家" width="150" show-overflow-tooltip>
          <template #default="{ row }">
            <span v-if="row.targetExpert">{{ row.targetExpert }}</span>
            <span v-else class="gc-muted">待分配值班</span>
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
            <el-button type="primary" link size="small" @click="openDetail(row)">
              查看详情
            </el-button>
            <el-button
              v-if="row.status === 'IN_PROGRESS'"
              type="success"
              link
              size="small"
              @click="enterConsultation(row)"
            >
              进入会诊
            </el-button>
            <el-button
              v-if="row.status === 'PENDING'"
              type="warning"
              link
              size="small"
              :loading="transferringId === row.id"
              @click="handleTransfer(row)"
            >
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

    <TransferCreateDialog v-model="transferDialogVisible" :row="transferRow" />

    <!-- 会诊详情弹窗 -->
    <el-dialog
      v-model="detailVisible"
      :title="null"
      width="680px"
      :close-on-click-modal="true"
      class="gc-detail-dialog"
      destroy-on-close
    >
      <template v-if="currentDetail">
        <!-- 弹窗头部：编号 + 状态 + 类型 -->
        <header class="gc-detail__head">
          <div class="gc-detail__head-left">
            <span
              class="gc-code"
              :class="{ 'gc-code--emergency': currentDetail.mode === 'emergency' }"
            >
              {{ currentDetail.code }}
            </span>
            <el-tag
              v-if="currentDetail.mode === 'emergency'"
              type="danger"
              size="small"
              effect="light"
            >
              紧急求助
            </el-tag>
            <el-tag
              v-else-if="currentDetail.mode === 'expert'"
              type="primary"
              size="small"
              effect="light"
            >
              专家会诊
            </el-tag>
            <el-tag size="small" effect="plain">
              {{ CONSULTATION_TYPE_LABELS[currentDetail.type] }}
            </el-tag>
          </div>
          <el-tag
            v-if="currentDetail.status !== 'IN_PROGRESS'"
            :type="statusTagType(currentDetail.status)"
            size="default"
            effect="light"
          >
            {{ statusText(currentDetail.status) }}
          </el-tag>
          <el-tag v-else size="default" effect="dark" :color="statusTagColor(currentDetail.status)">
            {{ statusText(currentDetail.status) }}
          </el-tag>
        </header>

        <!-- 患者信息 -->
        <section class="gc-detail__block">
          <h3 class="gc-detail__block-title">患者信息</h3>
          <div class="gc-detail__grid">
            <div class="gc-detail__item">
              <span class="gc-detail__label">姓名</span>
              <span class="gc-detail__value gc-detail__value--strong">
                {{ formatPatientName(currentDetail.patientName) }}
              </span>
            </div>
            <div class="gc-detail__item">
              <span class="gc-detail__label">性别</span>
              <span class="gc-detail__value">{{ formatGender(currentDetail.gender) }}</span>
            </div>
            <div class="gc-detail__item">
              <span class="gc-detail__label">年龄</span>
              <span class="gc-detail__value">{{ formatPatientAge(currentDetail.age) }}</span>
            </div>
          </div>
        </section>

        <!-- 会诊信息 -->
        <section class="gc-detail__block">
          <h3 class="gc-detail__block-title">会诊信息</h3>
          <div class="gc-detail__grid">
            <div class="gc-detail__item gc-detail__item--full">
              <span class="gc-detail__label">申请机构</span>
              <span class="gc-detail__value">
                {{ formatSourceOrg(currentDetail.sourceOrg) }}
                <template v-if="currentDetail.sourceDept">
                  · {{ currentDetail.sourceDept }}</template>
              </span>
            </div>
            <div class="gc-detail__item">
              <span class="gc-detail__label">会诊专家</span>
              <span class="gc-detail__value">
                {{ currentDetail.targetExpert || '待分配值班' }}
              </span>
            </div>
            <div class="gc-detail__item">
              <span class="gc-detail__label">申请时间</span>
              <span class="gc-detail__value">{{ currentDetail.applyTime }}</span>
            </div>
            <div v-if="currentDetail.respondTime" class="gc-detail__item">
              <span class="gc-detail__label">响应时间</span>
              <span class="gc-detail__value">{{ currentDetail.respondTime }}</span>
            </div>
          </div>
        </section>

        <!-- 现场情况 / 主诉 -->
        <section class="gc-detail__block">
          <h3 class="gc-detail__block-title">
            {{ detailChiefTitle }}
          </h3>
          <p class="gc-detail__chief">{{ currentDetail.chiefComplaint }}</p>
        </section>

        <!-- 备注 -->
        <section v-if="currentDetail.notes" class="gc-detail__block">
          <h3 class="gc-detail__block-title">备注</h3>
          <p class="gc-detail__notes">{{ currentDetail.notes }}</p>
        </section>
      </template>

      <template #footer>
        <el-button @click="closeDetail">关闭</el-button>
        <el-button
          v-if="currentDetail?.status === 'IN_PROGRESS'"
          type="success"
          @click="closeDetail"
        >
          进入会诊
        </el-button>
        <el-button v-if="currentDetail?.status === 'PENDING'" type="warning" @click="closeDetail">
          患者转诊
        </el-button>
      </template>
    </el-dialog>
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
  transition:
    border-color 0.2s,
    box-shadow 0.2s;

  &.is-emergency {
    border-color: rgb(var(--el-color-danger-rgb) / 40%);
    box-shadow: 0 0 0 1px rgb(var(--el-color-danger-rgb) / 10%);
  }

  &__head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-md);
    gap: var(--spacing-md);
  }

  &__title-wrap {
    display: flex;
    flex-direction: column;
    gap: 4px;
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

/* --- 模式切换 --- */
.gc-mode-switch {
  display: inline-flex;
  gap: 4px;
  padding: 4px;
  border-radius: 20px;
  background: var(--color-bg-container);
  border: 1px solid var(--el-border-color-lighter);
  flex-shrink: 0;
}

.gc-mode-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 16px;
  border: none;
  border-radius: 16px;
  background: transparent;
  color: var(--el-text-color-regular);
  cursor: pointer;
  font-size: var(--font-size-sm);
  font-weight: 500;
  transition: all 0.2s;

  &__dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--el-color-danger);
    animation: gc-pulse 1.5s ease-in-out infinite;
  }

  &:hover {
    background: var(--el-fill-color);
  }

  &.is-active {
    background: var(--el-color-primary);
    color: #fff;
  }

  &.gc-mode-btn--emergency.is-active {
    background: var(--el-color-danger);
  }
}

@keyframes gc-pulse {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.3;
  }
}

.gc-emergency-hint {
  font-size: var(--font-size-xs);
  color: var(--el-color-danger);
  align-self: center;
  margin-left: 8px;
}

/* --- 表单 --- */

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

  &--emergency {
    color: var(--el-color-danger);
    font-weight: 600;
  }
}

.gc-emergency-tag {
  margin-left: 6px;
  vertical-align: middle;
}

.gc-muted {
  color: var(--el-text-color-placeholder);
  font-style: italic;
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

/* --- 详情弹窗 --- */
.gc-detail-dialog {
  :deep(.el-dialog__header) {
    display: none;
  }
  :deep(.el-dialog__body) {
    padding-top: 0;
  }
}

.gc-detail__head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: var(--spacing-md) 0 var(--spacing-sm);
  border-bottom: 1px solid var(--el-border-color-lighter);
  margin-bottom: var(--spacing-md);

  &-left {
    display: flex;
    align-items: center;
    gap: 8px;
  }
}

.gc-detail__block {
  margin-bottom: var(--spacing-md);

  &-title {
    margin: 0 0 8px;
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--el-text-color-secondary);
    letter-spacing: 0.5px;
  }
}

.gc-detail__grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px 24px;
}

.gc-detail__item {
  display: flex;
  flex-direction: column;
  gap: 2px;

  &--full {
    grid-column: 1 / -1;
  }
}

.gc-detail__label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.gc-detail__value {
  font-size: var(--font-size-sm);
  color: var(--el-text-color-primary);

  &--strong {
    font-weight: 600;
    font-size: var(--font-size-base);
  }
}

.gc-detail__chief,
.gc-detail__notes {
  margin: 0;
  padding: 10px 12px;
  background: var(--color-bg-container);
  border-radius: var(--border-radius-sm);
  font-size: var(--font-size-sm);
  line-height: 1.7;
  color: var(--el-text-color-primary);
  white-space: pre-wrap;
  word-break: break-word;
}

.gc-detail__notes {
  background: var(--el-fill-color-lighter);
  color: var(--el-text-color-regular);
}
</style>

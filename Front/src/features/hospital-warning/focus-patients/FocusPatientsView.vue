<script setup lang="ts">
import type {
  FocusPatientRow,
  FocusPatientStatus,
} from '@/features/hospital-warning/focus-patients/types/focus-patients'
import { Microphone, Plus } from '@element-plus/icons-vue'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usePagination } from '@/composables/usePagination'
import {
  FOCUS_PATIENT_GENDER_LABELS,
  FOCUS_PATIENT_STATUS_LABELS,
} from '@/features/hospital-warning/focus-patients/constants/focus-patients-theme'
import { mockFocusPatients } from '@/mocks/focus-patients-mock'

const STATUS_OPTIONS: Array<{ value: FocusPatientStatus | ''; label: string }> = [
  { value: '', label: '全部状态' },
  { value: 'admitted', label: '已入院' },
  { value: 'consulting', label: '会诊中' },
]

const route = useRoute()
const router = useRouter()
const patients = ref<FocusPatientRow[]>([])
const loading = ref(false)
const keyword = ref('')
const status = ref<FocusPatientStatus | ''>('')
const onlyFocus = ref(true)
const detailVisible = ref(false)
const selectedPatient = ref<FocusPatientRow | null>(null)

/** 列表筛选与分页均交给服务端，前端只维护查询参数 */
const pagination = usePagination({ pageSize: 10 })
const { pageNum, pageSize, total } = pagination

let searchTimer: ReturnType<typeof setTimeout> | undefined

function openDetail(row: FocusPatientRow) {
  selectedPatient.value = row
  detailVisible.value = true
}

function goRegister() {
  void router.push('/patients/register')
}

/** 打开患者档案详情 */
function goPatientDetail(row: FocusPatientRow | null) {
  if (!row) {
    return
  }
  detailVisible.value = false
  void router.push(`/patients/${row.patientId}`)
}

/** 查看该患者相关的预警消息 */
function goNotice(row: FocusPatientRow | null) {
  if (!row) {
    return
  }
  detailVisible.value = false
  void router.push({ path: '/warning/messages', query: { category: 'warning' } })
}

async function load() {
  loading.value = true
  try {
    const result = await mockFocusPatients({
      ...pagination.params.value,
      keyword: keyword.value,
      status: status.value,
      onlyFocus: onlyFocus.value,
    })
    patients.value = result.list
    pagination.setTotal(result.total)
  } finally {
    loading.value = false
  }
}

/** 筛选条件变化回到第一页重新请求 */
function searchNow() {
  pagination.resetPage()
  void load()
}

function handleSearch() {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
  searchTimer = setTimeout(searchNow, 250)
}

function handlePageChange(page: number) {
  pagination.onPageChange(page)
  void load()
}

/** 从其他页面带患者姓名进入时，自动按姓名筛选 */
function applyPatientQuery() {
  const raw = route.query.patient
  const patientName = Array.isArray(raw) ? raw[0] : raw
  keyword.value = patientName ?? ''
}

watch([status, onlyFocus], searchNow)
watch(keyword, handleSearch)

watch(
  () => route.query.patient,
  () => {
    applyPatientQuery()
  },
)

onBeforeUnmount(() => {
  if (searchTimer) {
    clearTimeout(searchTimer)
  }
})

onMounted(() => {
  applyPatientQuery()
  void load()
})
</script>

<template>
  <section v-loading="loading" class="focus-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">重点关注患者</h1>
        <p class="page-head__desc">当前可见 {{ total }} 人</p>
      </div>
      <el-button type="primary" @click="goRegister">
        <el-icon><Plus /></el-icon>
        患者登记
      </el-button>
    </header>

    <div class="filter-panel">
      <div class="filter-field filter-field--search">
        <span class="filter-field__label">患者检索</span>
        <el-input v-model="keyword" placeholder="姓名、编号、主诉" clearable>
          <template #suffix>
            <el-icon class="filter-field__mic"><Microphone /></el-icon>
          </template>
        </el-input>
      </div>
      <div class="filter-field">
        <span class="filter-field__label">业务状态</span>
        <el-select v-model="status" class="filter-field__select">
          <el-option
            v-for="option in STATUS_OPTIONS"
            :key="option.label"
            :label="option.label"
            :value="option.value"
          />
        </el-select>
      </div>
      <el-checkbox v-model="onlyFocus" class="filter-checkbox">仅重点关注</el-checkbox>
    </div>

    <div class="panel table-panel">
      <table class="patient-table">
        <colgroup>
          <col style="width: 16%" />
          <col style="width: 22%" />
          <col style="width: 9%" />
          <col style="width: 14%" />
          <col style="width: 10%" />
          <col style="width: 14%" />
          <col style="width: 8%" />
          <col style="width: 7%" />
        </colgroup>
        <thead>
          <tr>
            <th>患者</th>
            <th>所属机构 / 科室</th>
            <th>年龄 / 性别</th>
            <th>主诉</th>
            <th>来源</th>
            <th>预警</th>
            <th>状态</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in patients" :key="row.id">
            <td>
              <button
                type="button"
                class="patient-name patient-name--link"
                @click="goPatientDetail(row)"
              >
                {{ row.name }}
              </button>
              <div class="patient-code">{{ row.code }}</div>
            </td>
            <td>
              <div class="org-name">{{ row.organization }}</div>
              <div class="dept-name">{{ row.department }}</div>
            </td>
            <td>{{ row.age }} / {{ FOCUS_PATIENT_GENDER_LABELS[row.gender] }}</td>
            <td>{{ row.complaint }}</td>
            <td>{{ row.source }}</td>
            <td>
              <span class="warning-tag">{{ row.warning }}</span>
            </td>
            <td>
              <span
                class="status-tag"
                :class="
                  row.status === 'consulting' ? 'status-tag--consult' : 'status-tag--admitted'
                "
              >
                {{ FOCUS_PATIENT_STATUS_LABELS[row.status] }}
              </span>
            </td>
            <td>
              <button type="button" class="detail-link" @click="openDetail(row)">查看详情</button>
            </td>
          </tr>
          <tr v-if="!patients.length">
            <td colspan="8" class="empty">暂无匹配患者</td>
          </tr>
        </tbody>
      </table>

      <div class="table-footer">
        <span class="table-footer__total">共 {{ total }} 条记录</span>
        <el-pagination
          :current-page="pageNum"
          :page-size="pageSize"
          :total="total"
          layout="prev, pager, next"
          background
          @current-change="handlePageChange"
        />
      </div>
    </div>

    <el-dialog v-model="detailVisible" title="患者详情" width="520px">
      <dl v-if="selectedPatient" class="detail-list">
        <div class="detail-item">
          <dt>患者</dt>
          <dd>{{ selectedPatient.name }}（{{ selectedPatient.code }}）</dd>
        </div>
        <div class="detail-item">
          <dt>所属机构</dt>
          <dd>{{ selectedPatient.organization }}</dd>
        </div>
        <div class="detail-item">
          <dt>科室</dt>
          <dd>{{ selectedPatient.department }}</dd>
        </div>
        <div class="detail-item">
          <dt>年龄 / 性别</dt>
          <dd>
            {{ selectedPatient.age }} / {{ FOCUS_PATIENT_GENDER_LABELS[selectedPatient.gender] }}
          </dd>
        </div>
        <div class="detail-item">
          <dt>主诉</dt>
          <dd>{{ selectedPatient.complaint }}</dd>
        </div>
        <div class="detail-item">
          <dt>来源</dt>
          <dd>{{ selectedPatient.source }}</dd>
        </div>
        <div class="detail-item">
          <dt>预警</dt>
          <dd>{{ selectedPatient.warning }}</dd>
        </div>
        <div class="detail-item">
          <dt>状态</dt>
          <dd>{{ selectedPatient.status }}</dd>
        </div>
      </dl>
      <template #footer>
        <el-button @click="detailVisible = false">关闭</el-button>
        <el-button @click="goNotice(selectedPatient)">查看预警消息</el-button>
        <el-button type="primary" @click="goPatientDetail(selectedPatient)">查看患者档案</el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.focus-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: #1e293b;
}

.page-head {
  display: flex;
  gap: 16px;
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
  color: #94a3b8;
  font-size: 12px;
}

.filter-panel {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  align-items: flex-end;
  margin-top: 18px;
  padding: 16px 18px;
  background: #fff;
  border: 1px solid #eef1f5;
  border-radius: 6px;
}

.filter-field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.filter-field--search {
  width: 320px;
}

.filter-field__label {
  color: #64748b;
  font-size: 12px;
}

.filter-field__select {
  width: 200px;
}

.filter-field__mic {
  color: #94a3b8;
  pointer-events: none;
}

.filter-checkbox {
  margin-bottom: 6px;
}

.panel {
  background: #fff;
  border: 1px solid #eef1f5;
  border-radius: 6px;
}

.table-panel {
  margin-top: 14px;
  overflow-x: auto;
}

.patient-table {
  width: 100%;
  min-width: 900px;
  border-collapse: collapse;
}

.patient-table th {
  height: 38px;
  padding: 0 14px;
  color: #64748b;
  font-size: 12px;
  font-weight: 500;
  text-align: left;
  white-space: nowrap;
  background: #f8fafc;
  border-bottom: 1px solid #eef1f5;
}

.patient-table td {
  height: 58px;
  padding: 0 14px;
  color: #475569;
  font-size: 13px;
  border-bottom: 1px solid #f1f5f9;
}

.patient-table tbody tr:hover td {
  background: #f8fafc;
}

.patient-name {
  display: block;
  padding: 0;
  color: #1e293b;
  font-size: 13px;
  font-weight: 600;
  text-align: left;
  background: transparent;
  border: none;
}

.patient-name--link {
  cursor: pointer;
}

.patient-name--link:hover {
  color: #0d9488;
  text-decoration: underline;
}

.patient-code {
  margin-top: 3px;
  color: #94a3b8;
  font-size: 10px;
}

.org-name {
  color: #475569;
  font-size: 13px;
}

.dept-name {
  margin-top: 3px;
  color: #94a3b8;
  font-size: 11px;
}

.warning-tag {
  display: inline-block;
  padding: 2px 8px;
  color: #b45309;
  font-size: 11px;
  line-height: 1.4;
  white-space: nowrap;
  background: #fffbeb;
  border: 1px solid #fcd34d;
  border-radius: 8px;
}

.status-tag {
  display: inline-block;
  padding: 2px 9px;
  font-size: 11px;
  line-height: 1.4;
  white-space: nowrap;
  border-radius: 9px;
}

.status-tag--admitted {
  color: #0d9488;
  background: #ecfdf5;
}

.status-tag--consult {
  color: #ea580c;
  background: #fff7ed;
}

.detail-link {
  padding: 0;
  color: #0d9488;
  font-size: 12px;
  white-space: nowrap;
  background: transparent;
  border: none;
  cursor: pointer;
}

.detail-link:hover {
  text-decoration: underline;
}

.empty {
  height: 120px;
  color: #94a3b8;
  font-size: 12px;
  text-align: center;
}

.table-footer {
  display: flex;
  gap: 16px;
  align-items: center;
  justify-content: space-between;
  padding: 12px 18px;
  border-top: 1px solid #f1f5f9;
}

.table-footer__total {
  color: #94a3b8;
  font-size: 12px;
}

.detail-list {
  display: grid;
  gap: 14px;
  margin: 0;
}

.detail-item {
  display: grid;
  grid-template-columns: 90px minmax(0, 1fr);
  gap: 12px;
  align-items: baseline;
}

.detail-item dt {
  color: #94a3b8;
  font-size: 12px;
}

.detail-item dd {
  margin: 0;
  color: #1e293b;
  font-size: 13px;
}

@media (width <= 900px) {
  .filter-field--search {
    width: 100%;
  }

  .filter-field__select {
    width: 100%;
  }
}
</style>

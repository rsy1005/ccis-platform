<!-- 子组件 救护车一键发起会诊面板 · 父组件 ConsultationCreateView.vue 的 quick 模式调用 · Props: vehicleId -->
<!-- 职责 只让用户选会诊专家，患者/事件由后端按车辆补全，提交后由父组件跳转会诊室 -->
<script setup lang="ts">
import type { ConsultationDoctor, ConsultationQuickCreateResult } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { Search } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { createQuickConsultation, fetchConsultationDoctors } from '@/shared/api/consultation-api'
import { showActionError } from '@/utils/request'

interface Props {
  vehicleId: number
}

interface Emits {
  (e: 'created', result: ConsultationQuickCreateResult): void
}

const props = defineProps<Props>()
const emit = defineEmits<Emits>()

const loading = ref(false)
const submitting = ref(false)
const keyword = ref('')
const doctors = ref<ConsultationDoctor[]>([])
const selectedDoctorId = ref('')

const filteredDoctors = computed(() => {
  const kw = keyword.value.trim().toLowerCase()
  if (!kw) {
    return doctors.value
  }
  return doctors.value.filter((doctor) => {
    const haystack = [doctor.name, doctor.jobTitle, doctor.orgName, doctor.deptName]
      .filter((item): item is string => Boolean(item))
      .join(' ')
      .toLowerCase()
    return haystack.includes(kw)
  })
})

onMounted(() => {
  void loadDoctors()
})

async function loadDoctors() {
  loading.value = true
  try {
    const page = await fetchConsultationDoctors({ pageNum: 1, pageSize: 50 })
    doctors.value = page.list
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

function doctorTitle(doctor: ConsultationDoctor) {
  return doctor.jobTitle ?? '医师'
}

function doctorDept(doctor: ConsultationDoctor) {
  return [doctor.orgName, doctor.deptName].filter(Boolean).join(' · ') || '未归属科室'
}

function dutyLabel(doctor: ConsultationDoctor) {
  return doctor.online ? '在班' : '休班'
}

function dutyTagType(doctor: ConsultationDoctor): 'success' | 'info' {
  return doctor.online ? 'success' : 'info'
}

function selectDoctor(doctor: ConsultationDoctor) {
  selectedDoctorId.value = doctor.userId
}

async function handleSubmit() {
  if (!selectedDoctorId.value || submitting.value) {
    ElMessage.warning('请选择会诊专家')
    return
  }
  submitting.value = true
  try {
    const result = await createQuickConsultation({
      vehicleId: String(props.vehicleId),
      targetDoctorId: selectedDoctorId.value,
    })
    emit('created', result)
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="quick-launch">
    <header class="quick-launch__head">
      <span class="quick-launch__badge">车辆发起</span>
      <div class="quick-launch__intro">
        <strong class="quick-launch__title">选择会诊专家</strong>
        <span class="quick-launch__hint">患者信息按本次出车自动带出；未录入患者也可直接发起</span>
      </div>
    </header>

    <el-input
      v-model="keyword"
      class="quick-launch__search"
      placeholder="搜索医生姓名 / 科室"
      clearable
      :prefix-icon="Search"
    />

    <div v-loading="loading" class="quick-launch__list">
      <button
        v-for="doctor in filteredDoctors"
        :key="doctor.userId"
        type="button"
        class="doctor-item"
        :class="{ 'doctor-item--active': selectedDoctorId === doctor.userId }"
        @click="selectDoctor(doctor)"
      >
        <span class="doctor-item__main">
          <strong class="doctor-item__name">{{ doctor.name }}</strong>
          <span class="doctor-item__title">{{ doctorTitle(doctor) }}</span>
        </span>
        <span class="doctor-item__dept">{{ doctorDept(doctor) }}</span>
        <el-tag size="small" :type="dutyTagType(doctor)" effect="plain">
          {{ dutyLabel(doctor) }}
        </el-tag>
      </button>
      <el-empty
        v-if="!loading && filteredDoctors.length === 0"
        description="暂无可选专家"
        :image-size="72"
      />
    </div>

    <footer class="quick-launch__footer">
      <el-button
        type="primary"
        :loading="submitting"
        :disabled="!selectedDoctorId"
        @click="handleSubmit"
      >
        发起并进入会诊室
      </el-button>
    </footer>
  </section>
</template>

<style scoped lang="scss">
.quick-launch {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.quick-launch__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: flex-start;
  margin-bottom: var(--spacing-md);
}

.quick-launch__badge {
  flex: none;
  padding: 1px 8px;
  font-size: var(--font-size-xs);
  line-height: 18px;
  color: var(--color-text-inverse);
  background: var(--color-primary);
  border-radius: 9px;
}

.quick-launch__intro {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.quick-launch__title {
  font-size: var(--font-size-lg);
  color: var(--color-text);
}

.quick-launch__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.quick-launch__search {
  margin-bottom: var(--spacing-md);
}

.quick-launch__list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  min-height: 160px;
  max-height: 420px;
  overflow-y: auto;
}

.doctor-item {
  display: flex;
  gap: var(--spacing-md);
  align-items: center;
  width: 100%;
  padding: var(--spacing-sm) var(--spacing-md);
  font: inherit;
  color: var(--color-text);
  text-align: left;
  cursor: pointer;
  background: var(--color-bg-muted);
  border: 1px solid transparent;
  border-radius: var(--border-radius-base);
}

.doctor-item--active {
  background: var(--color-primary-soft);
  border-color: var(--color-primary);
}

.doctor-item__main {
  display: flex;
  gap: var(--spacing-sm);
  align-items: baseline;
  min-width: 108px;
}

.doctor-item__name {
  font-size: var(--font-size-base);
}

.doctor-item__title {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.doctor-item__dept {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.quick-launch__footer {
  display: flex;
  justify-content: flex-end;
  margin-top: var(--spacing-lg);
}
</style>

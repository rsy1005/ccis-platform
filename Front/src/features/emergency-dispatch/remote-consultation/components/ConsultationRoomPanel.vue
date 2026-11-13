<script setup lang="ts">
import type { ConsultationRoomView } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { computed, ref } from 'vue'
import { consultationRoomRoleLabel } from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import { formatDate } from '@/utils/format-date'

type RoomTab = 'patient' | 'vitals' | 'participants'

const props = defineProps<{
  detail: ConsultationRoomView
}>()

/** 体征由会诊室提供，主系统无数据时整块展示空态，不渲染 0 值 */
const vitals = computed(() => props.detail.vitals)

const RISK_LABEL: Record<string, string> = { high: '高危', medium: '中危', low: '低危' }
const RISK_TAG: Record<string, 'danger' | 'warning' | 'success'> = {
  high: 'danger',
  medium: 'warning',
  low: 'success',
}

const TABS: Array<{ key: RoomTab; label: string }> = [
  { key: 'patient', label: '患者信息' },
  { key: 'vitals', label: '监护数据' },
  { key: 'participants', label: '参会人员' },
]

const activeTab = ref<RoomTab>('patient')

function riskLabel(level: string | null) {
  return level ? (RISK_LABEL[level] ?? level) : '—'
}

function riskTag(level: string | null) {
  return level ? (RISK_TAG[level] ?? 'info') : 'info'
}

function timeText(value: string) {
  return value ? formatDate(value, 'MM-DD HH:mm:ss') : '—'
}
</script>

<template>
  <aside class="room__panel">
    <div class="room__tabs">
      <button
        v-for="tab in TABS"
        :key="tab.key"
        type="button"
        class="room__tab"
        :class="{ 'is-active': activeTab === tab.key }"
        @click="activeTab = tab.key"
      >
        {{ tab.label }}
      </button>
    </div>

    <div class="room__panel-body">
      <template v-if="activeTab === 'patient'">
        <div class="room__risk-row">
          <span class="room__label">风险等级</span>
          <el-tag :type="riskTag(detail.riskLevel)" size="small">
            {{ riskLabel(detail.riskLevel) }}
          </el-tag>
        </div>
        <dl class="room__kv">
          <div class="room__kv-row">
            <dt>姓名</dt>
            <dd>{{ detail.patientName || '—' }}</dd>
          </div>
          <div class="room__kv-row">
            <dt>床号</dt>
            <dd>{{ detail.bedNo || '—' }}</dd>
          </div>
          <div class="room__kv-row">
            <dt>就诊号</dt>
            <dd>{{ detail.visitNo || '—' }}</dd>
          </div>
          <div class="room__kv-row">
            <dt>入院诊断</dt>
            <dd>{{ detail.admissionDiagnosis || '—' }}</dd>
          </div>
          <div class="room__kv-row">
            <dt>主诉</dt>
            <dd>{{ detail.chiefComplaint || '—' }}</dd>
          </div>
          <div class="room__kv-row">
            <dt>本次重点</dt>
            <dd>{{ detail.keyPoints || '—' }}</dd>
          </div>
          <div class="room__kv-row">
            <dt>过敏史</dt>
            <dd>{{ detail.allergyNote || '—' }}</dd>
          </div>
        </dl>
      </template>

      <template v-else-if="activeTab === 'vitals'">
        <template v-if="vitals">
          <div class="room__vitals">
            <div class="room__vital">
              <span class="room__vital-name">心率</span>
              <b class="room__vital-value">{{ vitals.heartRate }}</b>
              <span class="room__vital-unit">次/分</span>
            </div>
            <div class="room__vital">
              <span class="room__vital-name">无创血压</span>
              <b class="room__vital-value">
                {{ vitals.systolicPressure }}/{{ vitals.diastolicPressure }}
              </b>
              <span class="room__vital-unit">mmHg</span>
            </div>
            <div class="room__vital">
              <span class="room__vital-name">血氧饱和度</span>
              <b class="room__vital-value">{{ vitals.oxygenSaturation }}</b>
              <span class="room__vital-unit">%</span>
            </div>
            <div class="room__vital">
              <span class="room__vital-name">呼吸频率</span>
              <b class="room__vital-value">{{ vitals.respiratoryRate }}</b>
              <span class="room__vital-unit">次/分</span>
            </div>
            <div class="room__vital">
              <span class="room__vital-name">体温</span>
              <b class="room__vital-value">{{ vitals.temperature }}</b>
              <span class="room__vital-unit">℃</span>
            </div>
          </div>
          <div class="room__vital-meta">
            <span>设备状态：{{ vitals.deviceOnline ? '在线' : '离线' }}</span>
            <span>采集时间：{{ timeText(vitals.collectedAt) }}</span>
          </div>
        </template>
        <el-empty v-else description="监护数据由会诊室提供，暂无回传" :image-size="72" />
      </template>

      <template v-else>
        <div class="room__participants">
          <div
            v-for="p in detail.roomParticipants"
            :key="p.id"
            class="room__participant"
            :class="{ 'is-speaking': p.speaking, 'is-pending': !p.online }"
          >
            <span class="room__participant-name">{{ p.name }}</span>
            <span class="room__participant-dept">{{ p.departmentName }}</span>
            <span class="room__participant-role">{{ consultationRoomRoleLabel(p.role) }}</span>
            <span class="room__participant-status">
              {{ p.speaking ? '发言中' : p.online ? '在线' : '待加入' }}
            </span>
          </div>
        </div>
      </template>
    </div>
  </aside>
</template>

<style scoped lang="scss">
.room__panel {
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.room__tabs {
  display: flex;
  flex: none;
  border-bottom: 1px solid var(--color-border);
}

.room__tab {
  flex: 1;
  padding: 10px 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
  cursor: pointer;
  background: transparent;
  border: 0;
  border-bottom: 2px solid transparent;

  &.is-active {
    color: var(--color-primary);
    border-bottom-color: var(--color-primary);
  }
}

.room__panel-body {
  flex: 1;
  min-height: 0;
  padding: var(--spacing-md);
  overflow-y: auto;
}

.room__risk-row {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
}

.room__label {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.room__kv {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
}

.room__kv-row {
  display: flex;
  gap: 10px;
  font-size: var(--font-size-sm);

  dt {
    flex: none;
    width: 64px;
    color: var(--color-text-secondary);
  }

  dd {
    margin: 0;
    color: var(--color-text);
  }
}

.room__vitals {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.room__vital {
  display: flex;
  align-items: baseline;
  gap: 8px;
  padding: 10px 12px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-sm);
}

.room__vital-name {
  flex: 1;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.room__vital-value {
  font-size: 20px;
  font-weight: 600;
  color: var(--color-primary);
  font-variant-numeric: tabular-nums;
}

.room__vital-unit {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.room__vital-meta {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.room__vital-trend {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.room__participants {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.room__participant {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-sm);

  &.is-pending {
    opacity: 0.6;
  }
}

.room__participant-name {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.room__participant-dept {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.room__participant-role {
  flex: none;
  padding: 1px 8px;
  font-size: var(--font-size-xs);
  color: var(--color-secondary);
  background: var(--color-primary-soft);
  border-radius: 999px;
}

.room__participant-status {
  flex: none;
  margin-left: auto;
  font-size: var(--font-size-xs);
  color: var(--color-success);

  .is-speaking & {
    color: var(--color-danger);
  }
}
</style>

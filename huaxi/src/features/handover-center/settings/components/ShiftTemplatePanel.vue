<script setup lang="ts">
import type { ShiftOverride, ShiftTemplate } from '@/features/handover-center/types/handover-unit'
import { ElMessage } from 'element-plus'
import { computed } from 'vue'
import { isOvernight } from '@/features/handover-center/constants/shift-config'
import { handoverBusinessDate } from '@/shared/api/handover-api'

const props = defineProps<{
  canEdit: boolean
  cutHour: number
}>()
const templates = defineModel<ShiftTemplate[]>('templates', { required: true })
const overrides = defineModel<ShiftOverride[]>('overrides', { required: true })

const TIME_OPTIONS = timeOptions()

const helperText = computed(
  () => `切日点 ${props.cutHour}:00，夜班 00:00 起归属前一交班日；结束时间填 24:00 表示当日结束`,
)

function timeOptions(): string[] {
  const list: string[] = []
  for (let minutes = 0; minutes <= 24 * 60; minutes += 30) {
    const hour = Math.floor(minutes / 60)
    const minute = minutes % 60
    list.push(`${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`)
  }
  return list
}

function overnightHint(template: ShiftTemplate) {
  return template.end === '24:00' || isOvernight(template)
}

function addOverride() {
  const date = handoverBusinessDate
  if (overrides.value.some((item) => item.businessDate === date)) {
    ElMessage.warning(`${date} 已存在按日覆盖`)
    return
  }
  overrides.value.push({
    businessDate: date,
    templates: templates.value.map((item) => ({ ...item })),
  })
}

function removeOverride(index: number) {
  overrides.value.splice(index, 1)
}
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">班次模板</h2>
      <span class="panel-hint">{{ helperText }}</span>
    </div>

    <el-table :data="templates" border size="small" class="tpl-table">
      <el-table-column label="班次名称" min-width="140">
        <template #default="{ row }">
          <el-input v-model="row.label" size="small" :disabled="!canEdit" maxlength="8" />
        </template>
      </el-table-column>
      <el-table-column label="开始" width="130">
        <template #default="{ row }">
          <el-select v-model="row.start" size="small" :disabled="!canEdit">
            <el-option v-for="time in TIME_OPTIONS" :key="time" :label="time" :value="time" />
          </el-select>
        </template>
      </el-table-column>
      <el-table-column label="结束" width="160">
        <template #default="{ row }">
          <div class="tpl-time">
            <el-select v-model="row.end" size="small" :disabled="!canEdit">
              <el-option v-for="time in TIME_OPTIONS" :key="time" :label="time" :value="time" />
            </el-select>
            <el-tag v-if="overnightHint(row)" size="small" type="warning" effect="plain">
              跨日
            </el-tag>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="启用" width="90" align="center">
        <template #default="{ row }">
          <el-switch v-model="row.enabled" :disabled="!canEdit" />
        </template>
      </el-table-column>
    </el-table>

    <div class="override-head">
      <h3 class="override-title">按日覆盖（弹性排班）</h3>
      <el-button size="small" :disabled="!canEdit" @click="addOverride">添加覆盖日</el-button>
    </div>
    <p v-if="overrides.length === 0" class="panel-footnote">
      暂无覆盖日，所有交班日沿用上方班次模板；如需某日调整，添加覆盖后仅该日生效
    </p>
    <div v-for="(override, index) in overrides" :key="index" class="override-card">
      <div class="override-card__head">
        <el-date-picker
          v-model="override.businessDate"
          type="date"
          size="small"
          value-format="YYYY-MM-DD"
          :disabled="!canEdit"
          placeholder="覆盖交班日"
        />
        <el-button
          size="small"
          type="danger"
          plain
          :disabled="!canEdit"
          @click="removeOverride(index)"
        >
          删除
        </el-button>
      </div>
      <div v-for="row in override.templates" :key="row.code" class="override-row">
        <span class="override-row__label">{{ row.label }}</span>
        <el-select v-model="row.start" size="small" :disabled="!canEdit">
          <el-option v-for="time in TIME_OPTIONS" :key="time" :label="time" :value="time" />
        </el-select>
        <span class="override-row__sep">—</span>
        <el-select v-model="row.end" size="small" :disabled="!canEdit">
          <el-option v-for="time in TIME_OPTIONS" :key="time" :label="time" :value="time" />
        </el-select>
        <el-switch v-model="row.enabled" size="small" :disabled="!canEdit" />
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel-head {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.panel-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel-hint,
.panel-footnote {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.panel-footnote {
  margin: 10px 0 0;
}

.tpl-time {
  display: flex;
  gap: 6px;
  align-items: center;
}

.override-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 16px;
}

.override-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.override-card {
  padding: 12px 14px;
  margin-top: 10px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.override-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}

.override-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  padding: 4px 0;
}

.override-row__label {
  width: 60px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.override-row__sep {
  color: var(--color-text-placeholder);
}
</style>

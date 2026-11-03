<script setup lang="ts">
import type { RolePermission } from '@/features/handover-center/types/handover-settings'
import { ref } from 'vue'

type CapabilityKey =
  'view' | 'fillDoctor' | 'fillNurse' | 'review' | 'receive' | 'export' | 'settings'

defineProps<{
  canEdit: boolean
}>()

const permissions = defineModel<RolePermission[]>('permissions', { required: true })

const CAPABILITIES: Array<{ key: CapabilityKey; label: string; hint: string }> = [
  { key: 'view', label: '查看', hint: '可进入交班中心' },
  { key: 'fillDoctor', label: '医生填报', hint: '汇总与明细可编辑' },
  { key: 'fillNurse', label: '护理填报', hint: '护理指标可编辑' },
  { key: 'review', label: '审核', hint: '审核通过 / 退回 / 锁定' },
  { key: 'receive', label: '签收', hint: '接班医师签收' },
  { key: 'export', label: '导出', hint: '导出交班本' },
  { key: 'settings', label: '设置', hint: '修改交班配置' },
]

const showHint = ref(false)
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">角色权限矩阵</h2>
      <div class="panel-head__right">
        <el-switch v-model="showHint" size="small" />
        <span class="panel-hint">显示能力说明</span>
      </div>
    </div>

    <el-table :data="permissions" border size="small">
      <el-table-column prop="label" label="角色" width="120" />
      <el-table-column
        v-for="item in CAPABILITIES"
        :key="item.key"
        :label="item.label"
        :min-width="92"
        align="center"
      >
        <template #default="{ row }">
          <el-tooltip :disabled="!showHint" :content="item.hint" placement="top">
            <el-switch v-model="row[item.key]" :disabled="!canEdit" />
          </el-tooltip>
        </template>
      </el-table-column>
    </el-table>

    <p class="panel-footnote">
      权限同时驱动工作台视角按钮、填报页操作栏与待办可见范围；关闭「审核」后护士长不再看到审核入口
    </p>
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

.panel-head__right {
  display: flex;
  gap: 8px;
  align-items: center;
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
</style>

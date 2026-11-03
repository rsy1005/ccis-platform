<script setup lang="ts">
import type { SpecialCandidate } from '@/shared/api/handover-api'
import { WarningFilled } from '@element-plus/icons-vue'
import { computed, ref } from 'vue'

const props = defineProps<{
  candidates: SpecialCandidate[]
  loading: boolean
}>()

const emit = defineEmits<{
  open: [patientId: string]
  batchAdd: [patientIds: string[]]
}>()

const dialogVisible = ref(false)
const checked = ref<string[]>([])

const pending = computed(() => props.candidates.filter((item) => !item.confirmed))
const allChecked = computed(
  () => pending.value.length > 0 && checked.value.length === pending.value.length,
)

function openDialog() {
  checked.value = pending.value.map((item) => item.patientId)
  dialogVisible.value = true
}

function toggleAll(value: boolean) {
  checked.value = value ? pending.value.map((item) => item.patientId) : []
}

function confirmBatch() {
  if (!checked.value.length) {
    return
  }
  dialogVisible.value = false
  emit('batchAdd', [...checked.value])
}
</script>

<template>
  <div v-if="props.candidates.length" v-loading="props.loading" class="candidate-bar">
    <el-icon class="candidate-bar__icon"><WarningFilled /></el-icon>
    <span class="candidate-bar__text"> {{ props.candidates.length }} 位患者命中特殊交班规则 </span>
    <span class="candidate-bar__names">
      {{
        props.candidates
          .slice(0, 3)
          .map((item) => item.name)
          .join('、')
      }}
      <template v-if="props.candidates.length > 3"> 等</template>
    </span>
    <span class="candidate-bar__spacer" />
    <el-button link type="primary" @click="emit('open', props.candidates[0].patientId)">
      查看第一位患者
    </el-button>
    <el-button v-if="pending.length" size="small" type="primary" plain @click="openDialog">
      批量纳入特殊患者
    </el-button>

    <el-dialog v-model="dialogVisible" title="批量纳入特殊患者" width="560px">
      <header class="candidate-dialog__head">
        <span>未纳入 {{ pending.length }} 位，已勾选 {{ checked.length }} 位</span>
        <el-checkbox
          :model-value="allChecked"
          @change="(value: string | number | boolean) => toggleAll(Boolean(value))"
        >
          全选
        </el-checkbox>
      </header>
      <el-checkbox-group v-model="checked" class="candidate-dialog__list">
        <el-checkbox
          v-for="item in pending"
          :key="item.patientId"
          :value="item.patientId"
          class="candidate-dialog__item"
        >
          <span class="candidate-dialog__name">{{ item.bedNo }} · {{ item.name }}</span>
          <span class="candidate-dialog__rules">{{ item.matchedRules.join('、') }}</span>
        </el-checkbox>
      </el-checkbox-group>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :disabled="!checked.length" @click="confirmBatch">
          纳入 {{ checked.length }} 位
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped lang="scss">
.candidate-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
  padding: 10px var(--spacing-lg);
  background: var(--color-warning-bg);
  border: 1px solid var(--color-warning);
  border-radius: var(--border-radius-lg);
}

.candidate-bar__icon {
  color: var(--color-warning);
}

.candidate-bar__text {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.candidate-bar__names {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.candidate-bar__spacer {
  flex: 1;
}

.candidate-dialog__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: var(--spacing-sm);
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.candidate-dialog__list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
  max-height: 320px;
  overflow-y: auto;
}

.candidate-dialog__item {
  display: flex;
  align-items: center;
  height: auto;
  padding: 6px 8px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.candidate-dialog__name {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.candidate-dialog__rules {
  margin-left: var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>

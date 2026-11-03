<script setup lang="ts">
import type {
  ReviewFlowConfig,
  SignatureConfig,
} from '@/features/handover-center/types/handover-settings'
import type { RoleKey } from '@/features/handover-center/types/handover-unit'
import { ROLE_OPTIONS } from '@/features/handover-center/types/handover-settings'

defineProps<{
  canEdit: boolean
}>()
const reviewFlow = defineModel<ReviewFlowConfig>('reviewFlow', { required: true })
const signature = defineModel<SignatureConfig>('signature', { required: true })

function handleReviewerChange(value: Array<string | number | boolean>) {
  reviewFlow.value.reviewerRoles = value.map((item) => String(item) as RoleKey)
}
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">审核流与签名规则</h2>
      <span class="panel-hint">流程关闭时提交后可直接进入签收 / 锁定</span>
    </div>

    <el-form label-width="220px" class="flow-form">
      <el-form-item label="必须先护士长审核">
        <el-switch v-model="reviewFlow.requireHeadNurseReview" :disabled="!canEdit" />
      </el-form-item>
      <el-form-item label="必须接班医师签收后才能锁定">
        <el-switch v-model="reviewFlow.requireReceiverDoctorSign" :disabled="!canEdit" />
      </el-form-item>
      <el-form-item label="可审核角色">
        <el-select
          :model-value="reviewFlow.reviewerRoles"
          multiple
          collapse-tags
          :disabled="!canEdit"
          class="flow-control"
          @update:model-value="handleReviewerChange"
        >
          <el-option
            v-for="item in ROLE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="锁定后允许退回">
        <el-switch v-model="reviewFlow.allowRejectAfterLock" :disabled="!canEdit" />
      </el-form-item>
      <el-form-item label="提交前必须签名">
        <el-switch v-model="signature.required" :disabled="!canEdit" />
      </el-form-item>
      <el-form-item label="签名有效期（小时）">
        <el-input-number
          v-model="signature.validityHours"
          :min="1"
          :max="72"
          step-strictly
          :disabled="!canEdit"
          controls-position="right"
          class="flow-control"
        />
      </el-form-item>
      <el-form-item label="锁定后允许退回（签名侧）">
        <el-switch v-model="signature.allowRejectAfterLock" :disabled="!canEdit" />
      </el-form-item>
      <el-form-item label="电子签章展示名称">
        <el-input
          v-model="signature.stampName"
          :disabled="!canEdit"
          maxlength="40"
          class="flow-control"
          placeholder="仅留痕展示，不代表 CA 签章"
        />
      </el-form-item>
    </el-form>

    <p class="panel-footnote">电子签章仅做签名留痕，不承诺 CA 认证；签名超时后需重新签名才能提交</p>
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

.flow-form {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
  gap: 0 24px;
}

.flow-control {
  width: 220px;
}
</style>

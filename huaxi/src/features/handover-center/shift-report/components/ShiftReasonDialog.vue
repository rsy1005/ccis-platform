<script setup lang="ts">
defineProps<{
  options: string[]
}>()

const emit = defineEmits<{
  confirm: []
  cancel: []
}>()

const visible = defineModel<boolean>('visible', { required: true })
const reason = defineModel<string>('reason', { required: true })
</script>

<template>
  <el-dialog v-model="visible" title="填写手改原因" width="380px" @close="emit('cancel')">
    <p class="shift-reason__tip">该字段由台账自动汇总，手改后必须选择原因。</p>
    <el-select v-model="reason" placeholder="请选择原因" class="shift-reason__select">
      <el-option v-for="item in options" :key="item" :label="item" :value="item" />
    </el-select>
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :disabled="!reason" @click="emit('confirm')">确定</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.shift-reason__tip {
  margin: 0 0 var(--spacing-md);
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.shift-reason__select {
  width: 100%;
}
</style>

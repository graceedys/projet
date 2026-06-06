<template>
  <div class="workflow-tabs">
    <button
      v-for="step in steps"
      :key="step.key"
      type="button"
      class="tab-btn"
      :class="{ active: modelValue === step.key, disabled: step.disabled }"
      :disabled="step.disabled"
      @click="$emit('update:modelValue', step.key)"
    >
      {{ step.label }}
    </button>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: String, required: true },
  steps: { type: Array, default: () => [] },
});
defineEmits(['update:modelValue']);
</script>

<style scoped>
.workflow-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
.tab-btn { padding:10px 14px; border:1px solid #d1d5db; background:#fff; border-radius:10px; cursor:pointer; }
.tab-btn.active { background:#111827; color:#fff; border-color:#111827; }
.tab-btn.disabled { opacity:.5; cursor:not-allowed; }
</style>

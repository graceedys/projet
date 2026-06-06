<template>
  <div class="card stack">
    <div class="section-title">{{ title }}</div>
    <div class="form-grid">
      <div v-for="field in fields" :key="field.key" class="form-group">
        <label>{{ field.label }}</label>
        <input
          v-if="field.type !== 'textarea'"
          v-model="localModel[field.key]"
          class="input"
          :type="field.type || 'text'"
        />
        <textarea v-else v-model="localModel[field.key]" class="textarea"></textarea>
      </div>
    </div>
    <div style="display:flex; gap:10px; justify-content:flex-end;">
      <button class="btn btn-light" @click="$emit('cancel')">Annuler</button>
      <button class="btn btn-primary" @click="$emit('save', localModel)">Enregistrer</button>
    </div>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';

const props = defineProps({
  title: { type: String, required: true },
  model: { type: Object, default: () => ({}) },
  fields: { type: Array, required: true },
});

const localModel = reactive({});

watch(
  () => props.model,
  (value) => Object.assign(localModel, value ?? {}),
  { immediate: true }
);
</script>

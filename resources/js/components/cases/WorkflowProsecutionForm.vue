<template>
  <div class="stack">
    <div class="grid grid-2">
      <div class="form-group"><label>Avocat général</label><input v-model="local.prosecutor_user_id" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date de désignation</label><input v-model="local.prosecutor_assigned_at" type="datetime-local" class="input" :disabled="!editable" /></div>
    </div>
    <label><input type="checkbox" v-model="local.prosecution_opinion_completed" :disabled="!editable" /> Avis finalisé</label>
    <div class="grid grid-2">
      <div class="form-group"><label>Date finalisation avis</label><input v-model="local.prosecution_opinion_finalized_at" type="datetime-local" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date retour greffe</label><input v-model="local.returned_to_registry_at" type="datetime-local" class="input" :disabled="!editable" /></div>
    </div>
    <button v-if="editable" class="btn btn-primary" @click="$emit('save', local)">Enregistrer parquet</button>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';
const props = defineProps({ modelValue: { type: Object, required: true }, editable: { type: Boolean, default: false } });
defineEmits(['save']);
const local = reactive({});
watch(() => props.modelValue, (v) => Object.assign(local, v || {}), { immediate: true });
</script>

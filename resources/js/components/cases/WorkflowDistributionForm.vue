<template>
  <div class="stack">
    <div class="grid grid-2">
      <div class="form-group"><label>Chambre</label><input v-model="local.chamber_id" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date de distribution</label><input v-model="local.distribution_date" type="datetime-local" class="input" :disabled="!editable" /></div>
    </div>
    <div class="form-group"><label>Délai de jugement (mois)</label><input v-model="local.judgment_deadline_months" type="number" class="input" :disabled="!editable" /></div>
    <button v-if="editable" class="btn btn-primary" @click="$emit('save', local)">Enregistrer distribution</button>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';
const props = defineProps({ modelValue: { type: Object, required: true }, editable: { type: Boolean, default: false } });
defineEmits(['save']);
const local = reactive({});
watch(() => props.modelValue, (v) => Object.assign(local, v || {}), { immediate: true });
</script>

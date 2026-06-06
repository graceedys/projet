<template>
  <div class="stack">
    <div class="grid grid-2">
      <div class="form-group"><label>Date audience</label><input v-model="local.hearing_date" type="datetime-local" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date délibéré</label><input v-model="local.deliberation_date" type="datetime-local" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Numéro répertoire</label><input v-model="local.decision_registry_number" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date décision</label><input v-model="local.decision_rendered_at" type="datetime-local" class="input" :disabled="!editable" /></div>
    </div>
    <div class="form-group"><label>Sens de la décision</label><textarea v-model="local.decision_summary" class="textarea" :disabled="!editable"></textarea></div>
    <div class="grid grid-2">
      <label><input type="checkbox" v-model="local.decision_rendered_flag" :disabled="!editable" /> Décision rendue</label>
      <label><input type="checkbox" v-model="local.decision_signed_flag" :disabled="!editable" /> Décision signée</label>
    </div>
    <div class="form-group"><label>Date signature</label><input v-model="local.decision_signed_at" type="datetime-local" class="input" :disabled="!editable" /></div>
    <button v-if="editable" class="btn btn-primary" @click="$emit('save', local)">Enregistrer jugement</button>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';
const props = defineProps({ modelValue: { type: Object, required: true }, editable: { type: Boolean, default: false } });
defineEmits(['save']);
const local = reactive({});
watch(() => props.modelValue, (v) => Object.assign(local, v || {}), { immediate: true });
</script>

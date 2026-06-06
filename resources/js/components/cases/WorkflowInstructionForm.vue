<template>
  <div class="stack">
    <div class="grid grid-2">
      <div class="form-group"><label>Juge rapporteur</label><input v-model="local.reporting_judge_user_id" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date de désignation</label><input v-model="local.reporting_judge_assigned_at" type="datetime-local" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date notification requête</label><input v-model="local.request_notified_at" type="datetime-local" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date réception mémoire</label><input v-model="local.response_memo_received_at" type="datetime-local" class="input" :disabled="!editable" /></div>
    </div>
    <div class="grid grid-2">
      <label><input type="checkbox" v-model="local.report_completed" :disabled="!editable" /> Rapport finalisé</label>
      <label><input type="checkbox" v-model="local.draft_decision_completed" :disabled="!editable" /> Projet d’arrêt finalisé</label>
    </div>
    <div class="grid grid-2">
      <div class="form-group"><label>Date rapport</label><input v-model="local.report_finalized_at" type="datetime-local" class="input" :disabled="!editable" /></div>
      <div class="form-group"><label>Date transmission parquet</label><input v-model="local.sent_to_prosecution_at" type="datetime-local" class="input" :disabled="!editable" /></div>
    </div>
    <button v-if="editable" class="btn btn-primary" @click="$emit('save', local)">Enregistrer instruction</button>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';
const props = defineProps({ modelValue: { type: Object, required: true }, editable: { type: Boolean, default: false } });
defineEmits(['save']);
const local = reactive({});
watch(() => props.modelValue, (v) => Object.assign(local, v || {}), { immediate: true });
</script>

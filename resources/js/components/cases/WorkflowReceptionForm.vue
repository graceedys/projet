<template>
  <div class="stack">
    <div class="grid grid-2">
      <div class="form-group">
        <label>Date de réception</label>
        <input v-model="local.received_at" type="datetime-local" class="input" :disabled="!editable" />
      </div>
      <div class="form-group">
        <label>Matière</label>
        <input v-model="local.legal_matter_id" class="input" :disabled="!editable" />
      </div>
    </div>
    <div class="form-group">
      <label>Objet</label>
      <textarea v-model="local.subject" class="textarea" :disabled="!editable"></textarea>
    </div>
    <div class="form-group">
      <label>Décision attaquée</label>
      <textarea v-model="local.challenged_decision_summary" class="textarea" :disabled="!editable"></textarea>
    </div>
    <button v-if="editable" class="btn btn-primary" @click="$emit('save', local)">Enregistrer étape réception</button>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';
const props = defineProps({ modelValue: { type: Object, required: true }, editable: { type: Boolean, default: false } });
defineEmits(['save']);
const local = reactive({});
watch(() => props.modelValue, (v) => Object.assign(local, v || {}), { immediate: true });
</script>

<template>
  <div class="stack" v-if="caseItem">
    <h2>Workflow dossier {{ caseItem.case_number }}</h2>

    <WorkflowStepTabs v-model="activeTab" :steps="stepTabs" />

    <div class="card">
      <WorkflowReceptionForm v-if="activeTab === 'reception'" :model-value="caseItem" :editable="formState.steps?.reception?.editable" @save="saveReception" />
      <WorkflowDistributionForm v-else-if="activeTab === 'distribution'" :model-value="caseItem" :editable="formState.steps?.distribution?.editable" @save="saveDistribution" />
      <WorkflowInstructionForm v-else-if="activeTab === 'instruction'" :model-value="caseItem" :editable="formState.steps?.instruction?.editable" @save="saveInstruction" />
      <WorkflowProsecutionForm v-else-if="activeTab === 'prosecution'" :model-value="caseItem" :editable="formState.steps?.prosecution?.editable" @save="saveProsecution" />
      <WorkflowJudgmentForm v-else-if="activeTab === 'judgment'" :model-value="caseItem" :editable="formState.steps?.judgment?.editable" @save="saveJudgment" />
    </div>

    <div class="card stack">
      <label>Commentaire de transition</label>
      <textarea v-model="transitionComment" class="textarea"></textarea>
      <div style="display:flex; gap:12px; flex-wrap:wrap;">
        <button class="btn btn-primary" @click="advance">Passer à l’étape suivante</button>
        <button class="btn btn-light" @click="reprovisionNextcloud">Reprovisionner Nextcloud</button>
        <button class="btn btn-light" @click="syncMetadata">Synchroniser métadonnées</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { casesApi } from '@/api/repositories';
import { workflowApi, nextcloudWorkflowApi } from '@/api/workflow';
import WorkflowStepTabs from '@/components/cases/WorkflowStepTabs.vue';
import WorkflowReceptionForm from '@/components/cases/WorkflowReceptionForm.vue';
import WorkflowDistributionForm from '@/components/cases/WorkflowDistributionForm.vue';
import WorkflowInstructionForm from '@/components/cases/WorkflowInstructionForm.vue';
import WorkflowProsecutionForm from '@/components/cases/WorkflowProsecutionForm.vue';
import WorkflowJudgmentForm from '@/components/cases/WorkflowJudgmentForm.vue';

const props = defineProps({ id: { type: [String, Number], required: true } });

const caseItem = ref(null);
const formState = ref({ steps: {} });
const activeTab = ref('reception');
const transitionComment = ref('');

const stepTabs = computed(() => [
  { key: 'reception', label: 'Réception', disabled: false },
  { key: 'distribution', label: 'Distribution', disabled: false },
  { key: 'instruction', label: 'Instruction', disabled: false },
  { key: 'prosecution', label: 'Parquet', disabled: false },
  { key: 'judgment', label: 'Jugement', disabled: false },
]);

async function fetchCase() {
  const response = await casesApi.get(props.id);
  caseItem.value = response?.data?.data ?? response?.data ?? null;
  
  if (caseItem.value?.filed_at && !caseItem.value.received_at) {
    caseItem.value.received_at = caseItem.value.filed_at;
  }
  if (caseItem.value?.matter?.id && !caseItem.value.legal_matter_id) {
    caseItem.value.legal_matter_id = caseItem.value.matter.id;
  }
  if (caseItem.value?.chamber?.id && !caseItem.value.chamber_id) {
    caseItem.value.chamber_id = caseItem.value.chamber.id;
  }

}

async function fetchFormState() {
  const response = await workflowApi.getFormState(props.id);
  formState.value = response?.data?.data ?? response?.data ?? { steps: {} };
}

async function saveReception(payload) { await workflowApi.updateReception(props.id, payload); await fetchCase(); await fetchFormState(); }
async function saveDistribution(payload) { await workflowApi.updateDistribution(props.id, payload); await fetchCase(); await fetchFormState(); }
async function saveInstruction(payload) { await workflowApi.updateInstruction(props.id, payload); await fetchCase(); await fetchFormState(); }
async function saveProsecution(payload) { await workflowApi.updateProsecution(props.id, payload); await fetchCase(); await fetchFormState(); }
async function saveJudgment(payload) { await workflowApi.updateJudgment(props.id, payload); await fetchCase(); await fetchFormState(); }

async function advance() {
  await workflowApi.transition(props.id, { comment: transitionComment.value });
  transitionComment.value = '';
  await fetchCase();
  await fetchFormState();
}

async function reprovisionNextcloud() {
  await nextcloudWorkflowApi.reprovision(props.id);
  await fetchCase();
}

async function syncMetadata() {
  await nextcloudWorkflowApi.syncMetadata(props.id);
}

onMounted(async () => {
  await fetchCase();
  await fetchFormState();
});
</script>

<template>
  <div class="stack" v-if="caseItem">
    <PageHeader :title="caseItem.case_number || 'Dossier'" subtitle="Suivi détaillé, workflow, parties et liens documentaires Nextcloud">
      <button class="btn btn-secondary" @click="advanceWorkflow">Passer à l’étape suivante</button>
      <a v-if="caseItem.nextcloud_folder_url" class="btn btn-light" :href="caseItem.nextcloud_folder_url" target="_blank">Ouvrir Nextcloud</a>
    </PageHeader>

    <div class="grid grid-2">
      <div class="card">
        <div class="section-title">Fiche dossier</div>
        <div class="info-list">
          <div class="info-row"><div class="info-label">Matière</div><div>{{ caseItem.matter?.name }}</div></div>
          <div class="info-row"><div class="info-label">Chambre</div><div>{{ caseItem.chamber?.name }}</div></div>
          <div class="info-row"><div class="info-label">Statut</div><div>{{ caseItem.status_label }}</div></div>
          <div class="info-row"><div class="info-label">Demandeur</div><div>{{ caseItem.lead_claimant_name }}</div></div>
          <div class="info-row"><div class="info-label">Défendeur</div><div>{{ caseItem.lead_defendant_name }}</div></div>
          <div class="info-row"><div class="info-label">Juge rapporteur</div><div>{{ caseItem.reporting_judge?.full_name }}</div></div>
          <div class="info-row"><div class="info-label">Greffier</div><div>{{ caseItem.clerk?.full_name }}</div></div>
        </div>
      </div>

      <div class="card">
        <div class="section-title">Documents</div>
        <DataTable :columns="documentColumns" :rows="caseItem.documents || []">
          <template #actions="{ row }">
            <a class="btn btn-light" :href="row.url" target="_blank">Ouvrir</a>
          </template>
        </DataTable>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="card">
        <div class="section-title">Chronologie workflow</div>
        <div class="timeline">
          <div v-for="transition in caseItem.workflow_transitions || []" :key="transition.id" class="timeline-item">
            <strong>{{ transition.to_status_label }}</strong>
            <div>{{ transition.performed_by_name }} — {{ transition.performed_at }}</div>
            <div style="color:#6b7280;">{{ transition.comment }}</div>
          </div>
        </div>
      </div>

      <div class="card stack">
        <div class="section-title">Action rapide</div>
        <div class="form-group">
          <label>Commentaire de transition</label>
          <textarea v-model="comment" class="textarea"></textarea>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import DataTable from '@/components/shared/DataTable.vue';
import { casesApi } from '@/api/repositories';

const props = defineProps({ id: { type: [String, Number], required: true } });
const caseItem = ref(null);
const comment = ref('');

const documentColumns = [
  { key: 'document_type_label', label: 'Type' },
  { key: 'file_name', label: 'Fichier' },
  { key: 'status_label', label: 'État' },
];

async function fetchCase() {
  try {
    const response = await casesApi.get(props.id);
    caseItem.value = response?.data?.data ?? response?.data ?? null;
    console.log('Payload /api/cases/{id}:', caseItem.value);
  } catch (error) {
    console.error('Erreur chargement dossier:', error);
    caseItem.value = {
      id: props.id,
      case_number: 'CS-2026-0012',
      matter: { name: 'Civile' },
      chamber: { name: 'Chambre civile 1' },
      status_label: 'Instruction en cours',
      lead_claimant_name: 'Société X',
      lead_defendant_name: 'M. Y',
      reporting_judge: { full_name: 'Mme Judge A' },
      clerk: { full_name: 'M. Greffier B' },
      nextcloud_folder_url: '#',
      documents: [{ id: 1, document_type_label: 'Rapport', file_name: 'rapport.docx', status_label: 'En cours', url: '#' }],
      workflow_transitions: [{ id: 1, to_status_label: 'Distribué', performed_by_name: 'Premier Président', performed_at: '2026-04-08 10:00', comment: 'Affectation chambre civile 1' }],
    };
  }
}

async function advanceWorkflow() {
  try {
    const res = await casesApi.updateWorkflow(props.id, { comment: comment.value });
    console.log('Workflow OK:', res.data);
    alert('Transition OK');
    await fetchCase();
  } catch (e) {
    console.error('Erreur workflow:', e.response?.data || e);
    alert(JSON.stringify(e.response?.data || e, null, 2));
  }
}

onMounted(fetchCase);
</script>

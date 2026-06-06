<template>
  <div class="stack">
    <PageHeader title="Dossiers" subtitle="Recherche multicritère et suivi de l’état d’avancement">
      <RouterLink class="btn btn-primary" to="/dossiers/nouveau">Nouveau dossier</RouterLink>
    </PageHeader>

    <div class="card">
      <div class="toolbar">
        <input v-model="filters.search" class="input" placeholder="N° dossier, partie, avocat..." style="max-width:260px;" />
        <select v-model="filters.status" class="select" style="max-width:210px;">
          <option value="">Tous les statuts</option>
          <option v-for="status in statuses" :key="status" :value="status">{{ status }}</option>
        </select>
        <select v-model="filters.chamber_id" class="select" style="max-width:240px;">
          <option value="">Toutes les chambres</option>
          <option v-for="chamber in chambers" :key="chamber.id" :value="chamber.id">{{ chamber.name }}</option>
        </select>
        <button class="btn btn-light" @click="fetchCases">Filtrer</button>
      </div>

      <div style="margin: 10px 0; font-size: 14px;">
        Dossiers chargés : {{ rows.length }}
      </div>

      <DataTable :columns="columns" :rows="rows">
        <template #status_label="{ row }">
          <StatusBadge :status="row.status_variant || 'pending'">
            {{ row.status_label }}
          </StatusBadge>
        </template>

        <template #actions="{ row }">
          <RouterLink class="btn btn-secondary" :to="`/dossiers/${row.id}`">Ouvrir</RouterLink>
          <RouterLink class="btn btn-light" :to="`/dossiers/${row.id}/workflow`">Workflow</RouterLink>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import PageHeader from '@/components/shared/PageHeader.vue';
import DataTable from '@/components/shared/DataTable.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { casesApi } from '@/api/repositories';
import { useLookupsStore } from '@/stores/lookups';

const lookups = useLookupsStore();
const chambers = ref([]);
const rows = ref([]);
const filters = reactive({ search: '', status: '', chamber_id: '' });

const statuses = [
  'Dossier reçu',
  'Distribué',
  'Affecté au juge rapporteur',
  'Rapport finalisé',
  'Transmis au parquet',
  'Avis parquet finalisé',
  'Audience fixée',
  'Décision rendue',
  'Clôturé',
];

const columns = [
  { key: 'case_number', label: 'Numéro' },
  { key: 'matter_name', label: 'Matière' },
  { key: 'chamber_name', label: 'Chambre' },
  { key: 'lead_claimant_name', label: 'Demandeur' },
  { key: 'status_label', label: 'Statut' },
  { key: 'actions', label: 'Actions' },
];

function normalizeCasesPayload(payload) {
  const list = Array.isArray(payload)
    ? payload
    : Array.isArray(payload?.data)
      ? payload.data
      : [];

  return list.map((item) => ({
    ...item,
    matter_name: item?.matter?.name ?? '',
    chamber_name: item?.chamber?.name ?? '',
    lead_claimant_name: item?.lead_claimant_name ?? '',
    status_label: item?.status_label ?? '',
    status_variant: item?.status_variant ?? 'pending',
  }));
}

async function fetchCases() {
  try {
    const response = await casesApi.list(filters);
    const payload = response?.data ?? response;
    rows.value = normalizeCasesPayload(payload);
    console.log('Payload /api/cases:', payload);
  } catch (error) {
    console.error('Erreur chargement dossiers:', error);
    rows.value = [];
  }
}

async function fetchChambers() {
  try {
    const response = await lookups.fetch('chambers', { per_page: 100 });
    const payload = response?.data ?? response;
    chambers.value = Array.isArray(payload)
      ? payload
      : Array.isArray(payload?.data)
        ? payload.data
        : [];
  } catch (error) {
    console.error('Erreur chargement chambres:', error);
    chambers.value = [];
  }
}

onMounted(async () => {
  await fetchChambers();
  await fetchCases();
});
</script>
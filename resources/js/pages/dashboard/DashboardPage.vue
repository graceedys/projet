<template>
  <div class="stack">
    <PageHeader
      title="Tableau de bord"
      subtitle="Vue d’ensemble des dossiers, retards, audiences et flux de traitement"
    />

    <div class="grid grid-3">
      <div class="kpi" v-for="item in kpis" :key="item.label">
        <div class="kpi-label">{{ item.label }}</div>
        <div class="kpi-value">{{ item.value }}</div>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="card">
        <div class="section-title">Dossiers en alerte</div>
        <DataTable :columns="alertColumns" :rows="alerts" />
      </div>
      <div class="card">
        <div class="section-title">Audiences à venir</div>
        <DataTable :columns="hearingColumns" :rows="hearings" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import DataTable from '@/components/shared/DataTable.vue';
import { dashboardApi } from '@/api/repositories';

const summary = ref({
  total_cases: 0,
  pending_cases: 0,
  overdue_cases: 0,
  hearings_today: 0,
  alerts: [],
  upcoming_hearings: [],
});

const alertColumns = [
  { key: 'case_number', label: 'Dossier' },
  { key: 'current_stage', label: 'Étape' },
  { key: 'days_overdue', label: 'Jours retard' },
];

const hearingColumns = [
  { key: 'scheduled_at', label: 'Date' },
  { key: 'chamber_name', label: 'Chambre' },
  { key: 'case_number', label: 'Dossier' },
];

const kpis = computed(() => [
  { label: 'Dossiers total', value: summary.value.total_cases },
  { label: 'En cours', value: summary.value.pending_cases },
  { label: 'En retard', value: summary.value.overdue_cases },
  { label: 'Audiences du jour', value: summary.value.hearings_today },
]);

const alerts = computed(() => summary.value.alerts || []);
const hearings = computed(() => summary.value.upcoming_hearings || []);

onMounted(async () => {
  try {
    const response = await dashboardApi.getSummary();
    const payload = response?.data?.data ?? response?.data ?? {};

    console.log('Payload /api/dashboard/summary:', payload);

    summary.value = {
      total_cases: payload.total_cases ?? 0,
      pending_cases: payload.pending_cases ?? 0,
      overdue_cases: payload.overdue_cases ?? 0,
      hearings_today: payload.hearings_today ?? 0,
      alerts: Array.isArray(payload.alerts) ? payload.alerts : [],
      upcoming_hearings: Array.isArray(payload.upcoming_hearings) ? payload.upcoming_hearings : [],
    };
  } catch (error) {
    console.error('Erreur dashboard:', error);
    summary.value = {
      total_cases: 0,
      pending_cases: 0,
      overdue_cases: 0,
      hearings_today: 0,
      alerts: [],
      upcoming_hearings: [],
    };
  }
});
</script>

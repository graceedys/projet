<template>
  <div class="stack">
    <h1>Cockpit Président</h1>

    <div class="grid grid-4">
      <div class="kpi" v-for="item in kpis" :key="item.label">
        <div class="kpi-label">{{ item.label }}</div>
        <div class="kpi-value">{{ item.value }}</div>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="card">
        <h3>Stock par chambre</h3>
        <canvas ref="chambersCanvas"></canvas>
      </div>

      <div class="card">
        <h3>Stock par statut</h3>
        <canvas ref="statusCanvas"></canvas>
      </div>
    </div>

    <div class="card">
      <h3>Répartition par matière</h3>
      <canvas ref="matterCanvas"></canvas>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, nextTick } from 'vue';
import {
  Chart,
  BarController,
  BarElement,
  CategoryScale,
  LinearScale,
  DoughnutController,
  ArcElement,
  Tooltip,
  Legend,
} from 'chart.js';
import { cockpitApi } from '@/api/workflow';

Chart.register(
  BarController,
  BarElement,
  CategoryScale,
  LinearScale,
  DoughnutController,
  ArcElement,
  Tooltip,
  Legend
);

const rawPayload = ref({});
const chambersCanvas = ref(null);
const statusCanvas = ref(null);
const matterCanvas = ref(null);

let chambersChart = null;
let statusChart = null;
let matterChart = null;

const normalized = computed(() => {
  const source = rawPayload.value?.data ?? rawPayload.value ?? {};

  return {
    kpis: {
      active_cases: source.kpis?.active_cases ?? source.active_cases ?? source.total_cases ?? 0,
      new_cases_30d: source.kpis?.new_cases_30d ?? source.new_cases_30d ?? 0,
      closed_cases_30d: source.kpis?.closed_cases_30d ?? source.closed_cases_30d ?? source.closed_cases ?? 0,
      overdue_cases: source.kpis?.overdue_cases ?? source.overdue_cases ?? 0,
    },
    stock_by_chamber: Array.isArray(source.stock_by_chamber) ? source.stock_by_chamber : [],
    stock_by_status: Array.isArray(source.stock_by_status) ? source.stock_by_status : [],
    stock_by_matter: Array.isArray(source.stock_by_matter) ? source.stock_by_matter : [],
  };
});

const kpis = computed(() => [
  { label: 'Dossiers actifs', value: normalized.value.kpis.active_cases },
  { label: 'Nouveaux 30 jours', value: normalized.value.kpis.new_cases_30d },
  { label: 'Clôturés 30 jours', value: normalized.value.kpis.closed_cases_30d },
  { label: 'En retard', value: normalized.value.kpis.overdue_cases },
]);

function destroyCharts() {
  if (chambersChart) chambersChart.destroy();
  if (statusChart) statusChart.destroy();
  if (matterChart) matterChart.destroy();
}

function renderCharts() {
  destroyCharts();

  if (chambersCanvas.value) {
    chambersChart = new Chart(chambersCanvas.value, {
      type: 'bar',
      data: {
        labels: normalized.value.stock_by_chamber.map(i => i.label),
        datasets: [
          {
            label: 'Dossiers',
            data: normalized.value.stock_by_chamber.map(i => i.value),
          },
        ],
      },
    });
  }

  if (statusCanvas.value) {
    statusChart = new Chart(statusCanvas.value, {
      type: 'bar',
      data: {
        labels: normalized.value.stock_by_status.map(i => i.label),
        datasets: [
          {
            label: 'Dossiers',
            data: normalized.value.stock_by_status.map(i => i.value),
          },
        ],
      },
    });
  }

  if (matterCanvas.value) {
    matterChart = new Chart(matterCanvas.value, {
      type: 'doughnut',
      data: {
        labels: normalized.value.stock_by_matter.map(i => i.label),
        datasets: [
          {
            data: normalized.value.stock_by_matter.map(i => i.value),
          },
        ],
      },
    });
  }
}

onMounted(async () => {
  try {
    const response = await cockpitApi.getPresident();
    rawPayload.value = response?.data ?? {};
    console.log('Payload /api/cockpit/president:', rawPayload.value);
    await nextTick();
    renderCharts();
  } catch (error) {
    console.error('Erreur cockpit président:', error);
  }
});
</script>
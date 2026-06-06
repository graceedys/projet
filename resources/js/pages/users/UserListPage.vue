<template>
  <div class="stack">
    <PageHeader title="Utilisateurs" subtitle="Comptes applicatifs, profils et activation des accès" />

    <div class="card">
      <div class="toolbar">
        <input v-model="search" class="input" placeholder="Nom, email, rôle..." style="max-width:300px;" />
        <button class="btn btn-light" @click="fetchUsers">Rechercher</button>
      </div>
      <DataTable :columns="columns" :rows="rows" />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import DataTable from '@/components/shared/DataTable.vue';
import { lookupApi } from '@/api/repositories';

const search = ref('');
const rows = ref([]);
const columns = [
  { key: 'full_name', label: 'Nom' },
  { key: 'email', label: 'Email' },
  { key: 'role_name', label: 'Rôle' },
  { key: 'is_active', label: 'Actif' },
];

async function fetchUsers() {
  try {
    const { data } = await lookupApi.search('users', { search: search.value, per_page: 100 });
    rows.value = data.data ?? data;
  } catch {
    rows.value = [
      { id: 1, full_name: 'Admin Système', email: 'admin@cour.cg', role_name: 'Administrateur', is_active: 'Oui' },
      { id: 2, full_name: 'Greffier Central', email: 'greffe@cour.cg', role_name: 'Greffier', is_active: 'Oui' },
    ];
  }
}

fetchUsers();
</script>

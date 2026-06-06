<template>
  <div class="stack">
    <PageHeader :title="config.title" :subtitle="config.subtitle">
      <button class="btn btn-primary" @click="openCreate">Ajouter</button>
    </PageHeader>

    <div class="card">
      <div class="toolbar">
        <input v-model="search" class="input" placeholder="Recherche..." style="max-width:280px;" />
        <button class="btn btn-light" @click="fetchItems">Actualiser</button>
      </div>
      <DataTable :columns="config.columns" :rows="rows">
        <template #actions="{ row }">
          <div style="display:flex; gap:8px;">
            <button class="btn btn-secondary" @click="openEdit(row)">Modifier</button>
            <button class="btn btn-danger" @click="remove(row)">Supprimer</button>
          </div>
        </template>
      </DataTable>
    </div>

    <ReferenceFormModal
      v-if="showForm"
      :title="editing ? 'Modifier' : 'Ajouter'"
      :fields="config.fields"
      :model="current"
      @cancel="closeForm"
      @save="save"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import DataTable from '@/components/shared/DataTable.vue';
import ReferenceFormModal from '@/components/forms/ReferenceFormModal.vue';
import { lookupApi } from '@/api/repositories';
import { referenceConfig } from './referenceConfig';

const props = defineProps({ resource: { type: String, required: true } });
const config = computed(() => referenceConfig[props.resource] ?? referenceConfig.matieres);
const rows = ref([]);
const search = ref('');
const showForm = ref(false);
const editing = ref(false);
const current = ref({});

async function fetchItems() {
  try {
    const { data } = await lookupApi.search(config.value.api, { search: search.value, per_page: 100 });
    rows.value = data.data ?? data;
  } catch {
    rows.value = [];
  }
}

function openCreate() {
  editing.value = false;
  current.value = {};
  showForm.value = true;
}

function openEdit(row) {
  editing.value = true;
  current.value = { ...row };
  showForm.value = true;
}

function closeForm() {
  showForm.value = false;
}

async function save(payload) {
  if (editing.value) {
    await lookupApi.update(config.value.api, current.value.id, payload);
  } else {
    await lookupApi.create(config.value.api, payload);
  }
  closeForm();
  await fetchItems();
}

async function remove(row) {
  await lookupApi.remove(config.value.api, row.id);
  await fetchItems();
}

watch(() => props.resource, fetchItems, { immediate: true });
onMounted(fetchItems);
</script>

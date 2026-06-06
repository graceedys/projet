<template>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th v-for="column in columns" :key="column.key">{{ column.label }}</th>
          <th v-if="$slots.actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="!rows.length">
          <td :colspan="columns.length + ($slots.actions ? 1 : 0)">
            <div class="empty-state">Aucune donnée disponible.</div>
          </td>
        </tr>
        <tr v-for="row in rows" :key="row.id ?? row.uuid">
          <td v-for="column in columns" :key="column.key">
            <slot :name="column.key" :row="row">
              {{ resolve(row, column.key) }}
            </slot>
          </td>
          <td v-if="$slots.actions">
            <slot name="actions" :row="row" />
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
defineProps({
  columns: { type: Array, required: true },
  rows: { type: Array, required: true },
});

function resolve(row, key) {
  return key.split('.').reduce((acc, part) => acc?.[part], row) ?? '-';
}
</script>

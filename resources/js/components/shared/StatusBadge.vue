<template>
  <span class="badge" :class="variant">{{ label }}</span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  status: { type: String, default: '' },
});

const map = {
  overdue: { label: 'En retard', variant: 'danger' },
  pending: { label: 'En cours', variant: 'warning' },
  closed: { label: 'Clôturé', variant: '' },
};

const label = computed(() => map[props.status]?.label ?? props.status ?? '-');
const variant = computed(() => map[props.status]?.variant ?? '');
</script>

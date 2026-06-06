<template>
  <div class="search-select">
    <input
      :value="displayLabel"
      class="input"
      :placeholder="placeholder"
      @focus="open = true"
      @input="onInput"
    />
    <div v-if="open" class="search-select-results">
      <div
        v-for="item in filteredItems"
        :key="item[idKey]"
        class="search-option"
        @mousedown.prevent="select(item)"
      >
        <div>{{ item[labelKey] }}</div>
        <small v-if="descriptionKey && item[descriptionKey]" style="color:#6b7280;">{{ item[descriptionKey] }}</small>
      </div>
      <div v-if="!filteredItems.length" class="search-option">Aucun résultat</div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
  modelValue: { type: [Number, String, Object, null], default: null },
  items: { type: Array, default: () => [] },
  idKey: { type: String, default: 'id' },
  labelKey: { type: String, default: 'name' },
  descriptionKey: { type: String, default: '' },
  placeholder: { type: String, default: 'Sélectionner...' },
});

const emit = defineEmits(['update:modelValue', 'search']);
const open = ref(false);
const term = ref('');

const displayLabel = computed(() => {
  if (typeof props.modelValue === 'object' && props.modelValue) return props.modelValue[props.labelKey];
  const matched = props.items.find((item) => item[props.idKey] === props.modelValue);
  return matched?.[props.labelKey] ?? term.value;
});

const filteredItems = computed(() => {
  const q = term.value.toLowerCase().trim();
  if (!q) return props.items;
  return props.items.filter((item) => String(item[props.labelKey]).toLowerCase().includes(q));
});

watch(() => props.modelValue, () => {
  if (!props.modelValue) term.value = '';
});

function onInput(event) {
  term.value = event.target.value;
  emit('search', term.value);
  open.value = true;
}

function select(item) {
  emit('update:modelValue', item[props.idKey]);
  term.value = item[props.labelKey];
  open.value = false;
}
</script>

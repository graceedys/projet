import { defineStore } from 'pinia';
import { lookupApi } from '@/api/repositories';

export const useLookupsStore = defineStore('lookups', {
  state: () => ({
    cache: {},
  }),
  actions: {
    async fetch(resource, params = {}) {
      const key = `${resource}:${JSON.stringify(params)}`;
      if (!this.cache[key]) {
        const { data } = await lookupApi.search(resource, params);
        this.cache[key] = data.data ?? data;
      }
      return this.cache[key];
    },
    clear(resourcePrefix = '') {
      Object.keys(this.cache).forEach((key) => {
        if (!resourcePrefix || key.startsWith(resourcePrefix)) {
          delete this.cache[key];
        }
      });
    },
  },
});

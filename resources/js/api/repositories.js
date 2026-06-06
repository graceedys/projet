import http from './http';

export const dashboardApi = {
  getSummary: () => http.get('/dashboard/summary'),
};

export const casesApi = {
  list: (params = {}) => http.get('/cases', { params }),
  get: (id) => http.get(`/cases/${id}`),
  create: (payload) => http.post('/cases', payload),
  updateWorkflow: (id, payload) => http.post(`/cases/${id}/workflow`, payload),
};

export const lookupApi = {
  search: (resource, params = {}) => http.get(`/${resource}`, { params }),
  create: (resource, payload) => http.post(`/${resource}`, payload),
  update: (resource, id, payload) => http.put(`/${resource}/${id}`, payload),
  remove: (resource, id) => http.delete(`/${resource}/${id}`),
};

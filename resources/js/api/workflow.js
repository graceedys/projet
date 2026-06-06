import http from './http';

export const workflowApi = {
  getFormState: (id) => http.get(`/cases/${id}/form-state`),
  updateReception: (id, payload) => http.put(`/cases/${id}/step/reception`, payload),
  updateDistribution: (id, payload) => http.put(`/cases/${id}/step/distribution`, payload),
  updateInstruction: (id, payload) => http.put(`/cases/${id}/step/instruction`, payload),
  updateProsecution: (id, payload) => http.put(`/cases/${id}/step/prosecution`, payload),
  updateJudgment: (id, payload) => http.put(`/cases/${id}/step/judgment`, payload),
  transition: (id, payload = {}) => http.post(`/cases/${id}/transition`, payload),
};

export const cockpitApi = {
  getPresident: () => http.get('/cockpit/president'),
};

export const nextcloudWorkflowApi = {
  reprovision: (id) => http.post(`/cases/${id}/nextcloud/reprovision`),
  syncMetadata: (id) => http.post(`/cases/${id}/nextcloud/sync-metadata`),
};

import { createRouter, createWebHistory } from 'vue-router';
import DashboardPage from '@/pages/dashboard/DashboardPage.vue';
import CasesListPage from '@/pages/cases/CasesListPage.vue';
import CaseCreatePage from '@/pages/cases/CaseCreatePage.vue';
import CaseDetailPage from '@/pages/cases/CaseDetailPage.vue';
import ReferenceListPage from '@/pages/references/ReferenceListPage.vue';
import UserListPage from '@/pages/users/UserListPage.vue';

const routes = [
  { path: '/', component: DashboardPage },
  { path: '/dossiers', component: CasesListPage },
  { path: '/dossiers/nouveau', component: CaseCreatePage },

  {
    path: '/dossiers/:id/workflow',
    name: 'case-workflow',
    component: () => import('@/pages/cases/CaseWorkflowPage.vue'),
    props: true,
  },

  { path: '/dossiers/:id', component: CaseDetailPage, props: true },

  {
    path: '/referentiels/:resource',
    component: ReferenceListPage,
    props: true,
  },

  { path: '/utilisateurs', component: UserListPage },

  {
    path: '/cockpit/president',
    name: 'president-cockpit',
    component: () => import('@/pages/dashboard/PresidentCockpitPage.vue'),
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

export default router;
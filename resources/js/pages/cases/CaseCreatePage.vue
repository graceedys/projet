<template>
  <div class="stack">
    <PageHeader title="Nouveau dossier" subtitle="Formulaire guidé avec sélection des référentiels pour limiter la saisie libre" />

    <div class="card stack">
      <div class="section-title">Informations générales</div>
      <div class="form-grid">
        <div class="form-group">
          <label>Type de procédure</label>
          <SearchSelect v-model="form.procedure_type_id" :items="procedureTypes" label-key="name" @search="loadProcedureTypes" />
        </div>
        <div class="form-group">
          <label>Matière</label>
          <SearchSelect v-model="form.legal_matter_id" :items="matters" label-key="name" @search="loadMatters" />
        </div>
        <div class="form-group">
          <label>Chambre</label>
          <SearchSelect v-model="form.chamber_id" :items="chambers" label-key="name" @search="loadChambers" />
        </div>
        <div class="form-group">
          <label>Date de dépôt</label>
          <input v-model="form.filed_at" class="input" type="datetime-local" />
        </div>
        <div class="form-group" style="grid-column: 1 / -1;">
          <label>Objet du recours</label>
          <textarea v-model="form.subject" class="textarea"></textarea>
        </div>
        <div class="form-group" style="grid-column: 1 / -1;">
          <label>Décision attaquée et juridiction d’origine</label>
          <textarea v-model="form.origin_decision_summary" class="textarea"></textarea>
        </div>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="card stack">
        <div class="section-title">Partie demanderesse</div>
        <div class="form-group">
          <label>Demandeur principal</label>
          <SearchSelect v-model="form.claimant_person_id" :items="claimants" label-key="full_name" description-key="address" @search="loadClaimants" />
        </div>
        <div class="form-group">
          <label>Avocat du demandeur</label>
          <SearchSelect v-model="form.claimant_lawyer_id" :items="lawyers" label-key="full_name" description-key="email" @search="loadLawyers" />
        </div>
      </div>

      <div class="card stack">
        <div class="section-title">Partie défenderesse</div>
        <div class="form-group">
          <label>Défendeur principal</label>
          <SearchSelect v-model="form.defendant_person_id" :items="defendants" label-key="full_name" description-key="address" @search="loadDefendants" />
        </div>
        <div class="form-group">
          <label>Avocat du défendeur</label>
          <SearchSelect v-model="form.defendant_lawyer_id" :items="lawyers" label-key="full_name" description-key="email" @search="loadLawyers" />
        </div>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="card stack">
        <div class="section-title">Attribution initiale</div>
        <div class="form-group">
          <label>Greffier en charge</label>
          <SearchSelect v-model="form.clerk_user_id" :items="clerks" label-key="full_name" description-key="email" @search="loadClerks" />
        </div>
        <div class="form-group">
          <label>Juge rapporteur</label>
          <SearchSelect v-model="form.reporting_judge_id" :items="judges" label-key="full_name" description-key="current_chamber_name" @search="loadJudges" />
        </div>
      </div>

      <div class="card stack">
        <div class="section-title">Options</div>
        <div class="form-group">
          <label>Délai cible de jugement (mois)</label>
          <input v-model="form.target_judgment_months" class="input" type="number" min="1" />
        </div>
        <div class="form-group">
          <label>Niveau de priorité</label>
          <select v-model="form.priority" class="select">
            <option value="normale">Normale</option>
            <option value="haute">Haute</option>
            <option value="urgente">Urgente</option>
          </select>
        </div>
      </div>
    </div>

    <div style="display:flex; justify-content:flex-end; gap:10px;">
      <RouterLink class="btn btn-light" to="/dossiers">Annuler</RouterLink>
      <button class="btn btn-primary" @click="saveCase">Créer le dossier</button>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import PageHeader from '@/components/shared/PageHeader.vue';
import SearchSelect from '@/components/forms/SearchSelect.vue';
import { casesApi } from '@/api/repositories';
import { useLookupsStore } from '@/stores/lookups';

const router = useRouter();
const lookups = useLookupsStore();

const form = reactive({
  procedure_type_id: null,
  legal_matter_id: null,
  chamber_id: null,
  filed_at: '',
  subject: '',
  origin_decision_summary: '',
  claimant_person_id: null,
  claimant_lawyer_id: null,
  defendant_person_id: null,
  defendant_lawyer_id: null,
  clerk_user_id: null,
  reporting_judge_id: null,
  target_judgment_months: 6,
  priority: 'normale',
});

const procedureTypes = ref([]);
const matters = ref([]);
const chambers = ref([]);
const claimants = ref([]);
const defendants = ref([]);
const lawyers = ref([]);
const clerks = ref([]);
const judges = ref([]);

const load = async (resource, target, search = '') => {
  try {
    target.value = await lookups.fetch(resource, { search, per_page: 30 });
  } catch {
    target.value = [];
  }
};

const loadProcedureTypes = (search = '') => load('procedure-types', procedureTypes, search);
const loadMatters = (search = '') => load('legal-matters', matters, search);
const loadChambers = (search = '') => load('chambers', chambers, search);
const loadClaimants = (search = '') => load('claimants', claimants, search);
const loadDefendants = (search = '') => load('defendants', defendants, search);
const loadLawyers = (search = '') => load('lawyers', lawyers, search);
const loadClerks = (search = '') => load('clerks', clerks, search);
const loadJudges = (search = '') => load('judges', judges, search);

async function saveCase() {
  const { data } = await casesApi.create(form);
  router.push(`/dossiers/${data.id}`);
}

onMounted(async () => {
  await Promise.all([
    loadProcedureTypes(), loadMatters(), loadChambers(), loadClaimants(), loadDefendants(), loadLawyers(), loadClerks(), loadJudges(),
  ]);
});
</script>

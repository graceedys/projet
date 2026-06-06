<template>
  <aside class="sidebar">
    <div class="brand">Cour suprême</div>

    <div class="nav-group">
      <div class="nav-title">Pilotage</div>
      <RouterLink class="nav-link" to="/">Tableau de bord</RouterLink>
      <RouterLink class="nav-link" to="/cockpit/president">Cockpit Président</RouterLink>
      <RouterLink class="nav-link" to="/dossiers">Dossiers</RouterLink>
      <RouterLink class="nav-link" to="/dossiers/nouveau">Nouveau dossier</RouterLink>
      <RouterLink class="nav-link" to="/dashboard">Dashboard</RouterLink>
      <RouterLink class="nav-link" to="/court-cases">Workflow</RouterLink>
    </div>

    <div class="nav-group">
      <div class="nav-title">Référentiels</div>
      <RouterLink class="nav-link" to="/referentiels/greffiers">Greffiers</RouterLink>
      <RouterLink class="nav-link" to="/referentiels/juges">Juges</RouterLink>
      <RouterLink class="nav-link" to="/referentiels/demandeurs">Demandeurs</RouterLink>
      <RouterLink class="nav-link" to="/referentiels/defendeurs">Défendeurs</RouterLink>
      <RouterLink class="nav-link" to="/referentiels/matieres">Matières</RouterLink>
      <RouterLink class="nav-link" to="/referentiels/chambres">Chambres</RouterLink>
      <RouterLink class="nav-link" to="/referentiels/types-procedure">Types de procédure</RouterLink>
    </div>

    <div class="nav-group">
      <div class="nav-title">Administration</div>
      <RouterLink class="nav-link" to="/utilisateurs">Utilisateurs</RouterLink>
    </div>
  </aside>
</template>

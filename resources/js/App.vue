<template>
  <div class="layout">
    <AppSidebar />
    <main class="main">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import AppSidebar from '@/components/layout/AppSidebar.vue';
</script>

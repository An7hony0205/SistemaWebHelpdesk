<script setup>
import { computed } from 'vue';
import { useAuthStore } from '../stores/auth';

import SupportTicketsView from './SupportTicketsView.vue';
import UserTicketsView from './UserTicketsView.vue';

const authStore = useAuthStore();

// Determinamos si el usuario es de soporte o administrador
const isSupportOrAdmin = computed(() => {
  const roles = authStore.user?.roles?.map(r => r.name) || [];
  return roles.includes('Soporte') || roles.includes('Admin');
});
</script>

<template>
  <!-- Renderizado condicional basado en el rol -->
  <SupportTicketsView v-if="isSupportOrAdmin" />
  <UserTicketsView v-else />
</template>

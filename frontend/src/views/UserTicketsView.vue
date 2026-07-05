<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';

import HdCard from '../components/ui/HdCard.vue';
import HdTable from '../components/ui/HdTable.vue';
import HdBadge from '../components/ui/HdBadge.vue';
import HdButton from '../components/ui/HdButton.vue';

const tickets = ref([]);
const loading = ref(true);
const router = useRouter();

const fetchTickets = async () => {
  loading.value = true;
  try {
    const response = await api.get('/tickets');
    tickets.value = response.data;
  } catch (error) {
    console.error('Error fetching tickets:', error);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  fetchTickets();
});

const goToTicket = (id) => {
  router.push(`/tickets/${id}`);
};

const tableColumns = [
  { key: 'id', label: 'Nro. Ticket' },
  { key: 'category', label: 'Categoría' },
  { key: 'title', label: 'Título' },
  { key: 'status', label: 'Estado' },
  { key: 'created_at', label: 'Fecha Creación' },
  { key: 'assigned_at', label: 'Fecha Asignación' },
  { key: 'closed_at', label: 'Fecha Cierre' },
  { key: 'support', label: 'Soporte' },
  { key: 'actions', label: '' } // para el botón ver
];

// Función helper para formatear fechas
const formatDate = (dateString) => {
  if (!dateString) return null;
  const date = new Date(dateString);
  return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};
</script>

<template>
  <HdCard :no-padding="true">
    <template #header>
      <div class="flex justify-between items-center">
        <h3 class="text-lg font-medium text-content">
          Mis Solicitudes
        </h3>
      </div>
    </template>
    
    <div
      v-if="loading"
      class="p-6 text-center text-muted font-body"
    >
      Cargando historial de tickets...
    </div>
    
    <div
      v-else-if="tickets.length === 0"
      class="p-6 text-center text-muted font-body"
    >
      No has creado ningún ticket todavía.
    </div>

    <!-- Table View de Solo Lectura -->
    <HdTable 
      v-else 
      :columns="tableColumns" 
      :items="tickets"
    >
      <!-- ID -->
      <template #cell(id)="{ item }">
        <span class="font-semibold text-content">{{ item.id }}</span>
      </template>

      <!-- Categoría -->
      <template #cell(category)="{ item }">
        <span class="text-muted">{{ item.category?.name || 'General' }}</span>
      </template>

      <!-- Título -->
      <template #cell(title)="{ item }">
        <span class="font-medium text-content">{{ item.title }}</span>
      </template>

      <!-- Estado -->
      <template #cell(status)="{ item }">
        <HdBadge :variant="item.status === 'Abierto' ? 'success' : (item.status === 'Cerrado' || item.status === 'Resuelto' ? 'danger' : 'neutral')">
          <span class="flex items-center space-x-1">
            <span v-if="item.status === 'Abierto'" class="text-xs">🟢</span>
            <span v-else-if="item.status === 'Cerrado' || item.status === 'Resuelto'" class="text-xs">🔴</span>
            <span v-else class="text-xs">🟡</span>
            <span>{{ item.status }}</span>
          </span>
        </HdBadge>
      </template>

      <!-- Fecha Creación -->
      <template #cell(created_at)="{ item }">
        <span class="text-sm text-muted">{{ formatDate(item.created_at) }}</span>
      </template>

      <!-- Fecha Asignación -->
      <template #cell(assigned_at)="{ item }">
        <span v-if="item.assigned_to" class="text-sm text-muted">
          {{ formatDate(item.updated_at) }} <!-- Estimado -->
        </span>
        <HdBadge v-else variant="neutral" class="text-xs text-muted">
          Sin Asignar
        </HdBadge>
      </template>

      <!-- Fecha Cierre -->
      <template #cell(closed_at)="{ item }">
        <span v-if="item.status === 'Cerrado' || item.status === 'Resuelto'" class="text-sm text-muted">
          {{ formatDate(item.updated_at) }} <!-- Estimado -->
        </span>
        <HdBadge v-else variant="neutral" class="text-xs text-muted">
          Sin Cerrar
        </HdBadge>
      </template>

      <!-- Soporte (Asignado a) -->
      <template #cell(support)="{ item }">
        <HdBadge v-if="item.assigned_to" variant="success" class="text-xs">
          {{ item.assigned_user?.name || 'Soporte' }}
        </HdBadge>
        <HdBadge v-else variant="warning" class="text-xs">
          Sin Asignar
        </HdBadge>
      </template>

      <!-- Acciones -->
      <template #cell(actions)="{ item }">
        <div class="flex justify-end">
          <HdButton 
            variant="primary" 
            size="sm" 
            @click="goToTicket(item.id)"
            class="flex items-center space-x-1"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span>Ver Ticket</span>
          </HdButton>
        </div>
      </template>
    </HdTable>
  </HdCard>
</template>

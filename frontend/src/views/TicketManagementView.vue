<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';
import TicketDataTable from '../components/tickets/TicketDataTable.vue';
import HdButton from '../components/ui/HdButton.vue';

const router = useRouter();
const tickets = ref([]);
const categories = ref([]);
const loading = ref(true);

const loadAll = async () => {
  loading.value = true;
  try {
    const [tRes, cRes] = await Promise.all([
      api.get('/tickets'),
      api.get('/categories'),
    ]);
    tickets.value = tRes.data;
    categories.value = cRes.data;
  } catch (error) {
    console.error('Error loading ticket management:', error);
  } finally {
    loading.value = false;
  }
};

onMounted(loadAll);
</script>

<template>
  <div class="space-y-4 font-body">
    <div class="flex flex-wrap justify-between items-center gap-3">
      <h2 class="text-2xl font-bold font-brand text-content">
        Gestión de Tickets
      </h2>
      <HdButton
        variant="secondary"
        size="sm"
        @click="loadAll"
      >
        Actualizar
      </HdButton>
    </div>

    <TicketDataTable
      title="Bandeja de Gestión de Tickets"
      :tickets="tickets"
      :categories="categories"
      :loading="loading"
      :show-new-button="false"
      @view-ticket="(id) => router.push(`/tickets/${id}`)"
    />
  </div>
</template>

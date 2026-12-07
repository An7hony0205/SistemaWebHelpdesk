<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import api from '../services/api';
import KpiCard from '../components/dashboard/KpiCard.vue';
import KpiDoughnutChart from '../components/dashboard/KpiDoughnutChart.vue';
import HdButton from '../components/ui/HdButton.vue';

const layout = ref([]);
const metrics = ref({});
const loadingLayout = ref(true);
const loadingMetrics = ref(true);
let refreshInterval = null;

const fetchLayout = async () => {
  try {
    const response = await api.get('/dashboard/layout');
    layout.value = response.data.widgets_layout || [];
  } catch (error) {
    console.error('Error fetching dashboard layout:', error);
  } finally {
    loadingLayout.value = false;
  }
};

const fetchMetrics = async () => {
  if (layout.value.length === 0) return;
  
  loadingMetrics.value = true;
  try {
    const widgetIds = layout.value.map(w => w.id);
    const response = await api.post('/dashboard/metrics', {
      widgets: widgetIds,
      period: 'month'
    });
    metrics.value = response.data;
  } catch (error) {
    console.error('Error fetching dashboard metrics:', error);
  } finally {
    loadingMetrics.value = false;
  }
};

onMounted(async () => {
  await fetchLayout();
  await fetchMetrics();
  
  // Polling cada 3 minutos (180000 ms)
  refreshInterval = setInterval(fetchMetrics, 180000);
});

onUnmounted(() => {
  if (refreshInterval) clearInterval(refreshInterval);
});
</script>

<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h2 class="text-2xl font-bold font-brand text-content">
        Dashboard Ejecutivo
      </h2>
      <div class="flex space-x-2">
        <HdButton
          variant="secondary"
          size="sm"
          @click="fetchMetrics"
        >
          <svg
            v-if="loadingMetrics"
            class="animate-spin -ml-1 mr-2 h-4 w-4"
            fill="none"
            viewBox="0 0 24 24"
          ><circle
            class="opacity-25"
            cx="12"
            cy="12"
            r="10"
            stroke="currentColor"
            stroke-width="4"
          /><path
            class="opacity-75"
            fill="currentColor"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
          /></svg>
          <svg
            v-else
            class="-ml-1 mr-2 h-4 w-4"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
          ><path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
          /></svg>
          {{ loadingMetrics ? 'Actualizando...' : 'Actualizar' }}
        </HdButton>
      </div>
    </div>

    <div
      v-if="loadingLayout"
      class="flex justify-center py-12"
    >
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary" />
    </div>

    <div
      v-else
      class="space-y-6"
    >
      <!-- Tarjetas KPI estilo clásico StartUI -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-[#46c35f] text-white rounded-md p-5 shadow-base flex flex-col items-center justify-center">
          <div class="text-4xl font-bold font-brand">
            {{ loadingMetrics ? '...' : (metrics['tickets_count']?.total ?? 0) }}
          </div>
          <div class="text-sm font-medium mt-1 opacity-90">
            Total de Tickets
          </div>
        </div>

        <div class="bg-[#f29824] text-white rounded-md p-5 shadow-base flex flex-col items-center justify-center">
          <div class="text-4xl font-bold font-brand">
            {{ loadingMetrics ? '...' : (metrics['tickets_count']?.open ?? 0) }}
          </div>
          <div class="text-sm font-medium mt-1 opacity-90">
            Tickets Abiertos
          </div>
        </div>

        <div class="bg-[#fa424a] text-white rounded-md p-5 shadow-base flex flex-col items-center justify-center">
          <div class="text-4xl font-bold font-brand">
            {{ loadingMetrics ? '...' : (metrics['tickets_count']?.closed ?? 0) }}
          </div>
          <div class="text-sm font-medium mt-1 opacity-90">
            Tickets Cerrados
          </div>
        </div>

        <div class="bg-[#ac6bec] text-white rounded-md p-5 shadow-base flex flex-col items-center justify-center">
          <div class="text-4xl font-bold font-brand">
            {{ loadingMetrics ? '...' : ((metrics['sla_compliance']?.compliance_rate ?? 100) + '%') }}
          </div>
          <div class="text-sm font-medium mt-1 opacity-90">
            Cumplimiento SLA
          </div>
        </div>
      </div>

      <!-- Gráfica de Distribución -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <KpiDoughnutChart
          title="Estadísticas de Tickets por Estado"
          :labels="metrics['tickets_by_status']?.labels || []"
          :data="metrics['tickets_by_status']?.data || []"
          :loading="loadingMetrics"
          :error="metrics['tickets_by_status']?.error"
        />
        <KpiCard
          title="Tickets Pendientes / En Progreso"
          :value="metrics['tickets_count']?.pending || 0"
          :subtitle="metrics['sla_compliance'] ? `SLA incumplidos: ${metrics['sla_compliance'].breached}` : ''"
          :loading="loadingMetrics"
          :error="metrics['tickets_count']?.error"
        />
      </div>
    </div>
  </div>
</template>

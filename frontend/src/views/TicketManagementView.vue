<script setup>
// Vista para "Gestión de Tickets" exclusiva para Soporte/Agentes
</script>

<template>
  <div class="space-y-6 font-body">
    <div class="flex justify-between items-center">
      <h2 class="text-2xl font-bold font-brand text-content">
        Gestión de Tickets
      </h2>
    </div>

    <div class="bg-surface p-10 rounded-lg shadow-sm border border-subtle text-center">
      <svg
        class="w-16 h-16 mx-auto text-muted mb-4"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="1.5"
          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
        />
      </svg>
      <h3 class="text-lg font-semibold font-brand text-content mb-2">
        Módulo de Gestión Avanzada
      </h3>
      <p class="text-muted max-w-md mx-auto">
        Desde esta interfaz podrás responder a los tickets, cambiar su estado (Abierto, Pendiente, Resuelto) y realizar asignaciones masivas.
      </p>
    </div>
  </div>
</template>

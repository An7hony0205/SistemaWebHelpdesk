<script setup>
import { useAuthStore } from '../../stores/auth';
import { useRouter } from 'vue-router';
import { onMounted, onUnmounted, computed, ref } from 'vue';
import api from '../../services/api';
import HdButton from '../../components/ui/HdButton.vue';

const authStore = useAuthStore();
const router = useRouter();
const mobileMenuOpen = ref(false);
const alertsOpen = ref(false);
const alerts = ref({ unread_count: 0, items: [] });
let alertsInterval = null;

const fetchAlerts = async () => {
  try {
    const res = await api.get('/tickets-alerts');
    alerts.value = res.data;
  } catch (error) {
    // silencioso si no hay sesión
  }
};

const openAlert = async (item) => {
  alertsOpen.value = false;
  try {
    await api.post(`/tickets/${item.ticket_id}/read`);
    await fetchAlerts();
  } catch (e) {}
  router.push(`/tickets/${item.ticket_id}`);
};

onMounted(() => {
  authStore.fetchUser();
  fetchAlerts();
  alertsInterval = setInterval(fetchAlerts, 15000);
});

onUnmounted(() => {
  if (alertsInterval) clearInterval(alertsInterval);
});

const handleLogout = () => {
  authStore.logout();
  router.push({ name: 'Login' });
};

const userRoles = computed(() => {
  return authStore.user?.roles?.map(r => r.name) || [];
});

const primaryRole = computed(() => userRoles.value[0] || 'Usuario');

const userInitials = computed(() => {
  const name = authStore.user?.name || 'U';
  return name.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase();
});

const roleBadgeColor = computed(() => {
  if (userRoles.value.includes('Admin')) return 'bg-danger/15 text-danger';
  if (userRoles.value.includes('Soporte')) return 'bg-primary/15 text-primary';
  return 'bg-success/15 text-success';
});

const navSections = computed(() => {
  const sections = [
    {
      label: null,
      items: [
        {
          to: { name: 'Dashboard' },
          label: 'Inicio',
          icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
          roles: ['Admin', 'Soporte', 'Usuario Final'],
        },
        {
          to: { name: 'Tickets' },
          label: 'Consultar Ticket',
          icon: 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z',
          roles: ['Admin', 'Soporte', 'Usuario Final'],
        },
        {
          to: { name: 'TicketManagement' },
          label: 'Gestión de Tickets',
          icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
          roles: ['Admin', 'Soporte'],
        },
        {
          to: { name: 'Macros' },
          label: 'Macros',
          icon: 'M13 10V3L4 14h7v7l9-11h-7z',
          roles: ['Admin', 'Soporte'],
        },
      ],
    },
    {
      label: 'Administración',
      items: [
        {
          to: { name: 'AdminUsers' },
          label: 'Mantenimiento Usuario',
          icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
          roles: ['Admin'],
        },
        {
          to: { name: 'AdminCategories' },
          label: 'Categorías',
          icon: 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
          roles: ['Admin'],
        },
      ],
    },
    {
      label: null,
      items: [
        {
          to: { name: 'Preferences' },
          label: 'Mis Preferencias',
          icon: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
          roles: ['Admin', 'Soporte', 'Usuario Final'],
        },
      ],
    },
  ];

  return sections
    .map(section => ({
      ...section,
      items: section.items.filter(item =>
        item.roles.some(role => userRoles.value.includes(role))
      ),
    }))
    .filter(section => section.items.length > 0);
});
</script>

<template>
  <div class="min-h-screen bg-background flex font-body">
    <!-- Mobile overlay -->
    <div
      v-if="mobileMenuOpen"
      class="fixed inset-0 bg-black/40 z-30 md:hidden"
      @click="mobileMenuOpen = false"
    />

    <!-- Sidebar clásico StartUI -->
    <aside
      :class="[
        'fixed md:static inset-y-0 left-0 z-40 w-64 bg-surface border-r border-subtle flex flex-col transform transition-transform duration-200',
        mobileMenuOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'
      ]"
    >
      <div class="h-16 flex items-center justify-between px-5 border-b border-subtle bg-primary text-white">
        <div class="flex items-center space-x-2.5">
          <svg
            class="w-6 h-6"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"
            />
          </svg>
          <span class="text-lg font-bold font-brand tracking-tight">HelpDesk</span>
        </div>
        <button
          class="md:hidden text-white/80 hover:text-white"
          @click="mobileMenuOpen = false"
        >
          &times;
        </button>
      </div>

      <nav class="flex-1 p-3 space-y-1 font-brand overflow-y-auto">
        <template
          v-for="(section, sIdx) in navSections"
          :key="sIdx"
        >
          <div
            v-if="section.label"
            class="pt-4 pb-1.5 px-3"
          >
            <span class="text-[11px] font-bold text-muted uppercase tracking-wider">{{ section.label }}</span>
          </div>

          <router-link
            v-for="item in section.items"
            :key="item.label"
            :to="item.to"
            class="flex items-center px-3 py-2.5 text-sm text-content/80 rounded-md hover:bg-primary/10 hover:text-primary transition-colors border-l-3 border-transparent"
            active-class="!bg-primary/10 !text-primary font-semibold !border-primary"
            @click="mobileMenuOpen = false"
          >
            <svg
              class="w-5 h-5 mr-3 shrink-0"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="1.8"
                :d="item.icon"
              />
            </svg>
            {{ item.label }}
          </router-link>
        </template>
      </nav>

      <!-- Footer usuario en sidebar -->
      <div class="p-3 border-t border-subtle bg-surface-elevated">
        <div class="flex items-center space-x-3">
          <div class="w-9 h-9 rounded-full bg-primary text-white flex items-center justify-center text-xs font-bold shrink-0">
            {{ userInitials }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold text-content truncate">
              {{ authStore.user?.name || 'Usuario' }}
            </p>
            <span :class="['inline-block text-[10px] px-1.5 py-0.5 rounded font-semibold mt-0.5', roleBadgeColor]">
              {{ primaryRole }}
            </span>
          </div>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Topbar -->
      <header class="h-16 bg-surface border-b border-subtle flex items-center justify-between px-4 md:px-6 sticky top-0 z-20">
        <div class="flex items-center space-x-3">
          <button
            type="button"
            class="md:hidden p-2 rounded-md text-content hover:bg-surface-elevated"
            @click="mobileMenuOpen = true"
          >
            <svg
              class="w-6 h-6"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M4 6h16M4 12h16M4 18h16"
              />
            </svg>
          </button>
          <h1 class="text-lg md:text-xl font-semibold font-brand text-content truncate">
            {{ $route.meta.title || $route.name }}
          </h1>
        </div>
        <div class="flex items-center space-x-3 relative">
          <!-- Campana de Notificaciones -->
          <div class="relative">
            <button
              type="button"
              class="relative p-2 rounded-full text-muted hover:bg-surface-elevated hover:text-primary transition-colors"
              title="Notificaciones"
              @click="alertsOpen = !alertsOpen"
            >
              <svg
                class="w-5 h-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                />
              </svg>
              <span
                v-if="alerts.unread_count > 0"
                class="absolute -top-0.5 -right-0.5 bg-danger text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1"
              >
                {{ alerts.unread_count }}
              </span>
            </button>

            <div
              v-if="alertsOpen"
              class="absolute right-0 mt-2 w-80 bg-surface rounded-md shadow-modal border border-subtle z-50 overflow-hidden"
            >
              <div class="px-4 py-2.5 border-b border-subtle flex justify-between items-center bg-surface-elevated">
                <span class="text-xs font-bold uppercase text-muted">Notificaciones</span>
                <span class="text-xs text-primary font-semibold">{{ alerts.unread_count }} sin leer</span>
              </div>
              <div
                v-if="alerts.items.length === 0"
                class="p-4 text-center text-xs text-muted"
              >
                No tienes notificaciones pendientes.
              </div>
              <div
                v-else
                class="max-h-72 overflow-y-auto divide-y divide-subtle"
              >
                <button
                  v-for="item in alerts.items"
                  :key="item.ticket_id + '-' + item.type"
                  type="button"
                  class="w-full text-left px-4 py-3 hover:bg-primary/5 transition-colors"
                  @click="openAlert(item)"
                >
                  <p class="text-xs font-semibold text-content">
                    {{ item.message }}
                  </p>
                  <p class="text-xs text-muted truncate mt-0.5">
                    {{ item.title }}
                  </p>
                </button>
              </div>
            </div>
          </div>

          <span class="hidden sm:inline-block text-sm font-medium text-muted">
            {{ authStore.user?.name || 'Cargando...' }}
          </span>
          <HdButton
            variant="ghost"
            size="sm"
            class="text-danger hover:bg-danger/10"
            @click="handleLogout"
          >
            Cerrar Sesión
          </HdButton>
        </div>
      </header>

      <!-- Page Content -->
      <main class="flex-1 p-4 md:p-6 overflow-auto">
        <router-view />
      </main>
    </div>
  </div>
</template>

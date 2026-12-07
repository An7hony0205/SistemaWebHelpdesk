<script setup>
import { ref } from 'vue';
import { useAuthStore } from '../stores/auth';
import { useRouter } from 'vue-router';
import HdInput from '../components/ui/HdInput.vue';
import HdButton from '../components/ui/HdButton.vue';

const email = ref('');
const password = ref('');
const errorMsg = ref('');
const loading = ref(false);
const authStore = useAuthStore();
const router = useRouter();

const handleLogin = async () => {
  errorMsg.value = '';
  loading.value = true;
  try {
    await authStore.login(email.value, password.value);
    router.push({ name: 'Dashboard' });
  } catch (error) {
    errorMsg.value = 'El Usuario y/o Contraseña son incorrectos.';
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div class="min-h-screen bg-background flex items-center justify-center p-4 font-body">
    <div class="w-full max-w-sm bg-surface rounded-md border border-subtle shadow-raised p-7">
      <!-- Avatar circular clásico -->
      <div class="flex flex-col items-center mb-6">
        <div class="w-20 h-20 rounded-full bg-primary/10 border-2 border-primary/30 flex items-center justify-center mb-3 text-primary">
          <svg
            class="w-10 h-10"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="1.8"
              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
            />
          </svg>
        </div>
        <h2 class="text-xl font-semibold font-brand text-content">
          Acceso al Sistema
        </h2>
        <p class="text-xs text-muted mt-1">
          Sistema Web de Tickets
        </p>
      </div>

      <!-- Alerta de error estilo clásico -->
      <div
        v-if="errorMsg"
        class="mb-4 p-3 rounded bg-danger/10 border border-danger/30 text-danger text-sm flex items-center justify-between"
      >
        <span>{{ errorMsg }}</span>
        <button
          type="button"
          class="ml-2 font-bold leading-none hover:opacity-75"
          @click="errorMsg = ''"
        >
          &times;
        </button>
      </div>

      <form
        class="space-y-4"
        @submit.prevent="handleLogin"
      >
        <HdInput
          v-model="email"
          label="E-Mail"
          type="email"
          required
          placeholder="usuario@demo.com"
        />

        <HdInput
          v-model="password"
          label="Contraseña"
          type="password"
          required
          placeholder="••••••••"
        />

        <div class="pt-2">
          <HdButton
            type="submit"
            variant="primary"
            :disabled="loading"
            class="w-full rounded-full py-2.5 font-semibold"
          >
            {{ loading ? 'Ingresando...' : 'Acceder' }}
          </HdButton>
        </div>
      </form>
    </div>
  </div>
</template>

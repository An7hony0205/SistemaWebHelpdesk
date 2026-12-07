<script setup>
import { ref, onMounted } from 'vue';
import api from '../services/api';
import HdCard from '../components/ui/HdCard.vue';
import HdTable from '../components/ui/HdTable.vue';
import HdBadge from '../components/ui/HdBadge.vue';
import HdButton from '../components/ui/HdButton.vue';
import HdInput from '../components/ui/HdInput.vue';

const users = ref([]);
const loading = ref(true);
const showModal = ref(false);
const saving = ref(false);
const errorMsg = ref('');

const editingUser = ref({
  id: null,
  name: '',
  email: '',
  password: '',
  role: 'Usuario Final',
});

const fetchUsers = async () => {
  loading.value = true;
  try {
    const response = await api.get('/users');
    users.value = response.data;
  } catch (error) {
    console.error('Error fetching users:', error);
  } finally {
    loading.value = false;
  }
};

const openEdit = (user) => {
  errorMsg.value = '';
  editingUser.value = {
    id: user.id,
    name: user.name,
    email: user.email,
    password: '',
    role: user.roles?.[0]?.name || 'Usuario Final',
  };
  showModal.value = true;
};

const saveUser = async () => {
  saving.value = true;
  errorMsg.value = '';
  try {
    const payload = {
      name: editingUser.value.name,
      email: editingUser.value.email,
      role: editingUser.value.role,
    };
    if (editingUser.value.password.trim()) {
      payload.password = editingUser.value.password;
    }
    await api.put(`/users/${editingUser.value.id}`, payload);
    showModal.value = false;
    await fetchUsers();
  } catch (error) {
    errorMsg.value = error.response?.data?.message || 'Error al actualizar usuario.';
  } finally {
    saving.value = false;
  }
};

onMounted(fetchUsers);

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'name', label: 'Nombre' },
  { key: 'email', label: 'Correo' },
  { key: 'role', label: 'Rol' },
  { key: 'actions', label: 'Acciones' },
];
</script>

<template>
  <div class="space-y-6 font-body">
    <div class="flex justify-between items-center">
      <div>
        <h2 class="text-2xl font-bold font-brand text-content">
          Mantenimiento de Usuarios
        </h2>
        <p class="text-xs text-muted mt-1">
          Administración de las 3 cuentas principales por rol del sistema.
        </p>
      </div>
    </div>

    <div
      v-if="loading"
      class="flex justify-center py-8"
    >
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary" />
    </div>

    <HdCard
      v-else
      :no-padding="true"
    >
      <HdTable
        :columns="columns"
        :items="users"
      >
        <template #cell(id)="{ item }">
          <span class="text-sm text-muted">#{{ item.id }}</span>
        </template>
        <template #cell(name)="{ item }">
          <span class="text-sm font-semibold text-content">{{ item.name }}</span>
        </template>
        <template #cell(email)="{ item }">
          <span class="text-sm text-muted">{{ item.email }}</span>
        </template>
        <template #cell(role)="{ item }">
          <HdBadge :variant="item.roles?.[0]?.name === 'Admin' ? 'danger' : (item.roles?.[0]?.name === 'Soporte' ? 'primary' : 'success')">
            {{ item.roles?.[0]?.name || 'Sin rol' }}
          </HdBadge>
        </template>
        <template #cell(actions)="{ item }">
          <HdButton
            variant="secondary"
            size="sm"
            @click="openEdit(item)"
          >
            Editar
          </HdButton>
        </template>
      </HdTable>
    </HdCard>

    <!-- Modal Editar Usuario -->
    <div
      v-if="showModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
    >
      <div class="bg-surface rounded-lg border border-subtle shadow-modal w-full max-w-md overflow-hidden">
        <form @submit.prevent="saveUser">
          <div class="p-6 space-y-4">
            <h3 class="text-lg font-brand font-semibold text-content">
              Editar Usuario #{{ editingUser.id }}
            </h3>
            <div
              v-if="errorMsg"
              class="p-2.5 rounded bg-danger/10 text-danger text-xs"
            >
              {{ errorMsg }}
            </div>
            <HdInput
              v-model="editingUser.name"
              label="Nombre"
              required
            />
            <HdInput
              v-model="editingUser.email"
              label="Correo"
              type="email"
              required
            />
            <HdInput
              v-model="editingUser.password"
              label="Nueva Contraseña (opcional)"
              type="password"
              placeholder="Dejar vacío para mantener la actual"
            />
            <div>
              <label class="block text-sm font-medium text-content mb-1">Rol</label>
              <select
                v-model="editingUser.role"
                class="w-full rounded-md border border-subtle bg-surface text-content px-3 py-2 text-sm"
              >
                <option value="Usuario Final">
                  Usuario Final
                </option>
                <option value="Soporte">
                  Soporte
                </option>
                <option value="Admin">
                  Admin
                </option>
              </select>
            </div>
          </div>
          <div class="bg-surface-elevated px-6 py-3 flex justify-end gap-2 border-t border-subtle">
            <HdButton
              type="button"
              variant="secondary"
              @click="showModal = false"
            >
              Cancelar
            </HdButton>
            <HdButton
              type="submit"
              variant="primary"
              :disabled="saving"
            >
              {{ saving ? 'Guardando...' : 'Guardar Cambios' }}
            </HdButton>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

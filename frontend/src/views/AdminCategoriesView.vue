<script setup>
import { ref, onMounted } from 'vue';
import api from '../services/api';
import HdCard from '../components/ui/HdCard.vue';
import HdTable from '../components/ui/HdTable.vue';
import HdBadge from '../components/ui/HdBadge.vue';
import HdButton from '../components/ui/HdButton.vue';
import HdInput from '../components/ui/HdInput.vue';
import HdTextarea from '../components/ui/HdTextarea.vue';

const categories = ref([]);
const loading = ref(true);
const showModal = ref(false);
const saving = ref(false);
const errorMsg = ref('');

const form = ref({
  id: null,
  name: '',
  description: '',
});

const fetchCategories = async () => {
  loading.value = true;
  try {
    const response = await api.get('/categories');
    categories.value = response.data;
  } catch (error) {
    console.error('Error fetching categories:', error);
  } finally {
    loading.value = false;
  }
};

const openNew = () => {
  errorMsg.value = '';
  form.value = { id: null, name: '', description: '' };
  showModal.value = true;
};

const openEdit = (cat) => {
  errorMsg.value = '';
  form.value = { id: cat.id, name: cat.name, description: cat.description || '' };
  showModal.value = true;
};

const saveCategory = async () => {
  saving.value = true;
  errorMsg.value = '';
  try {
    if (form.value.id) {
      await api.put(`/categories/${form.value.id}`, {
        name: form.value.name,
        description: form.value.description,
      });
    } else {
      await api.post('/categories', {
        name: form.value.name,
        description: form.value.description,
      });
    }
    showModal.value = false;
    await fetchCategories();
  } catch (error) {
    errorMsg.value = error.response?.data?.message || 'Error al guardar categoría.';
  } finally {
    saving.value = false;
  }
};

const deactivateCategory = async (cat) => {
  try {
    await api.delete(`/categories/${cat.id}`);
    await fetchCategories();
  } catch (error) {
    console.error('Error deactivating category:', error);
  }
};

onMounted(fetchCategories);

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'name', label: 'Nombre' },
  { key: 'description', label: 'Descripción' },
  { key: 'status', label: 'Estado' },
  { key: 'actions', label: 'Acciones' },
];
</script>

<template>
  <div class="space-y-6 font-body">
    <div class="flex justify-between items-center">
      <h2 class="text-2xl font-bold font-brand text-content">
        Gestión de Categorías
      </h2>
      <HdButton
        variant="primary"
        size="sm"
        @click="openNew"
      >
        Nueva Categoría
      </HdButton>
    </div>

    <div
      v-if="loading"
      class="flex justify-center py-8"
    >
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary" />
    </div>

    <HdCard
      v-else-if="categories.length > 0"
      :no-padding="true"
    >
      <HdTable
        :columns="columns"
        :items="categories"
      >
        <template #cell(id)="{ item }">
          <span class="text-sm text-muted">#{{ item.id }}</span>
        </template>
        <template #cell(name)="{ item }">
          <span class="text-sm font-medium font-brand text-content">{{ item.name }}</span>
        </template>
        <template #cell(description)="{ item }">
          <span class="text-sm text-muted">{{ item.description || '—' }}</span>
        </template>
        <template #cell(status)="{ item }">
          <HdBadge :variant="item.is_active ? 'success' : 'neutral'">
            {{ item.is_active ? 'Activa' : 'Inactiva' }}
          </HdBadge>
        </template>
        <template #cell(actions)="{ item }">
          <div class="flex items-center gap-2">
            <HdButton
              variant="secondary"
              size="sm"
              @click="openEdit(item)"
            >
              Editar
            </HdButton>
            <HdButton
              variant="danger"
              size="sm"
              @click="deactivateCategory(item)"
            >
              Desactivar
            </HdButton>
          </div>
        </template>
      </HdTable>
    </HdCard>

    <div
      v-else
      class="text-center bg-surface p-10 rounded-lg shadow-sm border border-subtle"
    >
      <p class="text-muted text-lg">
        No hay categorías registradas.
      </p>
    </div>

    <!-- Modal Categoría -->
    <div
      v-if="showModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
    >
      <div class="bg-surface rounded-lg border border-subtle shadow-modal w-full max-w-md overflow-hidden">
        <form @submit.prevent="saveCategory">
          <div class="p-6 space-y-4">
            <h3 class="text-lg font-brand font-semibold text-content">
              {{ form.id ? 'Editar Categoría' : 'Nueva Categoría' }}
            </h3>
            <div
              v-if="errorMsg"
              class="p-2.5 rounded bg-danger/10 text-danger text-xs"
            >
              {{ errorMsg }}
            </div>
            <HdInput
              v-model="form.name"
              label="Nombre"
              required
              placeholder="Ej: Hardware"
            />
            <HdTextarea
              v-model="form.description"
              label="Descripción"
              rows="3"
              placeholder="Descripción breve..."
            />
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
              {{ saving ? 'Guardando...' : 'Guardar' }}
            </HdButton>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

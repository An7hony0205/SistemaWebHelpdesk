<script setup>
import { ref, computed } from 'vue';
import HdButton from '../ui/HdButton.vue';

const props = defineProps({
  tickets: {
    type: Array,
    default: () => [],
  },
  categories: {
    type: Array,
    default: () => [],
  },
  loading: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Consultar Ticket',
  },
  showNewButton: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(['view-ticket', 'new-ticket']);

const search = ref('');
const filterStatus = ref('');
const filterCategory = ref('');
const sortKey = ref('id');
const sortDir = ref('desc');
const copiedNotice = ref(false);

const getStatusName = (t) => t?.status?.name || t?.status || 'Abierto';
const getPriorityName = (t) => t?.priority?.name || 'Normal';
const getCategoryName = (t) => t?.category?.name || 'General';

const formatDateTime = (dateString) => {
  if (!dateString) return null;
  const d = new Date(dateString);
  const pad = (n) => String(n).padStart(2, '0');
  return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}\n${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
};

const formatDateSingleLine = (dateString) => {
  if (!dateString) return '';
  return formatDateTime(dateString).replace('\n', ' ');
};

const toggleSort = (key) => {
  if (sortKey.value === key) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortKey.value = key;
    sortDir.value = 'asc';
  }
};

const getSortValue = (t, key) => {
  switch (key) {
    case 'id': return Number(t.id) || 0;
    case 'category': return getCategoryName(t).toLowerCase();
    case 'title': return (t.title || '').toLowerCase();
    case 'priority': return t.priority?.level || 0;
    case 'status': return getStatusName(t).toLowerCase();
    case 'created_at': return new Date(t.created_at || 0).getTime();
    case 'assigned_at': return t.assigned_to ? new Date(t.updated_at || 0).getTime() : 0;
    case 'closed_at': return ['Cerrado', 'Resuelto'].includes(getStatusName(t)) ? new Date(t.updated_at || 0).getTime() : 0;
    case 'support': return (t.assigned_user?.name || 'zzz').toLowerCase();
    default: return t.id;
  }
};

const processedTickets = computed(() => {
  const q = search.value.trim().toLowerCase();
  const filtered = props.tickets.filter(t => {
    const matchSearch = !q ||
      String(t.id).includes(q) ||
      (t.title || '').toLowerCase().includes(q) ||
      getCategoryName(t).toLowerCase().includes(q) ||
      getStatusName(t).toLowerCase().includes(q) ||
      getPriorityName(t).toLowerCase().includes(q) ||
      (t.assigned_user?.name || '').toLowerCase().includes(q);
    const matchStatus = !filterStatus.value || getStatusName(t) === filterStatus.value;
    const matchCat = !filterCategory.value || String(t.category_id) === String(filterCategory.value);
    return matchSearch && matchStatus && matchCat;
  });

  return [...filtered].sort((a, b) => {
    const va = getSortValue(a, sortKey.value);
    const vb = getSortValue(b, sortKey.value);
    if (va < vb) return sortDir.value === 'asc' ? -1 : 1;
    if (va > vb) return sortDir.value === 'asc' ? 1 : -1;
    return 0;
  });
});

const exportRows = () => processedTickets.value.map(t => ({
  id: t.id,
  categoria: getCategoryName(t),
  titulo: t.title || '',
  prioridad: getPriorityName(t),
  estado: getStatusName(t),
  creacion: formatDateSingleLine(t.created_at),
  asignacion: t.assigned_to ? formatDateSingleLine(t.updated_at) : 'Sin Asignar',
  cierre: ['Cerrado', 'Resuelto'].includes(getStatusName(t)) ? formatDateSingleLine(t.updated_at) : 'Sin Cerrar',
  soporte: t.assigned_user?.name || 'Sin Asignar',
}));

const copyTable = async () => {
  const headers = ['Nro.Ticket', 'Categoria', 'Titulo', 'Prioridad', 'Estado', 'Fecha Creación', 'Fecha Asignación', 'Fecha Cierre', 'Soporte'];
  const lines = exportRows().map(r => Object.values(r).join('\t'));
  try {
    await navigator.clipboard.writeText([headers.join('\t'), ...lines].join('\n'));
    copiedNotice.value = true;
    setTimeout(() => { copiedNotice.value = false; }, 2000);
  } catch (e) {
    console.error('Copy failed', e);
  }
};

const downloadFile = (content, filename, mime) => {
  const blob = new Blob([content], { type: mime });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
};

const exportCsv = () => {
  const headers = ['Nro.Ticket', 'Categoria', 'Titulo', 'Prioridad', 'Estado', 'Fecha Creación', 'Fecha Asignación', 'Fecha Cierre', 'Soporte'];
  const lines = exportRows().map(r => Object.values(r).map(v => `"${String(v).replace(/"/g, '""')}"`).join(','));
  downloadFile('\uFEFF' + [headers.join(','), ...lines].join('\n'), `tickets_${new Date().toISOString().slice(0, 10)}.csv`, 'text/csv;charset=utf-8;');
};

const exportExcel = () => {
  const headers = ['Nro.Ticket', 'Categoria', 'Titulo', 'Prioridad', 'Estado', 'Fecha Creación', 'Fecha Asignación', 'Fecha Cierre', 'Soporte'];
  const bodyRows = exportRows().map(r => `<tr>${Object.values(r).map(v => `<td>${String(v).replace(/</g, '&lt;')}</td>`).join('')}</tr>`).join('');
  const html = `<html><head><meta charset="UTF-8"></head><body><table border="1"><thead><tr>${headers.map(h => `<th>${h}</th>`).join('')}</tr></thead><tbody>${bodyRows}</tbody></table></body></html>`;
  downloadFile('\uFEFF' + html, `tickets_${new Date().toISOString().slice(0, 10)}.xls`, 'application/vnd.ms-excel;charset=utf-8;');
};

const exportPdf = () => {
  const headers = ['Nro.Ticket', 'Categoria', 'Titulo', 'Prioridad', 'Estado', 'Fecha Creación', 'Fecha Asignación', 'Fecha Cierre', 'Soporte'];
  const bodyRows = exportRows().map(r => `<tr>${Object.values(r).map(v => `<td style="border:1px solid #ccc;padding:6px;font-size:11px;">${String(v).replace(/</g, '&lt;')}</td>`).join('')}</tr>`).join('');
  const win = window.open('', '_blank');
  if (!win) return;
  win.document.write(`<html><head><title>${props.title}</title></head><body style="font-family:sans-serif;"><h3>${props.title}</h3><table style="border-collapse:collapse;width:100%;"><thead><tr>${headers.map(h => `<th style="border:1px solid #ccc;padding:6px;background:#f4f6f8;font-size:11px;text-align:left;">${h}</th>`).join('')}</tr></thead><tbody>${bodyRows}</tbody></table></body></html>`);
  win.document.close();
  win.focus();
  win.print();
};

const columns = [
  { key: 'id', label: 'Nro.Ticket' },
  { key: 'category', label: 'Categoria' },
  { key: 'title', label: 'Titulo' },
  { key: 'priority', label: 'Prioridad' },
  { key: 'status', label: 'Estado' },
  { key: 'created_at', label: 'Fecha Creación' },
  { key: 'assigned_at', label: 'Fecha Asignación' },
  { key: 'closed_at', label: 'Fecha Cierre' },
  { key: 'support', label: 'Soporte' },
];
</script>

<template>
  <div class="bg-surface rounded-md border border-subtle shadow-base overflow-hidden font-body">
    <!-- Encabezado superior -->
    <div class="px-5 py-3.5 border-b border-subtle flex flex-wrap items-center justify-between gap-3">
      <h3 class="text-base font-semibold font-brand text-content">
        {{ title }}
      </h3>
      <HdButton
        v-if="showNewButton"
        variant="primary"
        size="sm"
        @click="emit('new-ticket')"
      >
        Nuevo Ticket
      </HdButton>
    </div>

    <!-- Barra DataTables: Botones Copy/Excel/CSV/PDF + Filtros + Buscar -->
    <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 bg-surface">
      <div class="flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded overflow-hidden shadow-base">
          <button
            type="button"
            class="px-3.5 py-1.5 text-xs font-medium bg-[#6c7a86] text-white hover:bg-[#5b6772] border-r border-white/20 transition-colors"
            @click="copyTable"
          >
            {{ copiedNotice ? '¡Copiado!' : 'Copy' }}
          </button>
          <button
            type="button"
            class="px-3.5 py-1.5 text-xs font-medium bg-[#6c7a86] text-white hover:bg-[#5b6772] border-r border-white/20 transition-colors"
            @click="exportExcel"
          >
            Excel
          </button>
          <button
            type="button"
            class="px-3.5 py-1.5 text-xs font-medium bg-[#6c7a86] text-white hover:bg-[#5b6772] border-r border-white/20 transition-colors"
            @click="exportCsv"
          >
            CSV
          </button>
          <button
            type="button"
            class="px-3.5 py-1.5 text-xs font-medium bg-[#6c7a86] text-white hover:bg-[#5b6772] transition-colors"
            @click="exportPdf"
          >
            PDF
          </button>
        </div>

        <select
          v-model="filterStatus"
          class="rounded border border-subtle bg-surface text-content px-2.5 py-1.5 text-xs"
        >
          <option value="">
            Estado: Todos
          </option>
          <option value="Abierto">
            Abierto
          </option>
          <option value="En Progreso">
            En Progreso
          </option>
          <option value="Pendiente">
            Pendiente
          </option>
          <option value="Resuelto">
            Resuelto
          </option>
          <option value="Cerrado">
            Cerrado
          </option>
        </select>

        <select
          v-if="categories.length > 0"
          v-model="filterCategory"
          class="rounded border border-subtle bg-surface text-content px-2.5 py-1.5 text-xs"
        >
          <option value="">
            Categoría: Todas
          </option>
          <option
            v-for="cat in categories"
            :key="cat.id"
            :value="cat.id"
          >
            {{ cat.name }}
          </option>
        </select>
      </div>

      <div class="flex items-center gap-2">
        <label class="text-xs font-medium text-content">Buscar:</label>
        <input
          v-model="search"
          type="text"
          class="rounded border border-subtle bg-surface text-content px-2.5 py-1 text-sm w-48 focus:outline-none focus:ring-1 focus:ring-primary"
        >
      </div>
    </div>

    <!-- Tabla estilo clásico con bordes definidos -->
    <div
      v-if="loading"
      class="p-8 text-center text-sm text-muted"
    >
      Cargando tickets...
    </div>

    <div
      v-else-if="processedTickets.length === 0"
      class="p-8 text-center text-sm text-muted border-t border-subtle"
    >
      No hay tickets registrados.
    </div>

    <div
      v-else
      class="overflow-x-auto px-5 pb-5"
    >
      <table class="w-full border-collapse border border-subtle text-xs md:text-sm">
        <thead>
          <tr class="bg-surface-elevated text-content">
            <th
              v-for="col in columns"
              :key="col.key"
              class="border border-subtle px-3 py-2.5 text-left font-semibold cursor-pointer select-none hover:bg-black/5 whitespace-nowrap"
              @click="toggleSort(col.key)"
            >
              <div class="flex items-center justify-between gap-2">
                <span>{{ col.label }}</span>
                <span class="text-[10px] text-muted">
                  {{ sortKey === col.key ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </div>
            </th>
            <th class="border border-subtle px-3 py-2.5 w-12" />
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="item in processedTickets"
            :key="item.id"
            class="hover:bg-primary/5 transition-colors bg-surface"
          >
            <td class="border border-subtle px-3 py-2.5 text-content">
              {{ item.id }}
            </td>
            <td class="border border-subtle px-3 py-2.5 text-content">
              {{ getCategoryName(item) }}
            </td>
            <td class="border border-subtle px-3 py-2.5 text-content">
              {{ item.title }}
            </td>
            <td class="border border-subtle px-3 py-2.5 text-content">
              {{ getPriorityName(item) }}
            </td>
            <td class="border border-subtle px-3 py-2.5 text-center">
              <span
                :class="[
                  'inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-white whitespace-nowrap',
                  getStatusName(item) === 'Abierto'
                    ? 'bg-[#46c35f]'
                    : (['Cerrado', 'Resuelto'].includes(getStatusName(item)) ? 'bg-[#fa424a]' : 'bg-[#f29824]')
                ]"
              >
                {{ getStatusName(item) }}
              </span>
            </td>
            <td class="border border-subtle px-3 py-2.5 text-content whitespace-pre-line text-xs">
              {{ formatDateTime(item.created_at) }}
            </td>
            <td class="border border-subtle px-3 py-2.5 text-xs">
              <span
                v-if="item.assigned_to"
                class="text-content whitespace-pre-line"
              >{{ formatDateTime(item.updated_at) }}</span>
              <span
                v-else
                class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#9aa5b1] text-white whitespace-nowrap"
              >Sin Asignar</span>
            </td>
            <td class="border border-subtle px-3 py-2.5 text-xs">
              <span
                v-if="['Cerrado', 'Resuelto'].includes(getStatusName(item))"
                class="text-content whitespace-pre-line"
              >{{ formatDateTime(item.updated_at) }}</span>
              <span
                v-else
                class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#9aa5b1] text-white whitespace-nowrap"
              >Sin Cerrar</span>
            </td>
            <td class="border border-subtle px-3 py-2.5 text-center">
              <span
                v-if="item.assigned_to"
                class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#46c35f] text-white whitespace-nowrap"
              >
                {{ item.assigned_user?.name || 'Soporte' }}
              </span>
              <span
                v-else
                class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f29824] text-white whitespace-nowrap"
              >
                Sin Asignar
              </span>
            </td>
            <td class="border border-subtle px-2 py-2 text-center">
              <button
                type="button"
                title="Ver Ticket"
                class="inline-flex items-center justify-center w-8 h-7 rounded bg-[#00a8ff] hover:bg-[#0095e2] text-white transition-colors"
                @click="emit('view-ticket', item.id)"
              >
                <svg
                  class="w-4 h-4"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                  />
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                  />
                </svg>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

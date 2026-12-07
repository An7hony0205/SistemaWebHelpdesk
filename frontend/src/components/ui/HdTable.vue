<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  columns: {
    type: Array,
    required: true,
    // each column: { key: string, label: string, sortable?: boolean }
  },
  items: {
    type: Array,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  showToolbar: {
    type: Boolean,
    default: true,
  },
  exportTitle: {
    type: String,
    default: 'Exportación de Datos',
  },
});

const search = ref('');
const sortKey = ref('');
const sortDir = ref('asc');
const copiedNotice = ref(false);

const extractReadable = (val) => {
  if (val === null || val === undefined) return '';
  if (typeof val === 'string' || typeof val === 'number' || typeof val === 'boolean') return String(val);
  if (Array.isArray(val)) return val.map(extractReadable).filter(Boolean).join(', ');
  if (typeof val === 'object') {
    if (val.name) return String(val.name);
    if (val.title) return String(val.title);
    if (val.email) return String(val.email);
    return Object.values(val).map(extractReadable).filter(Boolean).join(' ');
  }
  return '';
};

const getCellRaw = (item, col) => {
  if (typeof col.exportValue === 'function') {
    return col.exportValue(item);
  }
  if (col.key === 'role' && Array.isArray(item.roles)) {
    return item.roles[0]?.name || '';
  }
  if (col.key === 'assigned' && item.assigned_user) {
    return item.assigned_user.name || '';
  }
  return extractReadable(item[col.key]);
};

const isSortable = (col) => col.sortable !== false && col.key !== 'actions' && col.label !== '';

const toggleSort = (col) => {
  if (!isSortable(col)) return;
  if (sortKey.value === col.key) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortKey.value = col.key;
    sortDir.value = 'asc';
  }
};

const processedItems = computed(() => {
  const q = search.value.trim().toLowerCase();
  let list = props.items;

  if (q) {
    list = list.filter((item) => {
      return props.columns.some((col) => {
        const txt = getCellRaw(item, col).toLowerCase();
        return txt.includes(q);
      }) || extractReadable(item).toLowerCase().includes(q);
    });
  }

  if (sortKey.value) {
    const col = props.columns.find((c) => c.key === sortKey.value);
    if (col) {
      list = [...list].sort((a, b) => {
        const va = getCellRaw(a, col);
        const vb = getCellRaw(b, col);
        const na = Number(va);
        const nb = Number(vb);
        if (!Number.isNaN(na) && !Number.isNaN(nb) && va !== '' && vb !== '') {
          return sortDir.value === 'asc' ? na - nb : nb - na;
        }
        return sortDir.value === 'asc'
          ? va.localeCompare(vb)
          : vb.localeCompare(va);
      });
    }
  }

  return list;
});

const exportColumns = computed(() => props.columns.filter((c) => c.key !== 'actions' && c.label !== ''));

const copyTable = async () => {
  const headers = exportColumns.value.map((c) => c.label);
  const lines = processedItems.value.map((item) =>
    exportColumns.value.map((c) => getCellRaw(item, c)).join('\t')
  );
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
  const headers = exportColumns.value.map((c) => c.label);
  const lines = processedItems.value.map((item) =>
    exportColumns.value.map((c) => `"${getCellRaw(item, c).replace(/"/g, '""')}"`).join(',')
  );
  downloadFile('\uFEFF' + [headers.join(','), ...lines].join('\n'), `datos_${new Date().toISOString().slice(0, 10)}.csv`, 'text/csv;charset=utf-8;');
};

const exportExcel = () => {
  const headers = exportColumns.value.map((c) => `<th>${c.label}</th>`).join('');
  const rows = processedItems.value.map((item) =>
    `<tr>${exportColumns.value.map((c) => `<td>${getCellRaw(item, c).replace(/</g, '&lt;')}</td>`).join('')}</tr>`
  ).join('');
  const html = `<html><head><meta charset="UTF-8"></head><body><table border="1"><thead><tr>${headers}</tr></thead><tbody>${rows}</tbody></table></body></html>`;
  downloadFile('\uFEFF' + html, `datos_${new Date().toISOString().slice(0, 10)}.xls`, 'application/vnd.ms-excel;charset=utf-8;');
};

const exportPdf = () => {
  const headers = exportColumns.value.map((c) => `<th style="border:1px solid #ccc;padding:6px;background:#f4f6f8;font-size:11px;text-align:left;">${c.label}</th>`).join('');
  const rows = processedItems.value.map((item) =>
    `<tr>${exportColumns.value.map((c) => `<td style="border:1px solid #ccc;padding:6px;font-size:11px;">${getCellRaw(item, c).replace(/</g, '&lt;')}</td>`).join('')}</tr>`
  ).join('');
  const win = window.open('', '_blank');
  if (!win) return;
  win.document.write(`<html><head><title>${props.exportTitle}</title></head><body style="font-family:sans-serif;"><h3>${props.exportTitle}</h3><table style="border-collapse:collapse;width:100%;"><thead><tr>${headers}</tr></thead><tbody>${rows}</tbody></table></body></html>`);
  win.document.close();
  win.focus();
  win.print();
};
</script>

<template>
  <div class="font-body">
    <!-- Barra DataTables clásica -->
    <div
      v-if="showToolbar"
      class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 bg-surface border-b border-subtle"
    >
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

      <div class="flex items-center gap-2">
        <label class="text-xs font-medium text-content">Buscar:</label>
        <input
          v-model="search"
          type="text"
          class="rounded border border-subtle bg-surface text-content px-2.5 py-1 text-sm w-48 focus:outline-none focus:ring-1 focus:ring-primary"
        >
      </div>
    </div>

    <!-- Tabla con bordes definidos -->
    <div class="overflow-x-auto p-5 bg-surface">
      <table class="w-full border-collapse border border-subtle text-xs md:text-sm">
        <thead>
          <tr class="bg-surface-elevated text-content">
            <th
              v-for="col in columns"
              :key="col.key"
              scope="col"
              :class="[
                'border border-subtle px-3 py-2.5 text-left font-semibold whitespace-nowrap select-none',
                isSortable(col) ? 'cursor-pointer hover:bg-black/5' : ''
              ]"
              @click="toggleSort(col)"
            >
              <div class="flex items-center justify-between gap-2">
                <span>{{ col.label }}</span>
                <span
                  v-if="isSortable(col)"
                  class="text-[10px] text-muted"
                >
                  {{ sortKey === col.key ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </div>
            </th>
          </tr>
        </thead>
        <tbody class="bg-surface font-body">
          <tr v-if="loading">
            <td
              :colspan="columns.length"
              class="border border-subtle px-4 py-6 text-center text-sm text-muted"
            >
              Cargando...
            </td>
          </tr>
          <tr v-else-if="processedItems.length === 0">
            <td
              :colspan="columns.length"
              class="border border-subtle px-4 py-6 text-center text-sm text-muted"
            >
              No hay datos disponibles.
            </td>
          </tr>
          <tr
            v-for="(item, index) in processedItems"
            v-else
            :key="item.id || index"
            class="hover:bg-primary/5 transition-colors"
          >
            <td
              v-for="col in columns"
              :key="col.key"
              class="border border-subtle px-3 py-2.5 text-content"
            >
              <slot
                :name="'cell(' + col.key + ')'"
                :item="item"
                :value="item[col.key]"
              >
                {{ item[col.key] }}
              </slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

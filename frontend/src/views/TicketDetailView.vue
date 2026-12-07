<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../services/api';
import { useAuthStore } from '../stores/auth';
import HdCard from '../components/ui/HdCard.vue';
import HdBadge from '../components/ui/HdBadge.vue';
import HdButton from '../components/ui/HdButton.vue';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const ticketId = route.params.id;

const ticket = ref(null);
const activities = ref([]);
const macros = ref([]);
const statuses = ref([]);
const priorities = ref([]);
const agents = ref([]);

const newComment = ref('');
const selectedFiles = ref([]);
const isInternal = ref(false);
const fileInputRef = ref(null);
const lightboxImage = ref(null);

const loading = ref(true);
const submitting = ref(false);
const updatingTicket = ref(false);
const uploadError = ref('');
const ratingValue = ref(5);
const ratingComment = ref('');
const submittingRating = ref(false);
let pollInterval = null;

const isSupportOrAdmin = computed(() => {
  const roles = authStore.user?.roles?.map(r => r.name) || [];
  return roles.includes('Soporte') || roles.includes('Admin');
});

const isClosedOrResolved = computed(() => {
  return ['Cerrado', 'Resuelto'].includes(ticket.value?.status?.name);
});

const isTicketOwner = computed(() => {
  return ticket.value?.user_id === authStore.user?.id;
});

const fetchTicket = async () => {
  try {
    const response = await api.get(`/tickets/${ticketId}`);
    ticket.value = response.data;
  } catch (error) {
    console.error('Error fetching ticket:', error);
  }
};

const fetchActivities = async () => {
  try {
    const response = await api.get(`/tickets/${ticketId}/activities`);
    activities.value = response.data;
  } catch (error) {
    console.error('Error fetching activities:', error);
  }
};

const fetchMacros = async () => {
  try {
    const response = await api.get('/macros');
    macros.value = response.data.filter(m => m.is_active);
  } catch (error) {
    console.error('Error fetching macros:', error);
  }
};

const fetchCatalogs = async () => {
  try {
    const requests = [api.get('/statuses'), api.get('/priorities')];
    if (isSupportOrAdmin.value) {
      requests.push(api.get('/support-agents'));
    }
    const [statusRes, priorityRes, agentsRes] = await Promise.all(requests);
    statuses.value = statusRes.data;
    priorities.value = priorityRes.data;
    if (agentsRes) {
      agents.value = agentsRes.data;
    }
  } catch (error) {
    console.error('Error fetching catalogs:', error);
  }
};

const updateTicketField = async (payload) => {
  updatingTicket.value = true;
  try {
    const response = await api.put(`/tickets/${ticketId}`, payload);
    ticket.value = { ...ticket.value, ...response.data };
    await fetchActivities();
  } catch (error) {
    console.error('Error updating ticket:', error);
  } finally {
    updatingTicket.value = false;
  }
};

const closeTicket = async () => {
  const closedStatus = statuses.value.find(s => s.name === 'Cerrado');
  if (closedStatus) {
    await updateTicketField({ status_id: closedStatus.id });
  }
};

const reopenTicket = async () => {
  updatingTicket.value = true;
  try {
    const res = await api.post(`/tickets/${ticketId}/reopen`);
    ticket.value = res.data;
    await fetchActivities();
  } catch (error) {
    console.error('Error reopening ticket:', error);
  } finally {
    updatingTicket.value = false;
  }
};

const submitRating = async () => {
  submittingRating.value = true;
  try {
    const res = await api.post(`/tickets/${ticketId}/rate`, {
      rating: ratingValue.value,
      comment: ratingComment.value,
    });
    ticket.value = { ...ticket.value, ...res.data };
  } catch (error) {
    console.error('Error rating ticket:', error);
  } finally {
    submittingRating.value = false;
  }
};

const markAsRead = async () => {
  try {
    await api.post(`/tickets/${ticketId}/read`);
  } catch (e) {}
};

const insertMacro = (event) => {
  const macroId = event.target.value;
  if (!macroId) return;
  const macro = macros.value.find(m => m.id == macroId);
  if (macro) {
    newComment.value = newComment.value ? newComment.value + '\n\n' + macro.content : macro.content;
  }
  event.target.value = '';
};

const handleFileSelect = (event) => {
  const files = Array.from(event.target.files || []);
  addFiles(files);
  event.target.value = '';
};

const handlePaste = (event) => {
  const items = event.clipboardData?.items;
  if (!items) return;
  const pastedFiles = [];
  for (const item of items) {
    if (item.kind === 'file') {
      const f = item.getAsFile();
      if (f) pastedFiles.push(f);
    }
  }
  if (pastedFiles.length > 0) {
    addFiles(pastedFiles);
  }
};

const addFiles = (files) => {
  uploadError.value = '';
  for (const file of files) {
    if (file.size > 25 * 1024 * 1024) {
      uploadError.value = `El archivo "${file.name}" supera el límite de 25 MB.`;
      continue;
    }
    const previewUrl = file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
    selectedFiles.value.push({ file, previewUrl, name: file.name, type: file.type });
  }
};

const removeSelectedFile = (idx) => {
  const item = selectedFiles.value[idx];
  if (item?.previewUrl) URL.revokeObjectURL(item.previewUrl);
  selectedFiles.value.splice(idx, 1);
};

const submitComment = async () => {
  if (!newComment.value.trim() && selectedFiles.value.length === 0) return;
  submitting.value = true;
  uploadError.value = '';
  try {
    const formData = new FormData();
    formData.append('description', newComment.value.trim());
    formData.append('is_internal', isInternal.value ? '1' : '0');
    selectedFiles.value.forEach((item) => {
      formData.append('files[]', item.file);
    });

    await api.post(`/tickets/${ticketId}/comments`, formData);
    newComment.value = '';
    selectedFiles.value.forEach(item => item.previewUrl && URL.revokeObjectURL(item.previewUrl));
    selectedFiles.value = [];
    isInternal.value = false;
    await Promise.all([fetchTicket(), fetchActivities()]);
  } catch (error) {
    console.error('Error submitting comment:', error);
    uploadError.value = error.response?.data?.message || 'Error al enviar el mensaje o adjunto.';
  } finally {
    submitting.value = false;
  }
};

// Helpers multimedia para mensajes del chat
const formatMessageSegments = (text) => {
  if (!text) return [];
  const clean = String(text).replace(/<[^>]+>/g, '');
  const urlRegex = /(https?:\/\/[^\s]+)/g;
  const parts = clean.split(urlRegex);
  return parts.map(part => {
    if (urlRegex.test(part)) {
      urlRegex.lastIndex = 0;
      const ytMatch = part.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
      const vimeoMatch = part.match(/vimeo\.com\/(\d+)/);
      return {
        type: 'url',
        value: part,
        youtubeId: ytMatch ? ytMatch[1] : null,
        vimeoId: vimeoMatch ? vimeoMatch[1] : null,
      };
    }
    return { type: 'text', value: part };
  });
};

const isImageMime = (mime) => mime?.startsWith('image/');
const isVideoMime = (mime) => mime?.startsWith('video/');

const getInitials = (name) => {
  if (!name) return 'U';
  return name.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase();
};

onMounted(async () => {
  loading.value = true;
  await Promise.all([fetchTicket(), fetchActivities(), fetchMacros(), fetchCatalogs(), markAsRead()]);
  loading.value = false;

  // Polling cada 8 segundos para mantener el chat sincronizado entre PC y celular
  pollInterval = setInterval(() => {
    fetchTicket();
    markAsRead();
  }, 8000);
});

onUnmounted(() => {
  if (pollInterval) clearInterval(pollInterval);
});
</script>

<template>
  <div
    v-if="loading"
    class="p-6 text-center text-muted font-body"
  >
    Cargando detalles del ticket...
  </div>
  <div
    v-else-if="!ticket"
    class="p-6 text-center text-danger font-body"
  >
    Ticket no encontrado
  </div>

  <div
    v-else
    class="max-w-6xl mx-auto space-y-5"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <HdButton
        variant="ghost"
        size="sm"
        @click="router.push('/tickets')"
      >
        &larr; Volver a Tickets
      </HdButton>
      <div class="flex items-center gap-2">
        <HdButton
          v-if="isClosedOrResolved && (isSupportOrAdmin || isTicketOwner)"
          variant="warning"
          size="sm"
          :disabled="updatingTicket"
          @click="reopenTicket"
        >
          Reabrir Ticket
        </HdButton>
        <HdButton
          v-if="isSupportOrAdmin && ticket.status?.name !== 'Cerrado'"
          variant="danger"
          size="sm"
          :disabled="updatingTicket"
          @click="closeTicket"
        >
          Cerrar Ticket
        </HdButton>
      </div>
    </div>

    <!-- Encabezado del Ticket -->
    <HdCard :no-padding="false">
      <div class="flex flex-wrap justify-between items-start gap-3">
        <div>
          <h2 class="text-xl md:text-2xl font-brand font-bold text-content mb-1.5">
            Ticket #{{ ticket.id }} - {{ ticket.title }}
          </h2>
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs md:text-sm text-muted">
            <span>Creado por: <strong class="text-content">{{ ticket.user?.name || 'Desconocido' }}</strong></span>
            <span>&bull;</span>
            <span>Categoría: <strong class="text-content">{{ ticket.category?.name || 'General' }}</strong></span>
            <span>&bull;</span>
            <span>{{ new Date(ticket.created_at).toLocaleString() }}</span>
          </div>
        </div>
        <HdBadge
          :variant="ticket.status?.name === 'Abierto' ? 'success' : (ticket.status?.name === 'Cerrado' ? 'danger' : 'neutral')"
          size="lg"
        >
          {{ ticket.status?.name || 'Abierto' }}
        </HdBadge>
      </div>
      <div class="mt-4 pt-4 border-t border-subtle text-sm text-content whitespace-pre-wrap font-body">
        {{ ticket.description }}
      </div>
    </HdCard>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
      <!-- Columna Principal: Chat Multimedia y Timeline -->
      <div class="lg:col-span-2 space-y-5">
        <!-- Hilo de Chat -->
        <HdCard :no-padding="false">
          <div class="flex items-center justify-between mb-4 pb-3 border-b border-subtle">
            <h3 class="text-base font-brand font-semibold text-content">
              Conversación del Ticket ({{ ticket.comments?.length || 0 }})
            </h3>
            <span class="text-xs text-muted">Actualización automática</span>
          </div>

          <div
            v-if="!ticket.comments || ticket.comments.length === 0"
            class="py-8 text-center text-muted text-sm italic"
          >
            Aún no hay mensajes en este ticket. Escribe abajo para iniciar la conversación.
          </div>

          <div
            v-else
            class="space-y-4 max-h-[520px] overflow-y-auto pr-1"
          >
            <div
              v-for="comment in ticket.comments"
              :key="comment.id"
              :class="[
                'flex items-start gap-3',
                comment.user_id === authStore.user?.id ? 'flex-row-reverse' : ''
              ]"
            >
              <!-- Avatar iniciales -->
              <div
                :class="[
                  'w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0 text-white',
                  comment.user_id === authStore.user?.id ? 'bg-primary' : 'bg-secondary'
                ]"
              >
                {{ getInitials(comment.user?.name) }}
              </div>

              <!-- Burbuja del mensaje -->
              <div
                :class="[
                  'max-w-[82%] rounded-lg px-4 py-3 border text-sm shadow-base',
                  comment.is_internal
                    ? 'bg-warning/10 border-warning/40 text-content'
                    : (comment.user_id === authStore.user?.id
                      ? 'bg-primary/10 border-primary/25 text-content'
                      : 'bg-surface-elevated border-subtle text-content')
                ]"
              >
                <div class="flex items-center justify-between gap-4 mb-1.5">
                  <span class="text-xs font-semibold text-content">
                    {{ comment.user?.name || 'Usuario' }}
                    <span
                      v-if="comment.is_internal"
                      class="ml-1.5 px-1.5 py-0.5 text-[10px] rounded bg-warning/20 text-warning font-bold"
                    >Nota interna</span>
                  </span>
                  <span class="text-[11px] text-muted">
                    {{ new Date(comment.created_at).toLocaleString() }}
                  </span>
                </div>

                <!-- Texto con auto-links y embeds de YouTube/Vimeo -->
                <div class="whitespace-pre-wrap break-words leading-relaxed">
                  <template
                    v-for="(seg, idx) in formatMessageSegments(comment.description)"
                    :key="idx"
                  >
                    <template v-if="seg.type === 'text'">
                      {{ seg.value }}
                    </template>
                    <template v-else>
                      <a
                        :href="seg.value"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-primary underline break-all hover:opacity-80"
                      >{{ seg.value }}</a>
                      <div
                        v-if="seg.youtubeId"
                        class="mt-2 aspect-video w-full max-w-md rounded overflow-hidden border border-subtle"
                      >
                        <iframe
                          :src="`https://www.youtube.com/embed/${seg.youtubeId}`"
                          class="w-full h-full"
                          allowfullscreen
                        />
                      </div>
                      <div
                        v-else-if="seg.vimeoId"
                        class="mt-2 aspect-video w-full max-w-md rounded overflow-hidden border border-subtle"
                      >
                        <iframe
                          :src="`https://player.vimeo.com/video/${seg.vimeoId}`"
                          class="w-full h-full"
                          allowfullscreen
                        />
                      </div>
                    </template>
                  </template>
                </div>

                <!-- Adjuntos (Imágenes, Videos, Documentos) -->
                <div
                  v-if="comment.attachments && comment.attachments.length > 0"
                  class="mt-3 space-y-2"
                >
                  <template
                    v-for="att in comment.attachments"
                    :key="att.id"
                  >
                    <img
                      v-if="isImageMime(att.mime_type)"
                      :src="att.url"
                      :alt="att.file_name"
                      class="max-h-60 rounded border border-subtle cursor-pointer hover:opacity-90 transition-opacity"
                      @click="lightboxImage = att.url"
                    >
                    <video
                      v-else-if="isVideoMime(att.mime_type)"
                      :src="att.url"
                      controls
                      playsinline
                      preload="metadata"
                      class="w-full max-w-md rounded border border-subtle bg-black"
                    />
                    <a
                      v-else
                      :href="att.url"
                      target="_blank"
                      download
                      class="inline-flex items-center gap-2 px-3 py-1.5 rounded bg-surface border border-subtle text-xs text-primary hover:bg-primary/5"
                    >
                      <span>📎 {{ att.file_name }}</span>
                    </a>
                  </template>
                </div>
              </div>
            </div>
          </div>

          <!-- Compositor Multimedia del Chat -->
          <div class="mt-5 pt-4 border-t border-subtle">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs rounded border border-subtle bg-surface-elevated text-content hover:bg-primary/10 hover:text-primary"
                  @click="fileInputRef?.click()"
                >
                  📎 Adjuntar Imagen / Video / Archivo
                </button>
                <input
                  ref="fileInputRef"
                  type="file"
                  multiple
                  accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip"
                  class="hidden"
                  @change="handleFileSelect"
                >
                <span class="hidden sm:inline text-[11px] text-muted">
                  También puedes pegar capturas con Ctrl+V
                </span>
              </div>

              <select
                v-if="isSupportOrAdmin && macros.length > 0"
                class="text-xs border border-subtle bg-surface text-content rounded px-2 py-1"
                @change="insertMacro"
              >
                <option value="">
                  Insertar Macro...
                </option>
                <option
                  v-for="macro in macros"
                  :key="macro.id"
                  :value="macro.id"
                >
                  {{ macro.title }}
                </option>
              </select>
            </div>

            <!-- Previsualización de archivos seleccionados -->
            <div
              v-if="selectedFiles.length > 0"
              class="flex flex-wrap gap-2 mb-3 p-2 rounded bg-surface-elevated border border-subtle"
            >
              <div
                v-for="(item, idx) in selectedFiles"
                :key="idx"
                class="relative flex items-center gap-2 bg-surface px-2.5 py-1.5 rounded border border-subtle text-xs"
              >
                <img
                  v-if="item.previewUrl"
                  :src="item.previewUrl"
                  class="w-8 h-8 object-cover rounded"
                >
                <span class="max-w-[140px] truncate text-content">{{ item.name }}</span>
                <button
                  type="button"
                  class="text-danger font-bold ml-1 hover:opacity-75"
                  @click="removeSelectedFile(idx)"
                >
                  &times;
                </button>
              </div>
            </div>

            <div
              v-if="uploadError"
              class="mb-2 text-xs text-danger font-medium"
            >
              {{ uploadError }}
            </div>

            <textarea
              v-model="newComment"
              rows="3"
              placeholder="Escribe tu mensaje, pega un link de YouTube/Vimeo o una captura (Ctrl+V)..."
              class="w-full rounded-md border border-subtle bg-surface text-content px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40"
              @paste="handlePaste"
            />

            <div class="flex items-center justify-between mt-3">
              <label
                v-if="isSupportOrAdmin"
                class="inline-flex items-center gap-2 text-xs text-muted cursor-pointer"
              >
                <input
                  v-model="isInternal"
                  type="checkbox"
                  class="rounded border-subtle text-primary"
                >
                Nota interna (solo visible para Soporte/Admin)
              </label>
              <div v-else />

              <HdButton
                variant="primary"
                :disabled="submitting || (!newComment.trim() && selectedFiles.length === 0)"
                @click="submitComment"
              >
                {{ submitting ? 'Enviando...' : 'Enviar Mensaje' }}
              </HdButton>
            </div>
          </div>
        </HdCard>
      </div>

      <!-- Columna Lateral: Detalles, Asignación y Actividad -->
      <div class="space-y-5">
        <HdCard :no-padding="false">
          <h3 class="text-base font-brand font-semibold text-content mb-4">
            Detalles del Ticket
          </h3>
          <div class="space-y-4 text-sm font-body">
            <div>
              <span class="text-muted block mb-1 text-xs">Asignado a:</span>
              <select
                v-if="isSupportOrAdmin && agents.length > 0"
                :value="ticket.assigned_to || ''"
                :disabled="updatingTicket"
                class="w-full text-sm border border-subtle bg-surface text-content rounded px-2.5 py-1.5"
                @change="updateTicketField({ assigned_to: Number($event.target.value) })"
              >
                <option value="" disabled>
                  Sin Asignar
                </option>
                <option
                  v-for="ag in agents"
                  :key="ag.id"
                  :value="ag.id"
                >
                  {{ ag.name }}
                </option>
              </select>
              <span
                v-else
                class="font-medium text-content"
              >{{ ticket.assigned_user?.name || 'Sin Asignar' }}</span>
            </div>

            <div>
              <span class="text-muted block mb-1 text-xs">Estado:</span>
              <select
                v-if="isSupportOrAdmin && statuses.length > 0"
                :value="ticket.status_id"
                :disabled="updatingTicket"
                class="w-full text-sm border border-subtle bg-surface text-content rounded px-2.5 py-1.5"
                @change="updateTicketField({ status_id: Number($event.target.value) })"
              >
                <option
                  v-for="st in statuses"
                  :key="st.id"
                  :value="st.id"
                >
                  {{ st.name }}
                </option>
              </select>
              <span
                v-else
                class="font-medium text-content"
              >{{ ticket.status?.name || 'Abierto' }}</span>
            </div>

            <div>
              <span class="text-muted block mb-1 text-xs">Prioridad:</span>
              <select
                v-if="isSupportOrAdmin && priorities.length > 0"
                :value="ticket.priority_id || ''"
                :disabled="updatingTicket"
                class="w-full text-sm border border-subtle bg-surface text-content rounded px-2.5 py-1.5"
                @change="updateTicketField({ priority_id: Number($event.target.value) })"
              >
                <option value="" disabled>
                  Seleccionar prioridad...
                </option>
                <option
                  v-for="pr in priorities"
                  :key="pr.id"
                  :value="pr.id"
                >
                  {{ pr.name }}
                </option>
              </select>
              <span
                v-else
                class="font-medium text-content"
              >{{ ticket.priority?.name || 'Normal' }}</span>
            </div>
          </div>
        </HdCard>

        <!-- Calificación de Atención (CSAT) -->
        <HdCard
          v-if="isClosedOrResolved && (ticket.satisfaction_rating || isTicketOwner)"
          :no-padding="false"
        >
          <h3 class="text-base font-brand font-semibold text-content mb-2">
            Calificación de Atención
          </h3>
          <div v-if="ticket.satisfaction_rating">
            <div class="flex items-center gap-1 text-warning text-xl mb-1">
              <span
                v-for="star in 5"
                :key="star"
              >{{ star <= ticket.satisfaction_rating ? '★' : '☆' }}</span>
              <span class="text-xs text-muted ml-2">({{ ticket.satisfaction_rating }}/5)</span>
            </div>
            <p
              v-if="ticket.satisfaction_comment"
              class="text-xs text-muted italic mt-1"
            >
              "{{ ticket.satisfaction_comment }}"
            </p>
          </div>
          <div
            v-else-if="isTicketOwner"
            class="space-y-3"
          >
            <p class="text-xs text-muted">
              ¿Qué te pareció la atención recibida en este ticket?
            </p>
            <div class="flex items-center gap-1 text-2xl">
              <button
                v-for="star in 5"
                :key="star"
                type="button"
                class="focus:outline-none transition-transform hover:scale-110"
                :class="star <= ratingValue ? 'text-warning' : 'text-muted/40'"
                @click="ratingValue = star"
              >
                ★
              </button>
            </div>
            <textarea
              v-model="ratingComment"
              rows="2"
              placeholder="Comentario opcional..."
              class="w-full rounded-md border border-subtle bg-surface text-content px-2.5 py-1.5 text-xs"
            />
            <HdButton
              variant="primary"
              size="sm"
              class="w-full"
              :disabled="submittingRating"
              @click="submitRating"
            >
              {{ submittingRating ? 'Enviando...' : 'Enviar Calificación' }}
            </HdButton>
          </div>
        </HdCard>

        <!-- Timeline de Actividad -->
        <HdCard :no-padding="false">
          <h3 class="text-base font-brand font-semibold text-content mb-3">
            Historial de Cambios
          </h3>
          <div
            v-if="activities.length === 0"
            class="text-muted text-xs italic"
          >
            No hay actividad registrada.
          </div>
          <div class="space-y-3 max-h-72 overflow-y-auto">
            <div
              v-for="activity in activities"
              :key="activity.id"
              class="text-xs border-l-2 border-primary pl-3 py-1"
            >
              <p class="font-medium text-content">
                {{ activity.causer ? activity.causer.name : 'Sistema' }}
                <span class="text-muted font-normal">- {{ activity.description }}</span>
              </p>
              <p class="text-[11px] text-muted mt-0.5">
                {{ new Date(activity.created_at).toLocaleString() }}
              </p>
            </div>
          </div>
        </HdCard>
      </div>
    </div>

    <!-- Lightbox para imágenes -->
    <div
      v-if="lightboxImage"
      class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4"
      @click="lightboxImage = null"
    >
      <img
        :src="lightboxImage"
        class="max-w-full max-h-[90vh] rounded shadow-modal"
      >
    </div>
  </div>
</template>

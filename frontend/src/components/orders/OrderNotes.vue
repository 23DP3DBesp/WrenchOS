<script setup>
import { computed, onMounted, onUnmounted, ref, useId, watch } from 'vue'
import { useDraft } from '../../services/useDraft'
import DraftNotice from '../common/DraftNotice.vue'
import { notesApi } from '../../services/notes'
import { currentUser } from '../../services/auth'
import { localeTag } from '../../services/preferences'
const props = defineProps({ orderId: { type: Number, required: true } })
const emit = defineEmits(['busy'])
const uid = useId()
const body = ref(''),
  notes = ref([]),
  page = ref(1),
  lastPage = ref(1)
const loading = ref(false),
  saving = ref(false),
  removing = ref(null),
  confirming = ref(null)
const error = ref(''),
  notice = ref('')
const localDraft = useDraft(`note:${props.orderId}`, body)
defineExpose({ focus: () => document.getElementById(`${uid}-body`)?.focus() })
const mutating = computed(() => saving.value || removing.value !== null)
let controller,
  mounted = true
watch(
  () => !!body.value.trim() || mutating.value || confirming.value !== null,
  (value) => emit('busy', value),
)
const date = (value) =>
  new Date(value).toLocaleString(localeTag(), { dateStyle: 'medium', timeStyle: 'short' })
const canDelete = (note) =>
  currentUser.value?.role === 'Admin' || currentUser.value?.id === note.user_id
async function load(target = 1) {
  controller?.abort()
  controller = new AbortController()
  const request = controller
  loading.value = true
  error.value = ''
  try {
    const result = await notesApi.list(props.orderId, target, request.signal)
    if (!request.signal.aborted) {
      notes.value = result.data
      page.value = result.current_page
      lastPage.value = result.last_page
    }
  } catch {
    if (!request.signal.aborted) error.value = 'Could not load notes. Try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
function changePage(target) {
  confirming.value = null
  load(target)
}
async function save() {
  if (mutating.value || loading.value || !body.value.trim()) return
  saving.value = true
  error.value = ''
  notice.value = ''
  try {
    await notesApi.create(props.orderId, body.value.trim())
    if (!mounted) return
    body.value = ''
    localDraft.clear()
    notice.value = 'Note added.'
    await load()
  } catch {
    if (mounted)
      error.value =
        'Could not save the note. Your text is preserved. Check the list before retrying.'
  } finally {
    if (mounted) saving.value = false
  }
}
async function remove(note) {
  if (mutating.value || loading.value) return
  removing.value = note.id
  error.value = ''
  notice.value = ''
  try {
    await notesApi.remove(props.orderId, note.id)
    if (!mounted) return
    confirming.value = null
    notice.value = 'Note deleted.'
    await load(notes.value.length === 1 && page.value > 1 ? page.value - 1 : page.value)
  } catch {
    if (mounted)
      error.value = 'Could not delete the note. Refresh the list and check your permissions.'
  } finally {
    if (mounted) removing.value = null
  }
}
onMounted(() => load())
onUnmounted(() => {
  mounted = false
  controller?.abort()
  emit('busy', false)
})
</script>
<template>
  <section class="card order-notes" :aria-labelledby="`${uid}-heading`">
    <header class="card-heading">
      <div>
        <h2 :id="`${uid}-heading`">{{ $t('Internal notes') }}</h2>
        <p class="notes-caption">{{ $t('Only workshop staff can see these notes.') }}</p>
      </div>
    </header>
    <DraftNotice
      :restored="localDraft.restored.value"
      :saved="localDraft.saved.value"
      :unavailable="localDraft.unavailable.value"
    />
    <form class="note-form" :aria-busy="saving" @submit.prevent="save">
      <label :for="`${uid}-body`">{{ $t('New note') }}</label>
      <textarea
        :id="`${uid}-body`"
        v-model="body"
        rows="3"
        maxlength="5000"
        required
        :disabled="mutating"
        :aria-describedby="`${uid}-limit`"
      />
      <div class="note-form-footer">
        <small :id="`${uid}-limit`">{{ body.length }} / 5000</small
        ><button
          type="submit"
          class="button secondary"
          :disabled="mutating || loading || !body.trim()"
        >
          {{ $t(saving ? 'Saving…' : 'Add note') }}
        </button>
      </div>
    </form>
    <p v-if="error" class="notes-error" role="alert">
      {{ $t(error) }}
      <button
        type="button"
        class="button secondary"
        :disabled="mutating || loading"
        @click="load(page)"
      >
        {{ $t('Refresh') }}
      </button>
    </p>
    <Transition name="feedback"
      ><p v-if="notice" :key="notice" class="save-feedback" role="status">
        {{ $t(notice) }}
      </p></Transition
    >
    <p v-if="loading" role="status">{{ $t('Loading notes…') }}</p>
    <p v-else-if="!notes.length && !error" class="notes-caption">
      {{ $t('No notes yet. Record observations and decisions here.') }}
    </p>
    <ul class="notes-list" :aria-busy="loading">
      <li v-for="note in notes" :key="note.id">
        <div class="note-meta">
          <strong>{{ note.author_name }}</strong
          ><time :datetime="note.created_at">{{ date(note.created_at) }}</time
          ><button
            v-if="canDelete(note)"
            type="button"
            class="button secondary"
            :disabled="mutating || loading"
            :aria-label="$t('Delete note by {author}', { author: note.author_name })"
            @click="confirming = note.id"
          >
            {{ $t('Delete') }}
          </button>
        </div>
        <p class="note-body">{{ note.body }}</p>
        <div v-if="confirming === note.id" class="note-confirm">
          <p>{{ $t('Delete this note? This cannot be undone.') }}</p>
          <button
            type="button"
            class="button secondary"
            :disabled="mutating || loading"
            @click="remove(note)"
          >
            {{ $t(removing === note.id ? 'Deleting…' : 'Delete') }}</button
          ><button
            type="button"
            class="button secondary"
            :disabled="mutating"
            @click="confirming = null"
          >
            {{ $t('Cancel') }}
          </button>
        </div>
      </li>
    </ul>
    <nav v-if="lastPage > 1" class="note-pages" :aria-label="$t('Notes pages')">
      <button
        class="button secondary"
        :disabled="page === 1 || loading || mutating"
        @click="changePage(page - 1)"
      >
        {{ $t('Previous') }}</button
      ><span>{{ page }} / {{ lastPage }}</span
      ><button
        class="button secondary"
        :disabled="page === lastPage || loading || mutating"
        @click="changePage(page + 1)"
      >
        {{ $t('Next') }}
      </button>
    </nav>
  </section>
</template>
<style scoped>
.order-notes {
  display: grid;
  gap: 16px;
}
.notes-caption {
  color: var(--muted);
  font-size: 13px;
  margin-top: 8px;
}
.note-form {
  display: grid;
  gap: 8px;
}
.note-form label {
  font-size: 13px;
  color: var(--muted);
}
.note-form textarea {
  width: 100%;
  min-height: 96px;
  resize: vertical;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: 6px;
  line-height: 1.5;
}
.note-form-footer,
.note-meta,
.note-pages {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}
.note-form-footer small,
.note-meta time {
  font-size: 12px;
  color: var(--muted);
}
.notes-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  gap: 16px;
}
.notes-list li {
  border-top: 0.5px solid var(--border);
  padding-top: 16px;
  min-width: 0;
}
.note-meta {
  flex-wrap: wrap;
  justify-content: flex-start;
  font-size: 13px;
}
.note-meta .button {
  margin-left: auto;
}
.note-body {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  margin-top: 12px;
  font-size: 14px;
  line-height: 1.5;
}
.note-confirm {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
  margin-top: 12px;
  padding: 12px;
  background: var(--elevated);
  border: 1px solid var(--border);
  border-radius: 6px;
}
.note-confirm p {
  flex-basis: 100%;
  font-size: 13px;
}
.notes-error {
  font-size: 13px;
  line-height: 1.5;
}
</style>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { partsApi } from '../../services/parts'
import { money } from '../../services/format'
import AppIcon from '../common/AppIcon.vue'
const props = defineProps({ orderId: { type: Number, required: true } })
const emit = defineEmits(['busy'])
const parts = ref([])
const loading = ref(true)
const loadError = ref('')
const error = ref('')
const notice = ref('')
const fields = ref({})
const editingId = ref(null)
const showForm = ref(false)
const saving = ref(false)
const deletingId = ref(null)
const confirmingId = ref(null)
const form = ref(null)
const addButton = ref(null)
const busy = computed(() => saving.value || deletingId.value !== null)
const blank = () => ({
  name: '',
  purchase_price: '',
  customer_price: '',
  part_number: '',
  note: '',
})
const draft = ref(blank())
let mounted = true
let controller
watch(
  () => busy.value || showForm.value,
  (value) => emit('busy', value),
)
async function load() {
  if (busy.value) return
  controller?.abort()
  const request = new AbortController()
  controller = request
  loading.value = true
  loadError.value = ''
  try {
    const result = await partsApi.list(props.orderId, request.signal)
    if (!request.signal.aborted) parts.value = result
  } catch {
    if (!request.signal.aborted) loadError.value = 'Could not load parts. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
async function open(part = null) {
  if (busy.value) return
  editingId.value = part?.id ?? null
  draft.value = part
    ? {
        name: part.name,
        purchase_price: part.purchase_price,
        customer_price: part.customer_price,
        part_number: part.part_number ?? '',
        note: part.note ?? '',
      }
    : blank()
  fields.value = {}
  error.value = ''
  notice.value = ''
  confirmingId.value = null
  showForm.value = true
  await nextTick()
  form.value?.querySelector('input')?.focus()
}
async function close() {
  if (busy.value) return
  showForm.value = false
  fields.value = {}
  error.value = ''
  await nextTick()
  addButton.value?.focus()
}
async function save() {
  if (busy.value) return
  saving.value = true
  fields.value = {}
  error.value = ''
  notice.value = ''
  const id = editingId.value
  try {
    const payload = {
      ...draft.value,
      part_number: draft.value.part_number || null,
      note: draft.value.note || null,
    }
    const part = id
      ? await partsApi.update(props.orderId, id, payload)
      : await partsApi.create(props.orderId, payload)
    if (!mounted) return
    parts.value = id
      ? parts.value.map((item) => (item.id === id ? part : item))
      : [part, ...parts.value]
    showForm.value = false
    notice.value = id ? 'Part updated.' : 'Part added.'
  } catch (failure) {
    if (!mounted) return
    fields.value = failure.response?.data?.errors ?? {}
    error.value =
      failure.response?.status === 422
        ? 'Please check the highlighted fields.'
        : 'Could not save the part. Your entries are preserved. Refresh the list before retrying if the connection was interrupted.'
  } finally {
    if (mounted) {
      saving.value = false
      await nextTick()
      if (showForm.value) form.value?.querySelector('[aria-invalid="true"]')?.focus()
      else addButton.value?.focus()
    }
  }
}
async function askDelete(part) {
  if (busy.value) return
  confirmingId.value = part.id
  error.value = ''
  notice.value = ''
  await nextTick()
  document.getElementById(`cancel-part-${part.id}`)?.focus()
}
async function cancelDelete(id) {
  confirmingId.value = null
  await nextTick()
  document.getElementById(`delete-part-${id}`)?.focus()
}
async function remove(part) {
  if (busy.value) return
  deletingId.value = part.id
  error.value = ''
  notice.value = ''
  try {
    await partsApi.remove(props.orderId, part.id)
    if (!mounted) return
    parts.value = parts.value.filter((item) => item.id !== part.id)
    if (editingId.value === part.id) showForm.value = false
    confirmingId.value = null
    notice.value = 'Part deleted.'
  } catch {
    if (mounted)
      error.value = 'Could not delete the part. Refresh the list to check its current state.'
  } finally {
    if (mounted) {
      deletingId.value = null
      await nextTick()
      if (confirmingId.value === null) addButton.value?.focus()
    }
  }
}
onMounted(load)
onUnmounted(() => {
  mounted = false
  controller?.abort()
  emit('busy', false)
})
</script>
<template>
  <section class="card order-parts" aria-labelledby="parts-heading" :aria-busy="loading || busy">
    <header class="card-heading">
      <div>
        <h2 id="parts-heading">
          {{ $t('Parts') }}
          <span v-if="!loading && !loadError" class="parts-count">{{ parts.length }}</span>
        </h2>
        <p class="parts-caption">{{ $t('Parts purchased or used for this repair.') }}</p>
      </div>
      <button
        ref="addButton"
        type="button"
        class="button primary"
        :disabled="busy || showForm || loading || !!loadError"
        :aria-expanded="showForm"
        aria-controls="part-editor"
        @click="open()"
      >
        <AppIcon name="plus" />{{ $t('Add part') }}
      </button>
    </header>
    <Transition name="reveal">
      <form
        v-if="showForm"
        id="part-editor"
        ref="form"
        class="part-editor"
        @submit.prevent="save"
        @keydown.esc.stop.prevent="close"
      >
        <h3>{{ $t(editingId ? 'Edit part' : 'Add part') }}</h3>
        <fieldset :disabled="busy" class="part-fields">
          <legend class="sr-only">{{ $t('Part information') }}</legend>
          <div class="client-field part-wide">
            <label for="part-name">{{ $t('Part name') }} *</label
            ><input
              id="part-name"
              v-model.trim="draft.name"
              maxlength="255"
              required
              :aria-invalid="!!fields.name"
              :aria-describedby="fields.name ? 'part-name-error' : undefined"
            /><span v-if="fields.name" id="part-name-error" class="field-error">{{
              $error(fields.name[0])
            }}</span>
          </div>
          <div
            v-for="field in [
              { name: 'purchase_price', label: 'Purchase price (€)' },
              { name: 'customer_price', label: 'Customer price (€)' },
            ]"
            :key="field.name"
            class="client-field"
          >
            <label :for="`part-${field.name}`">{{ $t(field.label) }} *</label
            ><input
              :id="`part-${field.name}`"
              v-model="draft[field.name]"
              type="number"
              min="0"
              max="999999.99"
              step="0.01"
              inputmode="decimal"
              required
              :aria-invalid="!!fields[field.name]"
              :aria-describedby="fields[field.name] ? `part-${field.name}-error` : undefined"
            /><span
              v-if="fields[field.name]"
              :id="`part-${field.name}-error`"
              class="field-error"
              >{{ $error(fields[field.name][0]) }}</span
            >
          </div>
          <div class="client-field part-wide">
            <label for="part-number"
              >{{ $t('Part number') }} <small>{{ $t('Optional') }}</small></label
            ><input
              id="part-number"
              v-model.trim="draft.part_number"
              maxlength="100"
              :aria-invalid="!!fields.part_number"
              :aria-describedby="fields.part_number ? 'part-number-error' : undefined"
            /><span v-if="fields.part_number" id="part-number-error" class="field-error">{{
              $error(fields.part_number[0])
            }}</span>
          </div>
          <div class="client-field part-wide">
            <label for="part-note"
              >{{ $t('Part note') }} <small>{{ $t('Optional') }}</small></label
            ><textarea
              id="part-note"
              v-model.trim="draft.note"
              rows="2"
              maxlength="2000"
              :aria-invalid="!!fields.note"
              :aria-describedby="fields.note ? 'part-note-error' : undefined"
            /><span v-if="fields.note" id="part-note-error" class="field-error">{{
              $error(fields.note[0])
            }}</span>
          </div>
        </fieldset>
        <p class="parts-caption">
          {{ $t('Set both prices manually. No automatic markup is applied.') }}
        </p>
        <div class="part-actions">
          <button type="button" class="button secondary" :disabled="busy" @click="close">
            {{ $t('Cancel') }}</button
          ><button type="submit" class="button primary" :disabled="busy">
            <span v-if="saving" class="busy-spinner" aria-hidden="true"></span
            >{{ $t(saving ? 'Saving…' : 'Save part') }}
          </button>
        </div>
      </form>
    </Transition>
    <Transition name="feedback"
      ><p v-if="notice" :key="notice" class="save-feedback" role="status">
        <AppIcon name="check" />{{ $t(notice) }}
      </p></Transition
    >
    <p v-if="error" class="field-error" role="alert">
      {{ $t(error) }}
      <button
        v-if="!Object.keys(fields).length"
        type="button"
        class="button secondary"
        :disabled="busy"
        @click="load"
      >
        {{ $t('Refresh') }}
      </button>
    </p>
    <div v-if="loading" class="empty-block" role="status">{{ $t('Loading parts…') }}</div>
    <div v-else-if="loadError" class="empty-block" role="alert">
      <span>{{ $t(loadError) }}</span
      ><button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <template v-else>
      <div v-if="!parts.length && !showForm" class="empty-block compact-empty">
        <AppIcon name="wrench" /><strong>{{ $t('No parts added yet') }}</strong
        ><span>{{ $t('Record the part and both prices when it is purchased or used.') }}</span>
      </div>
      <TransitionGroup name="part-list" tag="ul" class="parts-list">
        <li v-for="part in parts" :key="part.id" class="part-item">
          <div class="part-item-heading">
            <div>
              <h3>{{ part.name }}</h3>
              <small v-if="part.part_number">{{ $t('Part number') }}: {{ part.part_number }}</small>
            </div>
            <div class="part-actions">
              <button
                type="button"
                class="button secondary"
                :disabled="busy || showForm"
                :aria-label="$t('Edit part {name}', { name: part.name })"
                @click="open(part)"
              >
                {{ $t('Edit') }}</button
              ><button
                :id="`delete-part-${part.id}`"
                type="button"
                class="button danger"
                :disabled="busy || showForm"
                :aria-label="$t('Delete part {name}', { name: part.name })"
                @click="askDelete(part)"
              >
                {{ $t('Delete') }}
              </button>
            </div>
          </div>
          <dl class="part-prices">
            <div>
              <dt>{{ $t('Purchase price') }}</dt>
              <dd>{{ money(part.purchase_price) }}</dd>
            </div>
            <div>
              <dt>{{ $t('Customer price') }}</dt>
              <dd>{{ money(part.customer_price) }}</dd>
            </div>
            <div>
              <dt>{{ $t('Part margin') }}</dt>
              <dd>{{ money(part.margin) }}</dd>
            </div>
          </dl>
          <p v-if="part.note" class="part-note">{{ part.note }}</p>
          <Transition name="reveal"
            ><div
              v-if="confirmingId === part.id"
              class="part-confirm"
              role="group"
              :aria-label="$t('Delete part {name}', { name: part.name })"
            >
              <p>{{ $t('Delete this part? This cannot be undone.') }}</p>
              <div class="part-actions">
                <button
                  :id="`cancel-part-${part.id}`"
                  type="button"
                  class="button secondary"
                  :disabled="busy"
                  @click="cancelDelete(part.id)"
                >
                  {{ $t('Cancel') }}</button
                ><button type="button" class="button danger" :disabled="busy" @click="remove(part)">
                  {{ $t(deletingId === part.id ? 'Deleting…' : 'Confirm deletion') }}
                </button>
              </div>
            </div></Transition
          >
        </li>
      </TransitionGroup>
      <p v-if="parts.length" class="card-footnote">
        {{ $t('Purchase prices and margins are internal workshop information.') }}
      </p>
    </template>
  </section>
</template>
<style scoped>
.order-parts {
  grid-column: 1/-1;
}
.parts-count {
  color: var(--muted);
  font-size: 12px;
  font-weight: 400;
  margin-left: 6px;
}
.parts-caption {
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
  margin: 6px 0 0;
}
.card-heading {
  align-items: flex-start;
  flex-wrap: wrap;
}
.card-heading > .button {
  flex-shrink: 0;
}
.part-editor {
  padding: 18px;
  background: var(--surface-soft);
  border: 1px solid var(--border);
  border-radius: 9px;
  margin-bottom: 18px;
}
h3 {
  font-size: 14px;
  margin: 0;
  overflow-wrap: anywhere;
}
.part-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  border: 0;
  padding: 0;
  margin: 18px 0;
  min-width: 0;
}
.part-wide {
  grid-column: 1/-1;
}
textarea {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 7px;
  resize: vertical;
  min-width: 0;
}
.part-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  flex-wrap: wrap;
}
.part-editor > .part-actions {
  margin-top: 16px;
}
.parts-list {
  padding: 0;
  margin: 0;
  list-style: none;
  position: relative;
}
.part-item {
  border-top: 1px solid var(--border);
  padding: 18px 0;
}
.part-item-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}
.part-item-heading small {
  display: block;
  margin-top: 5px;
  overflow-wrap: anywhere;
}
.part-prices {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin: 18px 0 0;
}
.part-prices dt {
  font-size: 11px;
  color: var(--muted);
  line-height: 1.5;
}
.part-prices dd {
  margin: 6px 0 0;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  overflow-wrap: anywhere;
}
.part-note {
  color: var(--muted);
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  font-size: 12px;
  line-height: 1.7;
  margin-top: 14px;
}
.part-confirm {
  margin-top: 14px;
  padding: 14px;
  background: var(--surface-soft);
  border: 1px solid var(--border);
  border-radius: 8px;
}
.part-confirm p {
  font-size: 13px;
  margin-bottom: 12px;
}
.field-error {
  color: #b42318;
  font-size: 12px;
  line-height: 1.6;
}
:global([data-theme='dark']) .field-error {
  color: #ff9c95;
}
@media (max-width: 600px) {
  .part-item-heading {
    flex-direction: column;
  }
  .part-item-heading > .part-actions {
    align-self: flex-end;
  }
  .part-editor {
    padding: 14px;
  }
  .part-fields {
    grid-template-columns: minmax(0, 1fr);
  }
  .part-prices {
    gap: 8px;
  }
}
</style>

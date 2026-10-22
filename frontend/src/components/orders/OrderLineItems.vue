<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch, useId } from 'vue'
import api from '../../services/api'
import { useDraft } from '../../services/useDraft'
import DraftNotice from '../common/DraftNotice.vue'
import { labourApi } from '../../services/labour'
import { t } from '../../services/preferences'
import { partsApi } from '../../services/parts'
import { money } from '../../services/format'
import AppIcon from '../common/AppIcon.vue'
const props = defineProps({
  orderId: { type: Number, required: true },
  kind: { type: String, default: 'parts' },
  readOnly: { type: Boolean, default: false },
})
const uid = useId()
const fieldId = (value) => `${uid}-${value}`
const isLabour = props.kind === 'labour'
const itemsApi = isLabour ? labourApi : partsApi
const priceFields = isLabour
  ? [{ name: 'customer_price', label: 'Customer price (€)' }]
  : [
      { name: 'purchase_price', label: 'Purchase price (€)' },
      { name: 'customer_price', label: 'Customer price (€)' },
    ]

const labourLabels = {
  Parts: 'Labour',
  'Parts purchased or used for this repair.': 'Work performed for this repair.',
  'Add part': 'Add work item',
  'Edit part': 'Edit work item',
  'Save part': 'Save work item',
  'Part information': 'Work information',
  'Part name': 'Work name',
  'Part note': 'Work note',
  'Part updated.': 'Work updated.',
  'Part added.': 'Work added.',
  'Part deleted.': 'Work deleted.',
  'Could not load parts. Please try again.': 'Could not load work items. Please try again.',
  'Could not save the part. Your entries are preserved. Refresh the list before retrying if the connection was interrupted.':
    'Could not save the work item. Your entries are preserved. Refresh the list before retrying if the connection was interrupted.',
  'Could not delete the part. Refresh the list to check its current state.':
    'Could not delete the work item. Refresh the list to check its current state.',
  'Loading parts…': 'Loading work items…',
  'No parts added yet': 'No work items added yet',
  'Record the part and both prices when it is purchased or used.':
    'Record completed work and its customer price.',
  'Edit part {name}': 'Edit work item {name}',
  'Delete part {name}': 'Delete work item {name}',
  'Delete this part? This cannot be undone.': 'Delete this work item? This cannot be undone.',
  'Set both prices manually. No automatic markup is applied.':
    'Enter a fixed customer price. No hourly rate or duration is required.',
}
const ui = (key, values) => t(isLabour ? labourLabels[key] || key : key, values)
const emit = defineEmits(['busy', 'changed'])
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
  warranty_days: '',
})
const draft = ref(blank())
const editorDraft = ref({ editingId: null, fields: blank() })
const localDraft = useDraft(
  `line:${props.orderId}:${props.kind}`,
  editorDraft,
  () => showForm.value,
)
if (localDraft.restored.value) {
  editingId.value = editorDraft.value.editingId
  draft.value = { ...blank(), ...editorDraft.value.fields }
  showForm.value = true
}
watch(
  [draft, editingId],
  () => {
    if (showForm.value)
      editorDraft.value = { editingId: editingId.value, fields: { ...draft.value } }
  },
  { deep: true, flush: 'sync' },
)
const suggestions = ref([])
let suggestTimer, suggestRequest
watch(
  () => draft.value.name,
  (name) => {
    clearTimeout(suggestTimer)
    suggestRequest?.abort()
    suggestions.value = []
    if (!showForm.value || name.length < 2) return
    suggestTimer = setTimeout(async () => {
      const request = new AbortController()
      suggestRequest = request
      try {
        const { data } = await api.get('/item-suggestions', {
          params: { q: name, kind: isLabour ? 'labour' : 'parts' },
          signal: request.signal,
        })
        if (!request.signal.aborted) suggestions.value = data
      } catch {
        /* Suggestions are optional; manual entry remains available. */
      }
    }, 250)
  },
)
onUnmounted(() => {
  clearTimeout(suggestTimer)
  suggestRequest?.abort()
})
const templates = ref([]),
  templateId = ref(''),
  templatesError = ref(false)
async function loadTemplates() {
  if (!isLabour) return
  try {
    templates.value = (await api.get('/labour-templates')).data
  } catch {
    templatesError.value = true
  }
}
function applyTemplate() {
  const template = templates.value.find((item) => String(item.id) === templateId.value)
  if (!template) return
  draft.value.name = t(template.name)
  draft.value.customer_price = template.customer_price ?? ''
  draft.value.note = template.note || ''
}
defineExpose({ open })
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
    const result = await itemsApi.list(props.orderId, request.signal)
    if (!request.signal.aborted) parts.value = result
  } catch {
    if (!request.signal.aborted) loadError.value = 'Could not load parts. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
async function open(part = null) {
  if (busy.value) return
  if (!part && localDraft.saved.value)
    part = { id: editorDraft.value.editingId, ...editorDraft.value.fields }
  templateId.value = ''
  editingId.value = part?.id ?? null
  draft.value = part
    ? {
        name: part.name,
        purchase_price: part.purchase_price,
        customer_price: part.customer_price,
        part_number: part.part_number ?? '',
        note: part.note ?? '',
        warranty_days: part.warranty_days ?? '',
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
      ...(isLabour
        ? { name: draft.value.name, customer_price: draft.value.customer_price }
        : draft.value),
      ...(!isLabour ? { part_number: draft.value.part_number || null } : {}),
      note: draft.value.note || null,
      warranty_days: draft.value.warranty_days === '' ? null : Number(draft.value.warranty_days),
    }
    const part = id
      ? await itemsApi.update(props.orderId, id, payload)
      : await itemsApi.create(props.orderId, payload)
    if (!mounted) return
    parts.value = id
      ? parts.value.map((item) => (item.id === id ? part : item))
      : [part, ...parts.value]
    showForm.value = false
    localDraft.clear()
    editorDraft.value = { editingId: null, fields: blank() }
    notice.value = id ? 'Part updated.' : 'Part added.'
    emit('changed')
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
  document.getElementById(`${uid}-cancel-part-${part.id}`)?.focus()
}
async function cancelDelete(id) {
  confirmingId.value = null
  await nextTick()
  document.getElementById(`${uid}-delete-part-${id}`)?.focus()
}
async function remove(part) {
  if (busy.value) return
  deletingId.value = part.id
  error.value = ''
  notice.value = ''
  try {
    await itemsApi.remove(props.orderId, part.id)
    if (!mounted) return
    parts.value = parts.value.filter((item) => item.id !== part.id)
    if (editingId.value === part.id) showForm.value = false
    confirmingId.value = null
    notice.value = 'Part deleted.'
    emit('changed')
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
onMounted(() => {
  load()
  loadTemplates()
})
onUnmounted(() => {
  mounted = false
  controller?.abort()
  emit('busy', false)
})
</script>
<template>
  <section
    class="card order-parts"
    :aria-labelledby="fieldId('parts-heading')"
    :aria-busy="loading || busy"
  >
    <header class="card-heading">
      <div>
        <h2 :id="fieldId('parts-heading')">
          {{ ui('Parts') }}
          <span v-if="!loading && !loadError" class="parts-count">{{ parts.length }}</span>
        </h2>
        <p class="parts-caption">{{ ui('Parts purchased or used for this repair.') }}</p>
      </div>
      <button
        v-if="!props.readOnly"
        ref="addButton"
        type="button"
        class="button secondary"
        :disabled="busy || showForm || loading || !!loadError"
        :aria-expanded="showForm"
        :aria-controls="fieldId('part-editor')"
        @click="open()"
      >
        <AppIcon name="plus" />{{ localDraft.saved.value ? $t('Resume draft') : ui('Add part') }}
      </button>
    </header>
    <Transition name="reveal">
      <form
      v-if="showForm && !props.readOnly"
        :id="fieldId('part-editor')"
        ref="form"
        class="part-editor"
        @submit.prevent="save"
        @keydown.esc.stop.prevent="close"
      >
        <h3>{{ ui(editingId ? 'Edit part' : 'Add part') }}</h3>
        <DraftNotice
          :restored="localDraft.restored.value"
          :saved="localDraft.saved.value"
          :unavailable="localDraft.unavailable.value"
        />
        <fieldset :disabled="busy" class="part-fields">
          <legend class="sr-only">{{ ui('Part information') }}</legend>
          <div v-if="isLabour" class="client-field part-wide">
            <label :for="fieldId('template')">{{ $t('Work template · optional') }}</label
            ><select :id="fieldId('template')" v-model="templateId" @change="applyTemplate">
              <option value="">{{ $t('Enter manually') }}</option>
              <option v-for="template in templates" :key="template.id" :value="String(template.id)">
                {{ $t(template.name)
                }}{{
                  template.customer_price != null ? ' · ' + money(template.customer_price) : ''
                }}
              </option></select
            ><small v-if="templatesError">{{
              $t('Templates are unavailable. You can enter the work manually.')
            }}</small>
          </div>
          <div class="client-field part-wide">
            <label :for="fieldId('part-name')">{{ ui('Part name') }} *</label
            ><input
              :id="fieldId('part-name')"
              v-model.trim="draft.name"
              :list="fieldId('suggestions')"
              maxlength="255"
              required
              :aria-invalid="!!fields.name"
              :aria-describedby="fields.name ? fieldId('part-name-error') : undefined"
            /><datalist :id="fieldId('suggestions')">
              <option v-for="name in suggestions" :key="name" :value="name" /></datalist
            ><span v-if="fields.name" :id="fieldId('part-name-error')" class="field-error">{{
              $error(fields.name[0])
            }}</span>
          </div>
          <div class="client-field part-wide">
            <label :for="fieldId('warranty-days')"
              >{{ ui('Warranty (days)') }} <small>{{ ui('Optional') }}</small></label
            ><input
              :id="fieldId('warranty-days')"
              v-model="draft.warranty_days"
              type="number"
              min="1"
              max="3650"
              step="1"
              inputmode="numeric"
              :aria-invalid="!!fields.warranty_days"
              :aria-describedby="fields.warranty_days ? fieldId('warranty-days-error') : undefined"
            /><span v-if="fields.warranty_days" :id="fieldId('warranty-days-error')" class="field-error">{{ $error(fields.warranty_days[0]) }}</span>
          </div>
          <div v-for="field in priceFields" :key="field.name" class="client-field">
            <label :for="`${uid}-part-${field.name}`">{{ ui(field.label) }} *</label
            ><input
              :id="`${uid}-part-${field.name}`"
              v-model="draft[field.name]"
              type="number"
              min="0"
              max="999999.99"
              step="0.01"
              inputmode="decimal"
              required
              :aria-invalid="!!fields[field.name]"
              :aria-describedby="fields[field.name] ? `${uid}-part-${field.name}-error` : undefined"
            /><span
              v-if="fields[field.name]"
              :id="`${uid}-part-${field.name}-error`"
              class="field-error"
              >{{ $error(fields[field.name][0]) }}</span
            >
          </div>
          <div v-if="!isLabour" class="client-field part-wide">
            <label :for="fieldId('part-number')"
              >{{ ui('Part number') }} <small>{{ ui('Optional') }}</small></label
            ><input
              :id="fieldId('part-number')"
              v-model.trim="draft.part_number"
              maxlength="100"
              :aria-invalid="!!fields.part_number"
              :aria-describedby="fields.part_number ? fieldId('part-number-error') : undefined"
            /><span
              v-if="fields.part_number"
              :id="fieldId('part-number-error')"
              class="field-error"
              >{{ $error(fields.part_number[0]) }}</span
            >
          </div>
          <div class="client-field part-wide">
            <label :for="fieldId('part-note')"
              >{{ ui('Part note') }} <small>{{ ui('Optional') }}</small></label
            ><textarea
              :id="fieldId('part-note')"
              v-model.trim="draft.note"
              rows="2"
              maxlength="2000"
              :aria-invalid="!!fields.note"
              :aria-describedby="fields.note ? fieldId('part-note-error') : undefined"
            /><span v-if="fields.note" :id="fieldId('part-note-error')" class="field-error">{{
              $error(fields.note[0])
            }}</span>
          </div>
        </fieldset>
        <p class="parts-caption">
          {{ ui('Set both prices manually. No automatic markup is applied.') }}
        </p>
        <div class="part-actions">
          <button type="button" class="button secondary" :disabled="busy" @click="close">
            {{ ui('Cancel') }}</button
          ><button type="submit" class="button secondary" :disabled="busy">
            <span v-if="saving" class="busy-spinner" aria-hidden="true"></span
            >{{ ui(saving ? 'Saving…' : 'Save part') }}
          </button>
        </div>
      </form>
    </Transition>
    <Transition name="feedback"
      ><p v-if="notice" :key="notice" class="save-feedback" role="status">
        <AppIcon name="check" />{{ ui(notice) }}
      </p></Transition
    >
    <p v-if="error" class="field-error" role="alert">
      {{ ui(error) }}
      <button
        v-if="!Object.keys(fields).length"
        type="button"
        class="button secondary"
        :disabled="busy"
        @click="load"
      >
        {{ ui('Refresh') }}
      </button>
    </p>
    <div v-if="loading" class="empty-block" role="status">{{ ui('Loading parts…') }}</div>
    <div v-else-if="loadError" class="empty-block" role="alert">
      <span>{{ ui(loadError) }}</span
      ><button type="button" class="button secondary" @click="load">{{ ui('Retry') }}</button>
    </div>
    <template v-else>
      <div v-if="!parts.length && !showForm" class="empty-block compact-empty">
        <AppIcon name="wrench" /><strong>{{ ui('No parts added yet') }}</strong
        ><span>{{ ui('Record the part and both prices when it is purchased or used.') }}</span>
      </div>
      <TransitionGroup name="part-list" tag="ul" class="parts-list">
        <li v-for="part in parts" :key="part.id" class="part-item">
          <div class="part-item-heading">
            <div>
              <h3>{{ part.name }}</h3>
              <small v-if="part.part_number">{{ ui('Part number') }}: {{ part.part_number }}</small>
            </div>
            <div v-if="!props.readOnly" class="part-actions">
              <button
                type="button"
                class="button secondary"
                :disabled="busy || showForm"
                :aria-label="ui('Edit part {name}', { name: part.name })"
                @click="open(part)"
              >
                {{ ui('Edit') }}</button
              ><button
                :id="`${uid}-delete-part-${part.id}`"
                type="button"
                class="button danger"
                :disabled="busy || showForm"
                :aria-label="ui('Delete part {name}', { name: part.name })"
                @click="askDelete(part)"
              >
                {{ ui('Delete') }}
              </button>
            </div>
          </div>
          <dl class="part-prices">
            <div v-if="!isLabour">
              <dt v-if="!props.readOnly">{{ ui('Purchase price') }}</dt>
              <dd v-if="!props.readOnly">{{ money(part.purchase_price) }}</dd>
            </div>
            <div>
              <dt>{{ ui('Customer price') }}</dt>
              <dd>{{ money(part.customer_price) }}</dd>
            </div>
            <div v-if="!isLabour">
              <dt v-if="!props.readOnly">{{ ui('Part margin') }}</dt>
              <dd v-if="!props.readOnly">{{ money(part.margin) }}</dd>
            </div>
          </dl>
          <p v-if="part.note" class="part-note">{{ part.note }}</p>
          <p v-if="part.warranty_days" class="part-note">{{ ui('Warranty (days)') }}: {{ part.warranty_days }}</p>
          <Transition name="reveal"
            ><div
              v-if="confirmingId === part.id"
              class="part-confirm"
              role="group"
              :aria-label="ui('Delete part {name}', { name: part.name })"
            >
              <p>{{ ui('Delete this part? This cannot be undone.') }}</p>
              <div class="part-actions">
                <button
                  :id="`${uid}-cancel-part-${part.id}`"
                  type="button"
                  class="button secondary"
                  :disabled="busy"
                  @click="cancelDelete(part.id)"
                >
                  {{ ui('Cancel') }}</button
                ><button type="button" class="button danger" :disabled="busy" @click="remove(part)">
                  {{ ui(deletingId === part.id ? 'Deleting…' : 'Confirm deletion') }}
                </button>
              </div>
            </div></Transition
          >
        </li>
      </TransitionGroup>
      <p v-if="parts.length && !isLabour && !props.readOnly" class="card-footnote">
        {{ ui('Purchase prices and margins are internal workshop information.') }}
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
  border-radius: 6px;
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
  border-radius: 6px;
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
  font-weight: 590;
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
  border-radius: 6px;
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

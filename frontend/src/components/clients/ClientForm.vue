<script setup>
import { useUnsavedForm } from '../../services/useUnsavedForm'
import { nextTick, onMounted, ref } from 'vue'
import { clientsApi } from '../../services/clients'
const props = defineProps({ client: { type: Object, default: null } })
const emit = defineEmits(['saved', 'cancel'])
const form = ref({
  name: props.client?.name ?? '',
  phone: props.client?.phone ?? '',
  email: props.client?.email ?? '',
})
const unsaved = useUnsavedForm(() => form.value)
const busy = ref(false)
const errors = ref({})
const message = ref('')
const element = ref(null)
const fields = [
  {
    name: 'name',
    label: 'Full name',
    type: 'text',
    autocomplete: 'name',
    max: 255,
    required: true,
  },
  { name: 'phone', label: 'Phone', type: 'tel', autocomplete: 'tel', max: 40 },
  { name: 'email', label: 'Email', type: 'email', autocomplete: 'email', max: 255 },
]
onMounted(() => element.value?.querySelector('input')?.focus())
async function save() {
  if (busy.value) return
  busy.value = true
  errors.value = {}
  message.value = ''
  try {
    const payload = {
      name: form.value.name.trim(),
      phone: form.value.phone.trim() || null,
      email: form.value.email.trim() || null,
    }
    const client = props.client
      ? await clientsApi.update(props.client.id, payload)
      : await clientsApi.create(payload)
    unsaved.markSaved()
    emit('saved', client)
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {}
      message.value = 'Please check the highlighted fields.'
    } else if (error.response?.status === 404) {
      message.value = 'This client no longer exists. Your entries have been kept here.'
    } else {
      message.value =
        'Could not save the client. Your entries are still here. Check the client list before retrying if the connection was interrupted.'
    }
  } finally {
    busy.value = false
    await nextTick()
    element.value?.querySelector('[aria-invalid="true"]')?.focus()
  }
}
</script>
<template>
  <form ref="element" class="card client-form" :aria-busy="busy" @submit.prevent="save">
    <header class="card-heading">
      <h2>{{ $t('Contact information') }}</h2>
      <span class="eyebrow"> {{ $t('* Required') }} </span>
    </header>
    <div v-if="message" class="connection-error" role="alert">{{ $t(message) }}</div>
    <fieldset :disabled="busy" class="client-fields">
      <legend class="sr-only">{{ $t('Client contact details') }}</legend>
      <div v-for="field in fields" :key="field.name" class="client-field">
        <label :for="`client-${field.name}`"
          >{{ $t(field.label) }} <span v-if="field.required">*</span
          ><small v-else> {{ $t('Optional') }} </small></label
        >
        <input
          :id="`client-${field.name}`"
          v-model="form[field.name]"
          :type="field.type"
          :autocomplete="field.autocomplete"
          :maxlength="field.max"
          :required="field.required"
          :aria-invalid="!!errors[field.name]"
          :aria-describedby="errors[field.name] ? `client-${field.name}-error` : undefined"
        />
        <span v-if="errors[field.name]" :id="`client-${field.name}-error`" class="field-error">{{
          $error(errors[field.name][0])
        }}</span>
      </div>
    </fieldset>
    <p class="card-footnote">
      {{ $t('Add the contact details you have. You can update them at any time.') }}
    </p>
    <div class="client-form-actions">
      <button type="button" class="button secondary" :disabled="busy" @click="emit('cancel')">
        {{ $t('Cancel') }}
      </button>
      <button type="submit" class="button primary" :disabled="busy">
        {{ busy ? $t('Saving…') : client ? $t('Save changes') : $t('Create client') }}
      </button>
    </div>
  </form>
</template>

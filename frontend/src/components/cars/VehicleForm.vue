<script setup>
import { useUnsavedForm } from '../../services/useUnsavedForm'
import { nextTick, onMounted, ref } from 'vue'
import { vehiclesApi } from '../../services/vehicles'
import OwnerPicker from './OwnerPicker.vue'
const props = defineProps({
  vehicle: { type: Object, default: null },
  initialOwner: { type: Object, default: null },
})
const emit = defineEmits(['saved', 'cancel'])
const fields = [
  { name: 'make', label: 'Make', required: true, max: 100 },
  { name: 'model', label: 'Model', required: true, max: 100 },
  { name: 'plate', label: 'License plate', max: 32 },
  { name: 'vin', label: 'VIN / chassis number', max: 32 },
  { name: 'year', label: 'Year', type: 'number', min: 1886, max: new Date().getFullYear() + 1 },
  { name: 'mileage', label: 'Mileage (km)', type: 'number', min: 0, max: 9999999 },
  { name: 'fuel', label: 'Fuel', max: 40 },
]
const form = ref(Object.fromEntries(fields.map(({ name }) => [name, props.vehicle?.[name] ?? ''])))
const owner = ref(props.vehicle?.client ?? props.initialOwner)
const unsaved = useUnsavedForm(() => {
  return { form: form.value, owner: owner.value?.id }
})
const busy = ref(false)
const errors = ref({})
const message = ref('')
const element = ref(null)
onMounted(() => element.value?.querySelector('input')?.focus())
async function save() {
  if (busy.value) return
  busy.value = true
  errors.value = {}
  message.value = ''
  try {
    const payload = Object.fromEntries(
      fields.map(({ name, type }) => {
        const value = String(form.value[name]).trim()
        return [name, value === '' ? null : type === 'number' ? Number(value) : value]
      }),
    )
    payload.client_id = owner.value?.id ?? null
    const result = props.vehicle
      ? await vehiclesApi.update(props.vehicle.id, payload)
      : await vehiclesApi.create(payload)
    unsaved.markSaved()
    emit('saved', result)
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {}
      message.value = 'Please check the highlighted fields.'
    } else if (error.response?.status === 404) {
      message.value = 'This car no longer exists. Your entries have been kept here.'
    } else {
      message.value =
        'Could not save the car. Your entries are still here. Check the car list before retrying if the connection was interrupted.'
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
      <h2>{{ $t('Vehicle information') }}</h2>
      <span class="eyebrow"> {{ $t('* Required') }} </span>
    </header>
    <div v-if="message" class="connection-error" role="alert">{{ $t(message) }}</div>
    <fieldset :disabled="busy" class="client-fields vehicle-fields">
      <legend class="sr-only">{{ $t('Vehicle information') }}</legend>
      <div v-for="field in fields" :key="field.name" class="client-field">
        <label :for="`vehicle-${field.name}`"
          >{{ $t(field.label) }} <span v-if="field.required">*</span
          ><small v-else> {{ $t('Optional') }} </small></label
        >
        <input
          :id="`vehicle-${field.name}`"
          v-model="form[field.name]"
          :type="field.type || 'text'"
          :maxlength="field.type ? undefined : field.max"
          :min="field.min"
          :max="field.type ? field.max : undefined"
          :step="field.type ? 1 : undefined"
          :required="field.required"
          :aria-invalid="!!errors[field.name]"
          :aria-describedby="errors[field.name] ? `vehicle-${field.name}-error` : undefined"
        />
        <span v-if="errors[field.name]" :id="`vehicle-${field.name}-error`" class="field-error">{{
          $error(errors[field.name][0])
        }}</span>
      </div>
    </fieldset>
    <fieldset :disabled="busy" class="client-fields">
      <legend class="owner-legend">
        {{ $t('Owner') }} <small> {{ $t('Optional') }} </small>
      </legend>
      <OwnerPicker v-model="owner" />
      <span v-if="errors.client_id" class="field-error" role="alert"
        >{{ $error(errors.client_id[0]) }} {{ $t('Search and select the client again.') }}
      </span>
    </fieldset>
    <div class="client-form-actions">
      <button type="button" class="button secondary" :disabled="busy" @click="emit('cancel')">
        {{ $t('Cancel') }}
      </button>
      <button type="submit" class="button primary" :disabled="busy">
        {{ busy ? $t('Saving…') : vehicle ? $t('Save changes') : $t('Add car') }}
      </button>
    </div>
  </form>
</template>

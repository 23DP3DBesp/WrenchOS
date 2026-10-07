<script setup>
import { onUnmounted, ref, watch } from 'vue'
import { vehiclesApi } from '../../services/vehicles'
defineProps({ compact: Boolean, modelValue: { type: Object, default: null } })
const emit = defineEmits(['update:modelValue'])
const search = ref('')
const results = ref(null)
const loading = ref(false)
const error = ref('')
let controller
let activeQuery = ''
async function find(page = 1) {
  controller?.abort()
  const request = new AbortController()
  controller = request
  if (page === 1) activeQuery = search.value.trim()
  loading.value = true
  error.value = ''
  try {
    const value = await vehiclesApi.list({ q: activeQuery, page }, request.signal)
    if (!request.signal.aborted) results.value = value
  } catch {
    if (!request.signal.aborted) error.value = 'Could not load vehicles. Try searching again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
function select(vehicle) {
  emit('update:modelValue', vehicle)
  results.value = null
}
let searchTimer
watch(search, (value) => {
  clearTimeout(searchTimer)
  controller?.abort()
  results.value = null
  loading.value = false
  if (value.trim().length >= 2) searchTimer = setTimeout(() => find(), 250)
})
onUnmounted(() => {
  clearTimeout(searchTimer)
  controller?.abort()
})
</script>
<template>
  <div class="owner-picker">
    <div v-if="modelValue" class="selected-owner">
      <span
        ><strong>{{ `${modelValue.make} ${modelValue.model}` }}</strong
        ><small>{{ modelValue.plate || `Vehicle #${modelValue.id}` }}</small></span
      >
      <button type="button" class="button secondary" @click="select(null)">
        {{ $t('Use manual details') }}
      </button>
    </div>
    <p v-else-if="!compact" class="card-footnote">
      {{
        $t(
          'Select a saved car to use its vehicle and owner details, or enter the order details manually below.',
        )
      }}
    </p>
    <label for="order-vehicle-search"> {{ $t('Find a saved car') }} </label>
    <div class="owner-search">
      <input
        id="order-vehicle-search"
        v-model="search"
        maxlength="255"
        :placeholder="$t('Plate, VIN, make or model')"
        @keydown.enter.prevent="find()"
      />
      <button type="button" class="button secondary" :disabled="loading" @click="find()">
        {{ $t('Search') }}
      </button>
    </div>
    <p v-if="loading" role="status" class="card-footnote">{{ $t('Loading vehicles…') }}</p>
    <p v-else-if="error" role="alert" class="field-error">{{ $t(error) }}</p>
    <div v-else-if="results" class="owner-results">
      <p v-if="!results.data.length" class="card-footnote">
        {{ $t('No matching cars. Add a car in the Cars section, or use manual details below.') }}
      </p>
      <button
        v-for="vehicle in results.data"
        :key="vehicle.id"
        type="button"
        class="owner-option"
        @click="select(vehicle)"
      >
        <strong>{{ `${vehicle.make} ${vehicle.model}` }}</strong
        ><small>{{
          `${vehicle.plate || $t('No plate')} · ${vehicle.client?.name || $t('No owner')}`
        }}</small>
      </button>
      <div v-if="results.last_page > 1" class="owner-pages">
        <button
          type="button"
          class="button secondary"
          :disabled="results.current_page <= 1"
          @click="find(results.current_page - 1)"
        >
          {{ $t('Previous') }}
        </button>
        <span>{{ results.current_page }} / {{ results.last_page }}</span>
        <button
          type="button"
          class="button secondary"
          :disabled="results.current_page >= results.last_page"
          @click="find(results.current_page + 1)"
        >
          {{ $t('Next') }}
        </button>
      </div>
    </div>
  </div>
</template>

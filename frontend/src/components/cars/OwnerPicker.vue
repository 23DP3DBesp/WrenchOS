<script setup>
import { onUnmounted, ref, useId } from 'vue'
import { clientsApi } from '../../services/clients'
defineProps({ modelValue: { type: Object, default: null } })
const emit = defineEmits(['update:modelValue'])
const uid = useId()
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
    const value = await clientsApi.list({ q: activeQuery, page }, request.signal)
    if (!request.signal.aborted) results.value = value
  } catch {
    if (!request.signal.aborted) error.value = 'Could not load clients. Try searching again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
function select(client) {
  emit('update:modelValue', client)
  results.value = null
}
onUnmounted(() => controller?.abort())
</script>
<template>
  <div class="owner-picker">
    <div v-if="modelValue" class="selected-owner">
      <span
        ><strong>{{ modelValue.name }}</strong
        ><small>{{
          modelValue.phone || modelValue.email || `Client #${modelValue.id}`
        }}</small></span
      >
      <button type="button" class="button secondary" @click="select(null)">
        {{ $t('Unlink') }}
      </button>
    </div>
    <p v-else class="card-footnote">{{ $t('No owner linked. You can add one now or later.') }}</p>
    <label :for="`${uid}-owner-search`"> {{ $t('Find an existing client') }} </label>
    <div class="owner-search">
      <input
        :id="`${uid}-owner-search`"
        v-model="search"
        maxlength="255"
        :placeholder="$t('Name, phone or email')"
        @keydown.enter.prevent="find()"
      />
      <button type="button" class="button secondary" :disabled="loading" @click="find()">
        {{ $t('Search') }}
      </button>
    </div>
    <p v-if="loading" role="status" class="card-footnote">{{ $t('Loading clients…') }}</p>
    <p v-else-if="error" role="alert" class="field-error">{{ $t(error) }}</p>
    <div v-else-if="results" class="owner-results">
      <p v-if="!results.data.length" class="card-footnote">
        {{
          $t(
            'No matching clients. Create a client in the Clients section, or save this car without an owner.',
          )
        }}
      </p>
      <button
        v-for="client in results.data"
        :key="client.id"
        type="button"
        class="owner-option"
        @click="select(client)"
      >
        <strong>{{ client.name }}</strong
        ><small>{{ client.phone || client.email || `Client #${client.id}` }}</small>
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

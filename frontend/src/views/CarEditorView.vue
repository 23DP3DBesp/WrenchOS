<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { vehiclesApi } from '../services/vehicles'
import { clientsApi } from '../services/clients'
import VehicleForm from '../components/cars/VehicleForm.vue'
const route = useRoute()
const router = useRouter()
const vehicle = ref(null)
const initialOwner = ref(null)
const loading = ref(false)
const error = ref('')
const editing = computed(() => !!route.params.id)
let controller
async function load() {
  controller?.abort()
  vehicle.value = null
  initialOwner.value = null
  error.value = ''
  if (!editing.value && !route.query.client) {
    loading.value = false
    return
  }
  const request = new AbortController()
  controller = request
  loading.value = true
  try {
    if (editing.value) {
      const result = await vehiclesApi.get(route.params.id, request.signal)
      if (!request.signal.aborted) vehicle.value = result
    } else {
      const result = await clientsApi.get(route.query.client, request.signal)
      if (!request.signal.aborted) initialOwner.value = result
    }
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 404
          ? editing.value
            ? 'Car not found.'
            : 'The selected client no longer exists.'
          : 'Could not load this vehicle. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(() => [route.params.id, route.query.client], load, { immediate: true })
onUnmounted(() => controller?.abort())
function saved(value) {
  router.replace({ name: 'car-detail', params: { id: value.id } })
}
function cancel() {
  router.push(
    editing.value ? { name: 'car-detail', params: { id: route.params.id } } : { name: 'cars' },
  )
}
</script>
<template>
  <section class="client-editor">
    <RouterLink :to="{ name: 'cars' }" class="back-link"> {{ $t('← All cars') }} </RouterLink>
    <header class="resource-header">
      <div>
        <h1>{{ editing ? $t('Edit car') : $t('New car') }}</h1>
        <p>
          {{
            editing
              ? $t('Keep vehicle information up to date.')
              : $t('Register a vehicle and link it to an existing client.')
          }}
        </p>
      </div>
    </header>
    <div v-if="loading" class="card empty-block" role="status">{{ $t('Loading vehicle…') }}</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <strong>{{ $t(error) }}</strong
      ><button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <VehicleForm
      v-else
      :key="vehicle?.id || 'new'"
      :vehicle="vehicle"
      :initial-owner="initialOwner"
      @saved="saved"
      @cancel="cancel"
    />
  </section>
</template>

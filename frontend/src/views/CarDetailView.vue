<script setup>
import { onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { vehiclesApi } from '../services/vehicles'
import AppIcon from '../components/common/AppIcon.vue'
const route = useRoute()
const router = useRouter()
const car = ref(null)
const loading = ref(false)
const error = ref('')
const deleteError = ref('')
const deleting = ref(false)
let controller
async function load() {
  controller?.abort()
  const request = new AbortController()
  controller = request
  loading.value = true
  error.value = ''
  deleteError.value = ''
  car.value = null
  try {
    const result = await vehiclesApi.get(route.params.id, request.signal)
    if (!request.signal.aborted) car.value = result
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 404
          ? 'Car not found.'
          : 'Could not load this car. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(() => route.params.id, load, { immediate: true })
onUnmounted(() => controller?.abort())
async function remove() {
  if (deleting.value || !car.value) return
  const target = car.value
  if (
    !window.confirm(
      `Delete ${target.make} ${target.model} (${target.plate || 'no plate'})? This cannot be undone.`,
    )
  )
    return
  deleting.value = true
  deleteError.value = ''
  try {
    await vehiclesApi.remove(target.id)
    if (String(route.params.id) === String(target.id)) router.replace({ name: 'cars' })
  } catch {
    deleteError.value = 'Could not delete the car. Please try again.'
  } finally {
    deleting.value = false
  }
}
const details = [
  ['make', 'Make'],
  ['model', 'Model'],
  ['year', 'Year'],
  ['plate', 'License plate'],
  ['vin', 'VIN / chassis number'],
  ['fuel', 'Fuel'],
]
</script>
<template>
  <section>
    <RouterLink :to="{ name: 'cars' }" class="back-link">← All cars</RouterLink>
    <div v-if="loading" class="card empty-block" role="status">Loading car…</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <h1>{{ error }}</h1>
      <button type="button" class="button secondary" @click="load">Retry</button>
    </div>
    <template v-else-if="car">
      <header class="resource-header">
        <div>
          <span class="eyebrow">VEHICLE #{{ car.id }}</span>
          <h1>{{ car.make }} {{ car.model }}</h1>
          <p>
            {{ car.plate || 'No plate recorded' }} <span v-if="car.year"> · {{ car.year }}</span>
          </p>
        </div>
        <RouterLink
          v-if="!deleting"
          :to="{ name: 'car-edit', params: { id: car.id } }"
          class="button secondary"
          >Edit car</RouterLink
        >
      </header>
      <div class="client-detail-grid">
        <section class="card">
          <header class="card-heading">
            <h2>Vehicle information</h2>
            <AppIcon name="car" />
          </header>
          <dl class="client-contact">
            <template v-for="[key, label] in details" :key="key"
              ><dt>{{ label }}</dt>
              <dd>{{ car[key] ?? 'Not provided' }}</dd></template
            >
            <dt>Mileage</dt>
            <dd>
              {{
                car.mileage == null ? 'Not provided' : `${car.mileage.toLocaleString('en-GB')} km`
              }}
            </dd>
          </dl>
        </section>
        <section class="card">
          <header class="card-heading">
            <h2>Owner</h2>
            <AppIcon name="user" />
          </header>
          <dl v-if="car.client" class="client-contact">
            <dt>Name</dt>
            <dd>
              <RouterLink
                :to="{ name: 'client-detail', params: { id: car.client.id } }"
                class="owner-card-link"
                >{{ car.client.name }}</RouterLink
              >
            </dd>
            <dt>Phone</dt>
            <dd>{{ car.client.phone || 'Not provided' }}</dd>
            <dt>Email</dt>
            <dd>
              <a v-if="car.client.email" :href="`mailto:${car.client.email}`">{{
                car.client.email
              }}</a
              ><span v-else>Not provided</span>
            </dd>
          </dl>
          <div v-else class="empty-block compact-empty">
            <strong>No owner linked</strong><span>Edit this car to select an existing client.</span
            ><RouterLink :to="{ name: 'car-edit', params: { id: car.id } }" class="button secondary"
              >Link a client</RouterLink
            >
          </div>
        </section>
      </div>
      <section class="card vehicle-related">
        <header class="card-heading">
          <h2>Orders & service history</h2>
          <span class="soon-label">Coming soon</span>
        </header>
        <p class="card-footnote">
          Linked orders and completed repair history will be available in a future update.
        </p>
      </section>
      <div v-if="deleteError" class="connection-error" role="alert">{{ deleteError }}</div>
      <footer class="client-detail-footer">
        <span>Vehicle details stay available for future visits.</span
        ><button type="button" class="button danger" :disabled="deleting" @click="remove">
          {{ deleting ? 'Deleting…' : 'Delete car' }}
        </button>
      </footer>
    </template>
  </section>
</template>

<script setup>
import { t } from '../services/preferences'
import { onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { vehiclesApi } from '../services/vehicles'
import AppIcon from '../components/common/AppIcon.vue'
import VehicleOrders from '../components/cars/VehicleOrders.vue'
const route = useRoute()
const router = useRouter()
const car = ref(null)
const loading = ref(false)
const error = ref('')
const deleteError = ref('')
const deleting = ref(false)
const activeTab = ref('overview')
const tabs = [
  { id: 'overview', label: 'Overview' },
  { id: 'orders', label: 'Orders' },
  { id: 'history', label: 'Service history' },
]
function moveTab(event, index) {
  const directions = {
    ArrowRight: (index + 1) % tabs.length,
    ArrowLeft: (index + tabs.length - 1) % tabs.length,
    Home: 0,
    End: tabs.length - 1,
  }
  if (!(event.key in directions)) return
  event.preventDefault()
  activeTab.value = tabs[directions[event.key]].id
  document.getElementById(`car-tab-${activeTab.value}`)?.focus()
}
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
      t('Delete car {name}? This cannot be undone.', {
        name: `${target.make} ${target.model} (${target.plate || t('No plate')})`,
      }),
    )
  )
    return
  deleting.value = true
  deleteError.value = ''
  try {
    await vehiclesApi.remove(target.id)
    if (String(route.params.id) === String(target.id)) router.replace({ name: 'cars' })
  } catch (failure) {
    deleteError.value =
      failure.response?.status === 409
        ? 'This car has orders and cannot be deleted.'
        : 'Could not delete the car. Please try again.'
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
    <RouterLink :to="{ name: 'cars' }" class="back-link"> {{ $t('← All cars') }} </RouterLink>
    <div v-if="loading" class="card empty-block" role="status">{{ $t('Loading car…') }}</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <h1>{{ $t(error) }}</h1>
      <button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <template v-else-if="car">
      <header class="resource-header">
        <div>
          <span class="eyebrow"> {{ $t('VEHICLE #') }} {{ car.id }}</span>
          <h1>{{ car.make }} {{ car.model }}</h1>
          <p>
            {{ car.plate || $t('No plate recorded') }}
            <span v-if="car.year"> · {{ car.year }}</span>
          </p>
        </div>
        <div class="resource-actions">
          <RouterLink
            :to="{ name: 'orders', query: { new: '1', vehicle: car.id } }"
            class="button primary"
            ><AppIcon name="plus" /> {{ $t('New order') }}
          </RouterLink>
          <RouterLink
            v-if="!deleting"
            :to="{ name: 'car-edit', params: { id: car.id } }"
            class="button secondary"
          >
            {{ $t('Edit car') }}
          </RouterLink>
        </div>
      </header>
      <div class="resource-tabs" role="tablist" :aria-label="$t('Vehicle sections')">
        <button
          v-for="(tab, index) in tabs"
          :id="`car-tab-${tab.id}`"
          :key="tab.id"
          type="button"
          role="tab"
          :aria-selected="activeTab === tab.id"
          aria-controls="car-tab-panel"
          :tabindex="activeTab === tab.id ? 0 : -1"
          @click="activeTab = tab.id"
          @keydown="moveTab($event, index)"
        >
          {{ $t(tab.label) }}
        </button>
      </div>
      <div id="car-tab-panel" role="tabpanel" :aria-labelledby="`car-tab-${activeTab}`">
        <div v-if="activeTab === 'overview'" class="client-detail-grid">
          <section class="card">
            <header class="card-heading">
              <h2>{{ $t('Vehicle information') }}</h2>
              <AppIcon name="car" />
            </header>
            <dl class="client-contact">
              <template v-for="[key, label] in details" :key="key"
                ><dt>{{ $t(label) }}</dt>
                <dd>{{ car[key] ?? $t('Not provided') }}</dd></template
              >
              <dt>{{ $t('Mileage') }}</dt>
              <dd>
                {{ car.mileage == null ? $t('Not provided') : $km(car.mileage) }}
              </dd>
            </dl>
          </section>
          <section class="card">
            <header class="card-heading">
              <h2>{{ $t('Owner') }}</h2>
              <AppIcon name="user" />
            </header>
            <dl v-if="car.client" class="client-contact">
              <dt>{{ $t('Name') }}</dt>
              <dd>
                <RouterLink
                  :to="{ name: 'client-detail', params: { id: car.client.id } }"
                  class="owner-card-link"
                  >{{ car.client.name }}</RouterLink
                >
              </dd>
              <dt>{{ $t('Phone') }}</dt>
              <dd>{{ car.client.phone || $t('Not provided') }}</dd>
              <dt>{{ $t('Email') }}</dt>
              <dd>
                <a v-if="car.client.email" :href="`mailto:${car.client.email}`">{{
                  car.client.email
                }}</a
                ><span v-else> {{ $t('Not provided') }} </span>
              </dd>
            </dl>
            <div v-else class="empty-block compact-empty">
              <strong> {{ $t('No owner linked') }} </strong
              ><span> {{ $t('Edit this car to select an existing client.') }} </span
              ><RouterLink
                :to="{ name: 'car-edit', params: { id: car.id } }"
                class="button secondary"
              >
                {{ $t('Link a client') }}
              </RouterLink>
            </div>
          </section>
        </div>
        <VehicleOrders v-else :vehicle-id="car.id" :history="activeTab === 'history'" />
      </div>
      <div v-if="deleteError" class="connection-error" role="alert">{{ $t(deleteError) }}</div>
      <footer class="client-detail-footer">
        <span> {{ $t('Vehicle details stay available for future visits.') }} </span
        ><button type="button" class="button danger" :disabled="deleting" @click="remove">
          {{ deleting ? $t('Deleting…') : $t('Delete car') }}
        </button>
      </footer>
    </template>
  </section>
</template>

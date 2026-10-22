<script setup>
import { onMounted, ref } from 'vue'
import AttachmentPreview from '../components/orders/AttachmentPreview.vue'
import api from '../services/api'
import AppTopbar from '../components/layout/AppTopbar.vue'
import { localeTag } from '../services/preferences'
const cars = ref([]),
  loading = ref(true),
  error = ref(false)
const noteDrafts = ref({}), noteSaving = ref({}), noteSuccess = ref({}), noteErrors = ref({})
const money = (value) =>
  value == null
    ? '—'
    : new Intl.NumberFormat(localeTag(), { style: 'currency', currency: 'EUR' }).format(value)
const date = (value) => new Date(value).toLocaleString(localeTag())
async function load() {
  loading.value = true
  error.value = false
  try {
    cars.value = (await api.get('/portal')).data
    noteDrafts.value = Object.fromEntries(cars.value.map((car) => [car.id, car.customer_note || '']))
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
}
async function saveVehicleNote(car) {
  const note = noteDrafts.value[car.id]?.trim() || ''
  if (noteSaving.value[car.id]) return
  noteSaving.value[car.id] = true
  noteErrors.value[car.id] = ''
  noteSuccess.value[car.id] = false
  try {
    const updated = (await api.patch(`/portal/vehicles/${car.id}/note`, { note })).data
    car.customer_note = updated.customer_note
    car.customer_note_updated_at = updated.customer_note_updated_at
    noteDrafts.value[car.id] = updated.customer_note || ''
    noteSuccess.value[car.id] = true
  } catch {
    noteErrors.value[car.id] = 'Could not save your note. Please try again.'
  } finally {
    noteSaving.value[car.id] = false
  }
}
onMounted(load)
</script>
<template>
  <AppTopbar portal />
  <main class="portal-page">
    <header class="resource-header">
      <div>
        <h1>{{ $t('My vehicles') }}</h1>
        <p>{{ $t('Follow the current status of your repairs.') }}</p>
        <button class="button secondary" :disabled="loading" @click="load">
          {{ $t('Refresh') }}
        </button>
      </div>
    </header>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <div v-else-if="error" role="alert">
      {{ $t('Could not load your vehicles.') }}
      <button class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <p v-else-if="!cars.length" class="card account-panel">
      {{ $t('No vehicles linked yet. Contact your workshop.') }}
    </p>
    <section v-for="car in cars" v-else :key="car.id" class="card account-panel portal-car">
      <h2>{{ car.make }} {{ car.model }}</h2>
      <p>{{ car.plate }} · {{ car.year || '—' }} · {{ $km(car.mileage) }}</p>
      <section class="vehicle-note client-note">
        <header class="card-heading"><h3>{{ $t('Note for the workshop') }}</h3></header>
        <p>{{ $t('Describe a noise, warning light or other symptom. The workshop team can see it.') }}</p>
        <form class="vehicle-note-form" @submit.prevent="saveVehicleNote(car)">
          <label class="sr-only" :for="`note-${car.id}`">{{ $t('Describe the problem') }}</label>
          <textarea
            :id="`note-${car.id}`"
            v-model.trim="noteDrafts[car.id]"
            rows="3"
            maxlength="2000"
            minlength="3"
            required
            :placeholder="$t('For example: something knocks near the left rear wheel')"
          ></textarea>
          <button class="button primary" :disabled="noteSaving[car.id]">
            {{ $t(noteSaving[car.id] ? 'Saving…' : 'Save note') }}
          </button>
        </form>
        <p v-if="noteSuccess[car.id]" role="status">{{ $t('Vehicle note saved.') }}</p>
        <p v-if="noteErrors[car.id]" role="alert">{{ $t(noteErrors[car.id]) }}</p>
        <small v-if="car.customer_note_updated_at">{{ $t('Last updated') }} · {{ date(car.customer_note_updated_at) }}</small>
      </section>
      <p v-if="!car.orders.length">{{ $t('No orders yet.') }}</p>
      <details v-for="order in car.orders" :key="order.id" class="portal-order">
        <summary>
          <strong class="order-id">#{{ order.id }}</strong
          ><span>{{ $t(order.status) }}</span
          ><strong>{{ money(order.price) }}</strong>
        </summary>
        <div class="portal-order-body">
          <p>{{ $t('Created') }}: {{ date(order.created_at) }}</p>
          <p v-if="order.completed_at">{{ $t('Completed') }}: {{ date(order.completed_at) }}</p>
          <p v-if="order.customer_request">{{ order.customer_request }}</p>
          <template
            v-for="group in [
              { label: 'Parts', items: order.parts },
              { label: 'Labour', items: order.labours },
            ]"
            :key="group.label"
            ><h3>{{ $t(group.label) }}</h3>
            <ul class="account-list">
              <li v-for="item in group.items" :key="item.id">
                <span
                  >{{ item.name }}
                  <small v-if="item.part_number">{{ item.part_number }}</small></span
                ><strong>{{ money(item.customer_price) }}</strong>
              </li>
            </ul>
            <p v-if="!group.items.length">{{ $t('No items yet.') }}</p></template
          >
          <h3 v-if="order.attachments?.length">{{ $t('Photos and videos') }}</h3>
          <AttachmentPreview
            v-for="attachment in order.attachments"
            :key="attachment.id"
            :attachment="attachment"
            :order-id="order.id"
          />
        </div>
      </details>
    </section>
  </main>
</template>

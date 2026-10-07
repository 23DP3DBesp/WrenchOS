<script setup>
import { onMounted, ref } from 'vue'
import AttachmentPreview from '../components/orders/AttachmentPreview.vue'
import api from '../services/api'
import AppTopbar from '../components/layout/AppTopbar.vue'
import { localeTag } from '../services/preferences'
const cars = ref([]),
  loading = ref(true),
  error = ref(false)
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
  } catch {
    error.value = true
  } finally {
    loading.value = false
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

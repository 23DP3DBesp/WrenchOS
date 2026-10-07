<script setup>
import { ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '../services/api'
import { money, displayDate, requestError } from '../services/workshop'
const route = useRoute(),
  data = ref(null),
  loading = ref(false),
  error = ref('')
let requestId = 0
async function load() {
  const id = ++requestId
  loading.value = true
  error.value = ''
  data.value = null
  try {
    const response = await api.get(`/documents/${route.params.id}`)
    if (id === requestId) data.value = response.data
  } catch (failure) {
    if (id === requestId) error.value = requestError(failure)
  } finally {
    if (id === requestId) loading.value = false
  }
}
function print() {
  window.print()
}
watch(() => route.params.id, load, { immediate: true })
</script>
<template>
  <section class="module-page document-page">
    <div class="module-actions print-hidden">
      <RouterLink class="button secondary" to="/documents">{{ $t('Documents') }}</RouterLink
      ><button class="button primary" :disabled="!data || loading" @click="print">
        {{ $t('Print / Save PDF') }}</button
      ><RouterLink v-if="data" class="button secondary" :to="`/orders/${data.order.id}`">{{
        $t('Open order')
      }}</RouterLink>
    </div>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <p v-if="error" role="alert">
      {{ error }} <button class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </p>
    <article v-if="data" class="card document-sheet module-panel">
      <header class="document-heading">
        <div>
          <h2>{{ data.workshop.name }}</h2>
          <p class="preserve-lines">{{ data.workshop.address }}</p>
            <p>{{ [data.workshop.phone, data.workshop.email].filter(Boolean).join(' · ') }}</p>
            <p v-if="data.workshop.opening_hours">{{ data.workshop.opening_hours }}</p>
        </div>
        <div>
          <h1>{{ $t('Work order') }} #{{ data.order.id }}</h1>
          <p>{{ displayDate(data.order.created_at, data.workshop.timezone) }}</p>
          <p>{{ $t(data.order.status) }}</p>
        </div>
      </header>
      <div class="module-columns">
        <section>
          <h2>{{ $t('Client') }}</h2>
          <p>{{ data.order.customer }}</p>
          <p>{{ data.contact?.phone }}</p>
          <p>{{ data.contact?.email }}</p>
        </section>
        <section>
          <h2>{{ $t('Vehicle') }}</h2>
          <p>{{ data.order.car }} · {{ data.order.plate }}</p>
          <p v-if="data.vehicle?.vin">VIN: {{ data.vehicle.vin }}</p>
          <p>{{ $t('Mileage') }}: {{ $km(data.order.mileage) }}</p>
        </section>
      </div>
      <section v-if="data.order.customer_request">
        <h2>{{ $t('Customer request') }}</h2>
        <p class="preserve-lines">{{ data.order.customer_request }}</p>
      </section>
      <section
        v-for="group in [
          { label: 'Parts', items: data.parts },
          { label: 'Labour', items: data.labours },
        ]"
        :key="group.label"
      >
        <h2>{{ $t(group.label) }}</h2>
        <table class="document-table">
          <thead>
            <tr>
              <th>{{ $t('Name') }}</th>
              <th>{{ $t('Amount') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in group.items" :key="item.id">
              <td>
                {{ item.name }}<small v-if="item.part_number"> · {{ item.part_number }}</small>
              </td>
              <td>{{ money(item.customer_price) }}</td>
            </tr>
            <tr v-if="!group.items.length">
              <td colspan="2">{{ $t('No items yet.') }}</td>
            </tr>
          </tbody>
        </table>
      </section>
      <div class="document-total">
        <strong>{{ $t('Total') }}</strong
        ><strong>{{ money(data.order.price) }}</strong>
      </div>
      <p v-if="data.order.pricing_mode === 'manual'" class="card-footnote">
        {{ $t('The agreed total was entered manually and may differ from the line items.') }}
      </p>
      <p class="card-footnote">
        {{ $t('Service work order. Not a tax invoice or proof of payment.') }}
      </p>
      <div class="document-signatures">
        <span>{{ $t('Workshop signature') }} ____________________</span
        ><span>{{ $t('Client signature') }} ____________________</span>
      </div>
    </article>
  </section>
</template>

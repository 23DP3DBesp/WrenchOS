<script setup>
import HoverHint from '../components/common/HoverHint.vue'
import { onMounted, ref } from 'vue'
import api from '../services/api'
import ResourcePager from '../components/common/ResourcePager.vue'
import { dateInZone, displayDate, money, requestError } from '../services/workshop'
const today = dateInZone(),
  from = ref(`${today.slice(0, 7)}-01`),
  to = ref(today),
  active = ref({}),
  data = ref(null),
  loading = ref(false),
  exporting = ref(false),
  error = ref('')
async function load(page = 1) {
  if (page === 1) active.value = { from: from.value, to: to.value }
  loading.value = true
  error.value = ''
  data.value = null
  try {
    data.value = (await api.get('/reports', { params: { ...active.value, page } })).data
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
async function download() {
  exporting.value = true
  error.value = ''
  try {
    const response = await api.get('/reports/export', {
      params: active.value,
      responseType: 'blob',
    })
    const url = URL.createObjectURL(response.data),
      link = document.createElement('a')
    link.href = url
    link.download = `wrenchos-${active.value.from}-${active.value.to}.csv`
    link.click()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    exporting.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="module-page">
    <header class="resource-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t('Reports') }}</h1>
          <HoverHint :text="$t('Completed order totals and workshop workload.')" />
        </div>
      </div>
      <button class="button secondary" :disabled="!data || loading || exporting" @click="download">
        {{ $t('Export CSV') }}
      </button>
    </header>
    <form class="module-actions" @submit.prevent="load()">
      <label class="module-label"
        >{{ $t('From')
        }}<input v-model="from" type="date" required :disabled="loading || exporting" /></label
      ><label class="module-label"
        >{{ $t('To')
        }}<input
          v-model="to"
          type="date"
          required
          :min="from"
          :disabled="loading || exporting" /></label
      ><button class="button primary" :disabled="loading || exporting">
        {{ $t('Show report') }}
      </button>
    </form>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <template v-if="data">
      <p class="muted">{{ active.from }} — {{ active.to }} · {{ data.timezone }}</p>
      <div class="report-stats">
        <div
          v-for="[label, value] in [
            ['Completed orders', data.summary.completed],
            ['Order totals', money(data.summary.total)],
            ['Parts purchase', money(data.summary.purchase)],
            ['Total less parts purchase', money(data.summary.contribution)],
          ]"
          :key="label"
          class="card module-panel"
        >
          <small>{{ $t(label) }}</small
          ><strong>{{ value }}</strong>
        </div>
      </div>
      <p class="card-footnote">
        {{
          $t(
            'Totals use the completion date of currently completed orders. They are not payments or net profit; wages, taxes and other expenses are not deducted.',
          )
        }}
      </p>
      <section class="card module-panel">
        <h2>{{ $t('Orders created in this period') }}</h2>
        <div class="module-actions">
          <span v-for="(count, status) in data.statuses" :key="status"
            >{{ $t(status) }}: <strong>{{ count }}</strong></span
          >
          <p v-if="!Object.keys(data.statuses).length">{{ $t('No orders found.') }}</p>
        </div>
      </section>
      <section class="card module-panel">
        <h2>{{ $t('Completed orders') }}</h2>
        <p v-if="!data.orders.data.length">{{ $t('No orders found.') }}</p>
        <article v-for="order in data.orders.data" :key="order.id" class="appointment-row">
          <div>
            <RouterLink :to="`/orders/${order.id}`"
              ><strong>#{{ order.id }} · {{ order.car }}</strong></RouterLink
            >
            <p>{{ order.customer }} · {{ order.plate }}</p>
            <small>{{ displayDate(order.completed_at, data.timezone) }}</small>
          </div>
          <strong>{{ money(order.price) }}</strong>
        </article>
        <ResourcePager :data="data.orders" :busy="loading" @change="load" />
      </section>
    </template>
  </section>
</template>

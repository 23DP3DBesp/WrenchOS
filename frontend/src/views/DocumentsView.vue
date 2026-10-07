<script setup>
import HoverHint from '../components/common/HoverHint.vue'
import { onMounted, ref } from 'vue'
import api from '../services/api'
import ResourcePager from '../components/common/ResourcePager.vue'
import { money, requestError } from '../services/workshop'
const q = ref(''),
  activeQuery = ref(''),
  data = ref(null),
  loading = ref(false),
  error = ref('')
async function load(page = 1) {
  if (page === 1) activeQuery.value = q.value.trim()
  loading.value = true
  error.value = ''
  data.value = null
  try {
    data.value = (await api.get('/documents', { params: { q: activeQuery.value, page } })).data
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="module-page">
    <header class="resource-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t('Documents') }}</h1>
          <HoverHint :text="$t('Print work orders or save them as PDF from your browser.')" />
        </div>
      </div>
    </header>
    <form class="module-actions" @submit.prevent="load()">
      <label class="module-label module-search"
        >{{ $t('Search')
        }}<input
          v-model="q"
          maxlength="255"
          :placeholder="$t('Order number, vehicle or client')" /></label
      ><button class="button secondary" :disabled="loading">{{ $t('Search') }}</button>
    </form>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <section v-else-if="data" class="card module-panel">
      <p v-if="!data.data.length">{{ $t('No orders found.') }}</p>
      <article v-for="order in data.data" :key="order.id" class="appointment-row">
        <div>
          <RouterLink :to="`/documents/${order.id}`"
            ><strong>{{ $t('Work order') }} #{{ order.id }}</strong></RouterLink
          >
          <p>{{ order.car }} · {{ order.plate }}</p>
          <small>{{ order.customer }} · {{ $t(order.status) }} · {{ money(order.price) }}</small>
        </div>
        <RouterLink class="button secondary" :to="`/documents/${order.id}`">{{
          $t('Open document')
        }}</RouterLink>
      </article>
      <ResourcePager :data="data" :busy="loading" @change="load" />
    </section>
  </section>
</template>

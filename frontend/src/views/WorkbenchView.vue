<script setup>
import { useListMemory } from '../services/useListMemory'
import { onMounted, onUnmounted, ref, watch } from 'vue'
import { ordersApi } from '../services/orders'
import { requestError } from '../services/workshop'
import HoverHint from '../components/common/HoverHint.vue'
import StatusBadge from '../components/common/StatusBadge.vue'
import ResourcePager from '../components/common/ResourcePager.vue'
const memory = useListMemory('work', () => ({
  q: query.value,
  status: status.value,
  page: data.value?.current_page || 1,
}))
const data = ref(null),
  query = ref(memory.previous.q || ''),
  status = ref(memory.previous.status || ''),
  loading = ref(false),
  changing = ref(null),
  error = ref('')
let controller, timer
const tabs = ['', 'Waiting', 'In Progress', 'Waiting for Parts', 'Ready']
async function load(page = 1) {
  controller?.abort()
  const request = new AbortController()
  controller = request
  loading.value = true
  error.value = ''
  data.value = null
  try {
    const result = await ordersApi.list(
      { paginated: 1, active: 1, status: status.value || undefined, q: query.value, page },
      request.signal,
    )
    if (!request.signal.aborted) {
      data.value = result
    }
  } catch (failure) {
    if (!request.signal.aborted) error.value = requestError(failure)
  } finally {
    if (!request.signal.aborted) {
      loading.value = false
      if (!error.value) await memory.restoreScroll()
    }
  }
}
async function change(order, next) {
  if (changing.value) return
  changing.value = order.id
  error.value = ''
  try {
    await ordersApi.status(order.id, next, order.status)
    const page = data.value?.current_page || 1
    const leavesFilter = status.value && status.value !== next
    await load(leavesFilter && data.value?.data.length === 1 ? Math.max(1, page - 1) : page)
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    changing.value = null
  }
}
watch(query, () => {
  clearTimeout(timer)
  timer = setTimeout(() => load(), 250)
})
watch(status, () => {
  clearTimeout(timer)
  load()
})
onMounted(() => load(memory.previous.page || 1))
onUnmounted(() => {
  clearTimeout(timer)
  controller?.abort()
})
</script>
<template>
  <section class="module-page workbench">
    <header class="resource-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t('Workshop floor') }}</h1>
          <HoverHint :text="$t('Current cars. Open a repair and get back to work.')" />
        </div>
      </div>
      <RouterLink to="/orders/new" class="button primary">{{ $t('Accept a car') }}</RouterLink>
    </header>
    <div class="module-actions work-searchbar">
      <label class="module-label module-search"
        >{{ $t('Find car or order')
        }}<input
          v-model="query"
          type="search"
          maxlength="255"
          :placeholder="$t('Plate, vehicle, client or order number')" /></label
      ><button class="button secondary" :disabled="loading || !!changing" @click="load()">
        {{ $t('Refresh') }}</button
      ><RouterLink class="button secondary" to="/calendar">{{ $t('Calendar') }}</RouterLink
      ><RouterLink class="button secondary" to="/orders">{{ $t('Order archive') }}</RouterLink>
    </div>
    <div class="work-tabs" role="group" :aria-label="$t('Status')">
      <button
        v-for="value in tabs"
        :key="value"
        type="button"
        class="button secondary"
        :aria-pressed="status === value"
        :disabled="!!changing"
        @click="status = value"
      >
        {{ $t(value || 'All active') }}
      </button>
    </div>
    <p v-if="error" role="alert">
      {{ error }}
      <button class="button secondary" :disabled="loading || !!changing" @click="load()">
        {{ $t('Reload') }}
      </button>
    </p>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <template v-if="data"
      ><p v-if="!data.data.length" class="card module-panel">
        {{ $t('No active repairs match this filter.') }}
      </p>
      <div class="work-cards">
        <article v-for="order in data.data" :key="order.id" class="card module-panel work-card">
          <div class="work-card-heading">
            <RouterLink :to="`/orders/${order.id}`"
              ><h2>{{ order.plate || order.car }}</h2>
              <p>{{ order.car }} · #{{ order.id }}</p></RouterLink
            ><StatusBadge :status="order.status" />
          </div>
          <p class="work-request" tabindex="0">
            {{ order.customer_request || order.description || $t('No customer request recorded') }}
          </p>
          <small class="work-customer">{{ order.customer }}</small>
          <div class="module-actions">
            <RouterLink class="button secondary" :to="`/orders/${order.id}`">{{
              $t('Open repair')
            }}</RouterLink
            ><button
              v-if="['Waiting', 'Waiting for Parts'].includes(order.status)"
              class="button secondary"
              :disabled="!!changing"
              @click="change(order, 'In Progress')"
            >
              {{ $t('Start work') }}</button
            ><button
              v-if="order.status === 'In Progress'"
              class="button secondary"
              :disabled="!!changing"
              @click="change(order, 'Ready')"
            >
              {{ $t('Mark ready') }}
            </button>
          </div>
        </article>
      </div>
      <ResourcePager :data="data" :busy="loading || !!changing" @change="load" />
    </template>
  </section>
</template>

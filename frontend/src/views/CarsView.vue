<script setup>
import { useListMemory } from '../services/useListMemory'
import HoverHint from '../components/common/HoverHint.vue'
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { vehiclesApi } from '../services/vehicles'
import AppIcon from '../components/common/AppIcon.vue'
const route = useRoute()
const router = useRouter()
const memory = useListMemory('cars', () => ({ q: query.value, page: page.value }))
const search = ref('')
const page = computed(() =>
  Math.max(
    1,
    Number.parseInt(route.query.page, 10) ||
      (!Object.keys(route.query).length ? memory.previous.page : 1) ||
      1,
  ),
)
const query = computed(() =>
  typeof route.query.q === 'string'
    ? route.query.q
    : !Object.keys(route.query).length
      ? memory.previous.q || ''
      : '',
)
const data = ref(null)
const loading = ref(false)
const error = ref('')
let controller
async function load() {
  controller?.abort()
  const request = new AbortController()
  controller = request
  error.value = ''
  loading.value = true
  try {
    const result = await vehiclesApi.list({ q: query.value, page: page.value }, request.signal)
    if (!request.signal.aborted) {
      data.value = result
    }
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 422
          ? 'The search is too long. Use up to 255 characters.'
          : 'Could not load cars. Please try again.'
  } finally {
    if (!request.signal.aborted) {
      loading.value = false
      if (!error.value) await memory.restoreScroll()
    }
  }
}
watch(
  () => [query.value, page.value],
  () => {
    search.value = query.value
    load()
  },
  { immediate: true },
)
onUnmounted(() => controller?.abort())
function findCars() {
  const q = search.value.trim()
  if (q === query.value && page.value === 1) load()
  else router.push({ name: 'cars', query: { q, page: 1 } })
}
function goToPage(value) {
  router.push({
    name: 'cars',
    query: { ...(query.value ? { q: query.value } : {}), page: value },
  })
}
function clearSearch() {
  search.value = ''
  if (!query.value && page.value === 1) load()
  else router.push({ name: 'cars', query: { q: '', page: 1 } })
}
</script>
<template>
  <section>
    <header class="resource-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t('Cars') }}</h1>
          <HoverHint :text="$t('Manage vehicles and their owners.')" />
        </div>
      </div>
      <RouterLink :to="{ name: 'car-new' }" class="button primary"
        ><AppIcon name="plus" /> {{ $t('Add car') }}
      </RouterLink>
    </header>
    <section class="card client-directory" :aria-busy="loading">
      <form class="client-search-bar" role="search" @submit.prevent="findCars">
        <label class="search-field"
          ><AppIcon name="search" /><span class="sr-only">
            {{ $t('Search cars by plate, VIN, make or model') }} </span
          ><input
            v-model="search"
            maxlength="255"
            :placeholder="$t('Search by plate, VIN, make or model…')"
        /></label>
        <button type="submit" class="button secondary">{{ $t('Search') }}</button
        ><button v-if="query || search" type="button" class="button secondary" @click="clearSearch">
          {{ $t('Clear') }}
        </button>
      </form>
      <div v-if="loading" class="empty-block" role="status">{{ $t('Loading cars…') }}</div>
      <div v-else-if="error" class="empty-block" role="alert">
        <AppIcon name="warning" /><strong>{{ $t(error) }}</strong
        ><button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
      </div>
      <template v-else-if="data">
        <div v-if="!data.data.length" class="empty-block">
          <span class="empty-icon"><AppIcon name="car" /></span
          ><strong>{{ query ? $t('No matching cars') : $t('No cars yet') }}</strong
          ><span>{{
            query
              ? $t('Try a different plate, VIN, make or model.')
              : $t('Add your first car to keep vehicle details in one place.')
          }}</span
          ><button v-if="page > 1" class="button secondary" type="button" @click="goToPage(1)">
            {{ $t('Back to first page') }}</button
          ><RouterLink v-else-if="!query" :to="{ name: 'car-new' }" class="button secondary">
            {{ $t('Add car') }}
          </RouterLink>
        </div>
        <div v-else class="table-scroll">
          <table class="dashboard-table cars-table">
            <thead>
              <tr>
                <th scope="col">{{ $t('Vehicle') }}</th>
                <th scope="col">{{ $t('Year') }}</th>
                <th scope="col">VIN</th>
                <th scope="col">{{ $t('Mileage') }}</th>
                <th scope="col">{{ $t('Owner') }}</th>
                <th scope="col">
                  <span class="sr-only"> {{ $t('Open car') }} </span>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="car in data.data" :key="car.id">
                <td>
                  <RouterLink
                    :to="{ name: 'car-detail', params: { id: car.id } }"
                    class="vehicle-link"
                    ><span class="vehicle-symbol"><AppIcon name="car" /></span
                    ><span
                      ><strong>{{ car.make }} {{ car.model }}</strong
                      ><small>{{ car.plate || $t('No plate recorded') }}</small></span
                    ></RouterLink
                  >
                </td>
                <td>{{ car.year || '—' }}</td>
                <td>{{ car.vin || '—' }}</td>
                <td>
                  {{ car.mileage == null ? '—' : $km(car.mileage) }}
                </td>
                <td>
                  <RouterLink
                    v-if="car.client"
                    :to="{ name: 'client-detail', params: { id: car.client.id } }"
                    class="owner-card-link"
                    >{{ car.client.name }}</RouterLink
                  ><span v-else> {{ $t('Not linked') }} </span>
                </td>
                <td>
                  <RouterLink
                    :to="{ name: 'car-detail', params: { id: car.id } }"
                    class="icon-button"
                    :aria-label="$t('Open car {name}', { name: car.make + ' ' + car.model })"
                    ><AppIcon name="chevron"
                  /></RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <footer class="client-pagination">
          <span
            >{{ data.total }} {{ $countLabel(data.total, 'car')
            }}{{ query ? ' · ' + $t('found') : '' }}</span
          >
          <nav v-if="data.last_page > 1" :aria-label="$t('Car pages')">
            <button
              type="button"
              class="button secondary"
              :disabled="page <= 1"
              @click="goToPage(page - 1)"
            >
              {{ $t('Previous') }}</button
            ><span> {{ $t('Page') }} {{ page }} {{ $t('of') }} {{ data.last_page }}</span
            ><button
              type="button"
              class="button secondary"
              :disabled="page >= data.last_page"
              @click="goToPage(page + 1)"
            >
              {{ $t('Next') }}
            </button>
          </nav>
        </footer>
      </template>
    </section>
  </section>
</template>

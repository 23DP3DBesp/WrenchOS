<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { vehiclesApi } from '../services/vehicles'
import AppIcon from '../components/common/AppIcon.vue'
const route = useRoute()
const router = useRouter()
const search = ref('')
const page = computed(() => Math.max(1, Number.parseInt(route.query.page, 10) || 1))
const query = computed(() => (typeof route.query.q === 'string' ? route.query.q : ''))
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
    if (!request.signal.aborted) data.value = result
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 422
          ? 'The search is too long. Use up to 255 characters.'
          : 'Could not load cars. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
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
  else router.push({ name: 'cars', query: q ? { q } : {} })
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
  else router.push({ name: 'cars' })
}
</script>
<template>
  <section>
    <header class="resource-header">
      <div>
        <h1>Cars</h1>
        <p>Manage vehicles and their owners.</p>
      </div>
      <RouterLink :to="{ name: 'car-new' }" class="button primary"
        ><AppIcon name="plus" />Add car</RouterLink
      >
    </header>
    <section class="card client-directory" :aria-busy="loading">
      <form class="client-search-bar" role="search" @submit.prevent="findCars">
        <label class="search-field"
          ><AppIcon name="search" /><span class="sr-only"
            >Search cars by plate, VIN, make or model</span
          ><input
            v-model="search"
            maxlength="255"
            placeholder="Search by plate, VIN, make or model…"
        /></label>
        <button type="submit" class="button secondary">Search</button
        ><button v-if="query || search" type="button" class="button secondary" @click="clearSearch">
          Clear
        </button>
      </form>
      <div v-if="loading" class="empty-block" role="status">Loading cars…</div>
      <div v-else-if="error" class="empty-block" role="alert">
        <AppIcon name="warning" /><strong>{{ error }}</strong
        ><button type="button" class="button secondary" @click="load">Retry</button>
      </div>
      <template v-else-if="data">
        <div v-if="!data.data.length" class="empty-block">
          <span class="empty-icon"><AppIcon name="car" /></span
          ><strong>{{ query ? 'No matching cars' : 'No cars yet' }}</strong
          ><span>{{
            query
              ? 'Try a different plate, VIN, make or model.'
              : 'Add your first car to keep vehicle details in one place.'
          }}</span
          ><button v-if="page > 1" class="button secondary" type="button" @click="goToPage(1)">
            Back to first page</button
          ><RouterLink v-else-if="!query" :to="{ name: 'car-new' }" class="button secondary"
            >Add car</RouterLink
          >
        </div>
        <div v-else class="table-scroll">
          <table class="dashboard-table cars-table">
            <thead>
              <tr>
                <th scope="col">Vehicle</th>
                <th scope="col">Year</th>
                <th scope="col">VIN</th>
                <th scope="col">Mileage</th>
                <th scope="col">Owner</th>
                <th scope="col"><span class="sr-only">Open car</span></th>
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
                      ><small>{{ car.plate || 'No plate recorded' }}</small></span
                    ></RouterLink
                  >
                </td>
                <td>{{ car.year || '—' }}</td>
                <td>{{ car.vin || '—' }}</td>
                <td>
                  {{ car.mileage == null ? '—' : `${car.mileage.toLocaleString('en-GB')} km` }}
                </td>
                <td>
                  <RouterLink
                    v-if="car.client"
                    :to="{ name: 'client-detail', params: { id: car.client.id } }"
                    class="owner-card-link"
                    >{{ car.client.name }}</RouterLink
                  ><span v-else>Not linked</span>
                </td>
                <td>
                  <RouterLink
                    :to="{ name: 'car-detail', params: { id: car.id } }"
                    class="icon-button"
                    :aria-label="`Open car ${car.make} ${car.model}`"
                    ><AppIcon name="chevron"
                  /></RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <footer class="client-pagination">
          <span
            >{{ data.total }} {{ data.total === 1 ? 'car' : 'cars'
            }}{{ query ? ' found' : '' }}</span
          >
          <nav v-if="data.last_page > 1" aria-label="Car pages">
            <button
              type="button"
              class="button secondary"
              :disabled="page <= 1"
              @click="goToPage(page - 1)"
            >
              Previous</button
            ><span>Page {{ page }} of {{ data.last_page }}</span
            ><button
              type="button"
              class="button secondary"
              :disabled="page >= data.last_page"
              @click="goToPage(page + 1)"
            >
              Next
            </button>
          </nav>
        </footer>
      </template>
    </section>
  </section>
</template>

<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { clientsApi } from '../services/clients'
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
    const result = await clientsApi.list({ q: query.value, page: page.value }, request.signal)
    if (!request.signal.aborted) data.value = result
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 422
          ? 'The search is too long. Use up to 255 characters.'
          : 'Could not load clients. Please try again.'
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
function findClients() {
  const q = search.value.trim()
  if (q === query.value && page.value === 1) load()
  else router.push({ name: 'clients', query: q ? { q } : {} })
}
function goToPage(value) {
  router.push({
    name: 'clients',
    query: { ...(query.value ? { q: query.value } : {}), page: value },
  })
}
function clearSearch() {
  search.value = ''
  if (!query.value && page.value === 1) load()
  else router.push({ name: 'clients' })
}
const added = (value) =>
  new Date(value).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
</script>
<template>
  <section>
    <header class="resource-header">
      <div>
        <h1>Clients</h1>
        <p>Your workshop's people and contact details.</p>
      </div>
      <RouterLink :to="{ name: 'client-new' }" class="button primary"
        ><AppIcon name="plus" />Add client</RouterLink
      >
    </header>
    <section class="card client-directory" :aria-busy="loading">
      <form class="client-search-bar" role="search" @submit.prevent="findClients">
        <label class="search-field"
          ><AppIcon name="search" /><span class="sr-only"
            >Search clients by name, phone, email or vehicle plate</span
          ><input
            v-model="search"
            maxlength="255"
            placeholder="Name, phone, email or vehicle plate…"
        /></label>
        <button type="submit" class="button secondary">Search</button
        ><button v-if="query || search" type="button" class="button secondary" @click="clearSearch">
          Clear
        </button>
      </form>
      <div v-if="loading" class="empty-block" role="status">Loading clients…</div>
      <div v-else-if="error" class="empty-block" role="alert">
        <AppIcon name="warning" /><strong>{{ error }}</strong
        ><button type="button" class="button secondary" @click="load">Retry</button>
      </div>
      <template v-else-if="data">
        <div v-if="!data.data.length" class="empty-block">
          <span class="empty-icon"><AppIcon name="clients" /></span
          ><strong>{{ query ? 'No matching clients' : 'No clients yet' }}</strong
          ><span>{{
            query
              ? 'Try a different name, phone number, email or vehicle plate.'
              : 'Add your first client to keep their contact details in one place.'
          }}</span
          ><button v-if="page > 1" class="button secondary" type="button" @click="goToPage(1)">
            Back to first page</button
          ><RouterLink v-else-if="!query" :to="{ name: 'client-new' }" class="button secondary"
            >Add client</RouterLink
          >
        </div>
        <div v-else class="table-scroll">
          <table class="dashboard-table clients-table">
            <thead>
              <tr>
                <th scope="col">Name</th>
                <th scope="col">Phone</th>
                <th scope="col">Email</th>
                <th scope="col">Vehicles</th>
                <th scope="col">Added</th>
                <th scope="col"><span class="sr-only">Open client</span></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="client in data.data" :key="client.id">
                <td>
                  <RouterLink
                    :to="{ name: 'client-detail', params: { id: client.id } }"
                    class="vehicle-link"
                    ><span class="vehicle-symbol"><AppIcon name="user" /></span
                    ><strong>{{ client.name }}</strong></RouterLink
                  >
                </td>
                <td>{{ client.phone || '—' }}</td>
                <td>{{ client.email || '—' }}</td>
                <td>{{ client.vehicles_count }}</td>
                <td>{{ added(client.created_at) }}</td>
                <td>
                  <RouterLink
                    :to="{ name: 'client-detail', params: { id: client.id } }"
                    class="icon-button"
                    :aria-label="`Open client ${client.name}`"
                    ><AppIcon name="chevron"
                  /></RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <footer class="client-pagination">
          <span
            >{{ data.total }} {{ data.total === 1 ? 'client' : 'clients'
            }}{{ query ? ' found' : '' }}</span
          >
          <nav v-if="data.last_page > 1" aria-label="Client pages">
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

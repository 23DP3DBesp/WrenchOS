<script setup>
import { useListMemory } from '../services/useListMemory'
import HoverHint from '../components/common/HoverHint.vue'
import { localeTag } from '../services/preferences'
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { clientsApi } from '../services/clients'
import { currentUser } from '../services/auth'
import AppIcon from '../components/common/AppIcon.vue'
const route = useRoute()
const router = useRouter()
const memory = useListMemory('clients', () => ({ q: query.value, page: page.value }))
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
    const result = await clientsApi.list({ q: query.value, page: page.value }, request.signal)
    if (!request.signal.aborted) {
      data.value = result
    }
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 422
          ? 'The search is too long. Use up to 255 characters.'
          : 'Could not load clients. Please try again.'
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
function findClients() {
  const q = search.value.trim()
  if (q === query.value && page.value === 1) load()
  else router.push({ name: 'clients', query: { q, page: 1 } })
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
  else router.push({ name: 'clients', query: { q: '', page: 1 } })
}
const added = (value) =>
  new Date(value).toLocaleDateString(localeTag(), {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
</script>
<template>
  <section>
    <header class="resource-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t('Clients') }}</h1>
          <HoverHint :text="$t('Your workshop\'s people and contact details.')" />
        </div>
      </div>
      <RouterLink v-if="currentUser?.role === 'Admin'" :to="{ name: 'client-new' }" class="button primary"
        ><AppIcon name="plus" /> {{ $t('Add client') }}
      </RouterLink>
    </header>
    <section class="card client-directory" :aria-busy="loading">
      <form class="client-search-bar" role="search" @submit.prevent="findClients">
        <label class="search-field"
          ><AppIcon name="search" /><span class="sr-only">
            {{ $t('Search clients by name, phone, email or vehicle plate') }} </span
          ><input
            v-model="search"
            maxlength="255"
            :placeholder="$t('Name, phone, email or vehicle plate…')"
        /></label>
        <button type="submit" class="button secondary">{{ $t('Search') }}</button
        ><button v-if="query || search" type="button" class="button secondary" @click="clearSearch">
          {{ $t('Clear') }}
        </button>
      </form>
      <div v-if="loading" class="empty-block" role="status">{{ $t('Loading clients…') }}</div>
      <div v-else-if="error" class="empty-block" role="alert">
        <AppIcon name="warning" /><strong>{{ $t(error) }}</strong
        ><button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
      </div>
      <template v-else-if="data">
        <div v-if="!data.data.length" class="empty-block">
          <span class="empty-icon"><AppIcon name="clients" /></span
          ><strong>{{ query ? $t('No matching clients') : $t('No clients yet') }}</strong
          ><span>{{
            query
              ? $t('Try a different name, phone number, email or vehicle plate.')
              : $t('Add your first client to keep their contact details in one place.')
          }}</span
          ><button v-if="page > 1" class="button secondary" type="button" @click="goToPage(1)">
            {{ $t('Back to first page') }}</button
          ><RouterLink v-else-if="!query && currentUser?.role === 'Admin'" :to="{ name: 'client-new' }" class="button secondary">
            {{ $t('Add client') }}
          </RouterLink>
        </div>
        <div v-else class="table-scroll">
          <table class="dashboard-table clients-table">
            <thead>
              <tr>
                <th scope="col">{{ $t('Name') }}</th>
                <th scope="col">{{ $t('Phone') }}</th>
                <th scope="col">{{ $t('Email') }}</th>
                <th scope="col">{{ $t('Vehicles') }}</th>
                <th scope="col">{{ $t('Added') }}</th>
                <th scope="col">
                  <span class="sr-only"> {{ $t('Open client') }} </span>
                </th>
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
                    :aria-label="$t('Open client {name}', { name: client.name })"
                    ><AppIcon name="chevron"
                  /></RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <footer class="client-pagination">
          <span
            >{{ data.total }} {{ $countLabel(data.total, 'client')
            }}{{ query ? ' · ' + $t('found') : '' }}</span
          >
          <nav v-if="data.last_page > 1" :aria-label="$t('Client pages')">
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

<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import HoverHint from '../components/common/HoverHint.vue'
import AppIcon from '../components/common/AppIcon.vue'
import api from '../services/api'
import { requestError } from '../services/workshop'
const data = ref(null),
  loading = ref(false),
  error = ref(''),
  auditPage = ref(null),
  explorerQuery = ref(''),
  explorer = ref(null),
  explorerLoading = ref(false)
const cards = [
  { key: 'users', label: 'Total accounts', to: '/users', icon: 'clients' },
  { key: 'suspended_users', label: 'Suspended accounts', to: '/users?active=0', icon: 'user' },
  { key: 'admins', label: 'Administrators', to: '/users', icon: 'settings' },
  { key: 'mechanics', label: 'Mechanics', to: '/users', icon: 'wrench' },
  { key: 'client_accounts', label: 'Client accounts', to: '/users', icon: 'user' },
  { key: 'vehicles_with_customer_notes', label: 'Vehicles with client notes', to: '/cars', icon: 'car' },
  { key: 'open_orders', label: 'Open repairs', to: '/work', icon: 'orders' },
  { key: 'today_appointments', label: 'Appointments today', to: '/calendar', icon: 'calendar' },
]
const checks = [
  { key: 'database', label: 'Database connection' },
  { key: 'private_storage_writable', label: 'Private file storage' },
]
async function loadAudit(page = 1) {
  try {
    auditPage.value = (await api.get('/admin/audit', { params: { page } })).data
  } catch (failure) {
    error.value = requestError(failure)
  }
}
async function searchAll() {
  const q = explorerQuery.value.trim()
  if (!q) {
    explorer.value = null
    return
  }
  explorerLoading.value = true
  try {
    explorer.value = (await api.get('/search', { params: { q } })).data
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    explorerLoading.value = false
  }
}
async function load() {
  loading.value = true
  error.value = ''
  try {
    data.value = (await api.get('/admin/overview')).data
    await loadAudit()
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="module-page admin-overview">
    <header class="resource-header">
      <div class="heading-with-hint">
        <h1>{{ $t('Admin console') }}</h1>
        <HoverHint
          :text="$t('Workshop operations, account links and installation health in one place.')"
        />
      </div>
      <button class="button secondary" :disabled="loading" @click="load">
        {{ $t(loading ? 'Loading…' : 'Refresh') }}
      </button>
    </header>
    <p v-if="error" role="alert">
      {{ $t(error) }}
      <button class="button secondary" :disabled="loading" @click="load">{{ $t('Retry') }}</button>
    </p>
    <p v-if="loading && !data" role="status">{{ $t('Loading…') }}</p>
    <template v-if="data">
      <div class="admin-welcome">
        <div>
          <span class="eyebrow">{{ $t('Workshop') }}</span>
          <h2>{{ data.workshop.name }}</h2>
          <p>{{ $t('Timezone') }} · {{ data.workshop.timezone }}</p>
        </div>
        <RouterLink class="button secondary" to="/settings">{{
          $t('Workshop settings')
        }}</RouterLink>
      </div>
      <section aria-label="Metrics" class="admin-metrics">
        <RouterLink v-for="item in cards" :key="item.key" class="card admin-metric" :to="item.to"
          ><AppIcon :name="item.icon" /><span>{{ $t(item.label) }}</span
          ><strong>{{ data.metrics[item.key] }}</strong></RouterLink
        >
      </section>
      <section class="card module-panel admin-explorer">
        <header class="card-heading">
          <h2>{{ $t('Global data search') }}</h2>
          <HoverHint
            :text="
              $t(
                'Search accounts from their management page; this search covers vehicles, clients and orders.',
              )
            "
          />
        </header>
        <form class="module-actions" @submit.prevent="searchAll">
          <input
            v-model.trim="explorerQuery"
            maxlength="255"
            :placeholder="$t('Plate, client, vehicle or order')"
          /><button class="button primary" :disabled="explorerLoading">
            {{ $t(explorerLoading ? 'Searching…' : 'Search') }}
          </button>
        </form>
        <div v-if="explorer" class="admin-search-results">
          <template v-for="kind in ['vehicles', 'clients', 'orders']" :key="kind"
            ><h3>
              {{ $t(kind === 'vehicles' ? 'Cars' : kind === 'clients' ? 'Clients' : 'Orders') }}
            </h3>
            <RouterLink
              v-for="item in explorer[kind]"
              :key="item.id"
              :to="
                kind === 'vehicles'
                  ? `/cars/${item.id}`
                  : kind === 'clients'
                    ? `/clients/${item.id}`
                    : `/orders/${item.id}`
              "
              >{{ item.plate || item.name || item.car }} · #{{ item.id }}</RouterLink
            ></template
          >
          <p
            v-if="!explorer.vehicles.length && !explorer.clients.length && !explorer.orders.length"
          >
            {{ $t('No results.') }}
          </p>
        </div>
      </section>
      <div class="admin-panels">
        <section class="card module-panel">
          <header class="card-heading">
            <h2>{{ $t('Needs attention') }}</h2>
            <HoverHint
              :text="
                $t(
                  'These checks help catch setup and data-link issues before they affect customers.',
                )
              "
            />
          </header>
          <RouterLink
            v-if="data.metrics.unlinked_client_accounts"
            class="admin-alert-row"
            to="/users"
            ><span>{{ $t('Client accounts without a linked client') }}</span
            ><strong>{{ data.metrics.unlinked_client_accounts }}</strong
            ><span>→</span></RouterLink
          >
          <RouterLink v-if="data.metrics.unlinked_clients" class="admin-alert-row" to="/users"
            ><span>{{ $t('Client records without an account') }}</span
            ><strong>{{ data.metrics.unlinked_clients }}</strong
            ><span>→</span></RouterLink
          >
          <RouterLink v-if="data.metrics.vehicles_without_owner" class="admin-alert-row" to="/cars"
            ><span>{{ $t('Vehicles without an owner') }}</span
            ><strong>{{ data.metrics.vehicles_without_owner }}</strong
            ><span>→</span></RouterLink
          >
          <RouterLink v-if="data.metrics.stale_orders" class="admin-alert-row" to="/work"
            ><span>{{ $t('Repairs without updates for 7 days') }}</span
            ><strong>{{ data.metrics.stale_orders }}</strong
            ><span>→</span></RouterLink
          >
          <p
            v-if="
              !data.metrics.unlinked_client_accounts &&
              !data.metrics.unlinked_clients &&
              !data.metrics.vehicles_without_owner &&
              !data.metrics.stale_orders
            "
          >
            {{ $t('No data issues need attention.') }}
          </p>
          <div v-for="user in data.unlinked_accounts" :key="user.id" class="admin-account-row">
            <span
              >{{ user.name }}<small>{{ user.email }}</small></span
            ><RouterLink class="button secondary" :to="`/users?link=${user.id}`">{{
              $t('Link client')
            }}</RouterLink>
          </div>
        </section>
        <section class="card module-panel">
          <header class="card-heading">
            <h2>{{ $t('Installation health') }}</h2>
          </header>
          <div v-for="item in checks" :key="item.key" class="health-row">
            <span>{{ $t(item.label) }}</span
            ><strong :class="data.health[item.key] ? 'health-ok' : 'health-bad'">{{
              $t(data.health[item.key] ? 'Available' : 'Needs attention')
            }}</strong>
          </div>
          <div class="health-row">
            <span>{{ $t('Pending database migrations') }}</span
            ><strong :class="data.health.pending_migrations ? 'health-bad' : 'health-ok'">{{
              data.health.pending_migrations
            }}</strong>
          </div>
          <p class="card-footnote">
            {{
              $t(
                'Backup files and test a restore from the server console. This page does not start or restore backups.',
              )
            }}
          </p>
        </section>
        <section class="card module-panel admin-activity">
          <header class="card-heading">
            <h2>{{ $t('Recent activity') }}</h2>
            <RouterLink to="/reports" class="subtle-link">{{ $t('Reports') }} →</RouterLink>
          </header>
          <RouterLink
            v-for="event in data.recent_activity"
            :key="event.id"
            :to="event.order_id ? `/orders/${event.order_id}` : '/orders'"
            class="admin-event"
            ><span
              ><strong
                >#{{ event.order_number }} ·
                {{
                  $t(
                    event.event === 'created'
                      ? 'created'
                      : event.event === 'deleted'
                        ? 'deleted'
                        : 'order updated',
                  )
                }}</strong
              ><small>{{ event.plate || event.car }} · {{ event.actor }}</small></span
            ><time>{{ new Date(event.created_at).toLocaleString() }}</time></RouterLink
          >
          <p v-if="!data.recent_activity.length">{{ $t('No recent activity.') }}</p>
        </section>
        <section class="card module-panel">
          <header class="card-heading">
            <h2>{{ $t('Administrator audit log') }}</h2>
            <HoverHint
              :text="
                $t(
                  'Records account creation, role and access changes and password resets. Temporary passwords are never stored here.',
                )
              "
            />
          </header>
          <article
            v-for="event in auditPage?.data || data.admin_activity"
            :key="event.id"
            class="admin-event"
          >
            <span
              ><strong>{{ $t(event.action) }}</strong
              ><small
                >{{ event.actor?.name || $t('Deleted account') }} →
                {{ event.target?.email || '#' + event.target_user_id }}</small
              ><small v-if="event.details?.changes">{{
                Object.keys(event.details.changes)
                  .map((key) => $t(key))
                  .join(', ')
              }}</small></span
            ><time>{{ new Date(event.created_at).toLocaleString() }}</time>
          </article>
          <div v-if="auditPage && auditPage.last_page > 1" class="module-actions">
            <button
              class="button secondary"
              :disabled="auditPage.current_page <= 1"
              @click="loadAudit(auditPage.current_page - 1)"
            >
              {{ $t('Previous') }}</button
            ><span>{{ auditPage.current_page }} / {{ auditPage.last_page }}</span
            ><button
              class="button secondary"
              :disabled="auditPage.current_page >= auditPage.last_page"
              @click="loadAudit(auditPage.current_page + 1)"
            >
              {{ $t('Next') }}
            </button>
          </div>
          <p v-if="!auditPage?.data?.length && !data.admin_activity.length">
            {{ $t('No administrator changes yet.') }}
          </p>
        </section>
        <nav class="card admin-shortcuts" :aria-label="$t('Admin shortcuts')">
          <h2>{{ $t('Quick links') }}</h2>
          <RouterLink to="/users">{{ $t('Manage accounts') }} →</RouterLink
          ><RouterLink to="/reports">{{ $t('Reports') }} →</RouterLink
          ><RouterLink to="/settings">{{ $t('Workshop settings') }} →</RouterLink
          ><RouterLink to="/calendar">{{ $t('Calendar') }} →</RouterLink>
        </nav>
      </div>
      <p class="admin-updated">
        {{ $t('Updated') }} · {{ new Date(data.generated_at).toLocaleString() }}
      </p>
    </template>
  </section>
</template>

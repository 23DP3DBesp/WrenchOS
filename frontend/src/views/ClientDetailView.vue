<script setup>
import { localeTag, t } from '../services/preferences'
import { onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { clientsApi } from '../services/clients'
import { currentUser } from '../services/auth'
import AppIcon from '../components/common/AppIcon.vue'
import ClientVehicles from '../components/clients/ClientVehicles.vue'
const route = useRoute()
const router = useRouter()
const client = ref(null)
const loading = ref(false)
const error = ref('')
const deleteError = ref('')
const deleting = ref(false)
let controller
async function load() {
  controller?.abort()
  const request = new AbortController()
  controller = request
  loading.value = true
  error.value = ''
  deleteError.value = ''
  client.value = null
  try {
    const result = await clientsApi.get(route.params.id, request.signal)
    if (!request.signal.aborted) client.value = result
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 404
          ? 'Client not found.'
          : 'Could not load this client. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(() => route.params.id, load, { immediate: true })
onUnmounted(() => controller?.abort())
async function remove() {
  if (deleting.value || !client.value) return
  const target = client.value
  if (!window.confirm(t('Delete client {name}? This cannot be undone.', { name: target.name })))
    return
  deleting.value = true
  deleteError.value = ''
  try {
    await clientsApi.remove(target.id)
    if (String(route.params.id) === String(target.id)) router.replace({ name: 'clients' })
  } catch (failure) {
    deleteError.value =
      failure.response?.status === 409
        ? failure.response.data.message
        : 'Could not delete the client. Please try again.'
  } finally {
    deleting.value = false
  }
}
const added = (value) =>
  new Date(value).toLocaleDateString(localeTag(), {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
</script>
<template>
  <section>
    <RouterLink :to="{ name: 'clients' }" class="back-link"> {{ $t('← All clients') }} </RouterLink>
    <div v-if="loading" class="card empty-block" role="status">{{ $t('Loading client…') }}</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <h1>{{ $t(error) }}</h1>
      <button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <template v-else-if="client">
      <header class="resource-header">
        <div>
          <span class="eyebrow"> {{ $t('CLIENT #') }} {{ client.id }}</span>
          <h1>{{ client.name }}</h1>
          <p>{{ $t('Client since') }} {{ added(client.created_at) }}</p>
        </div>
        <RouterLink
          v-if="!deleting && currentUser?.role === 'Admin'"
          :to="{ name: 'client-edit', params: { id: client.id } }"
          class="button secondary"
        >
          {{ $t('Edit client') }}
        </RouterLink>
      </header>
      <div class="client-detail-grid">
        <section class="card">
          <header class="card-heading">
            <h2>{{ $t('Contact information') }}</h2>
            <AppIcon name="user" />
          </header>
          <dl class="client-contact">
            <dt>{{ $t('Full name') }}</dt>
            <dd>{{ client.name }}</dd>
            <dt>{{ $t('Phone') }}</dt>
            <dd>{{ client.phone || $t('Not provided') }}</dd>
            <dt>{{ $t('Email') }}</dt>
            <dd>
              <a v-if="client.email" :href="`mailto:${client.email}`">{{ client.email }}</a
              ><span v-else> {{ $t('Not provided') }} </span>
            </dd>
          </dl>
        </section>
        <ClientVehicles :client-id="client.id" />
      </div>
      <div v-if="deleteError" class="connection-error" role="alert">{{ $t(deleteError) }}</div>
      <footer class="client-detail-footer">
        <span> {{ $t('Keep client contact details accurate for every visit.') }} </span
        ><button v-if="currentUser?.role === 'Admin'" type="button" class="button danger" :disabled="deleting" @click="remove">
          {{ deleting ? $t('Deleting…') : $t('Delete client') }}
        </button>
      </footer>
    </template>
  </section>
</template>

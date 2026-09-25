<script setup>
import { onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { clientsApi } from '../services/clients'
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
  if (!window.confirm(`Delete client "${target.name}"? This cannot be undone.`)) return
  deleting.value = true
  deleteError.value = ''
  try {
    await clientsApi.remove(target.id)
    if (String(route.params.id) === String(target.id)) router.replace({ name: 'clients' })
  } catch (failure) {
    deleteError.value =
      failure.response?.status === 409
        ? 'This client has vehicles. Reassign or unlink them before deleting the client.'
        : 'Could not delete the client. Please try again.'
  } finally {
    deleting.value = false
  }
}
const added = (value) =>
  new Date(value).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })
</script>
<template>
  <section>
    <RouterLink :to="{ name: 'clients' }" class="back-link">← All clients</RouterLink>
    <div v-if="loading" class="card empty-block" role="status">Loading client…</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <h1>{{ error }}</h1>
      <button type="button" class="button secondary" @click="load">Retry</button>
    </div>
    <template v-else-if="client">
      <header class="resource-header">
        <div>
          <span class="eyebrow">CLIENT #{{ client.id }}</span>
          <h1>{{ client.name }}</h1>
          <p>Client since {{ added(client.created_at) }}</p>
        </div>
        <RouterLink
          v-if="!deleting"
          :to="{ name: 'client-edit', params: { id: client.id } }"
          class="button secondary"
          >Edit client</RouterLink
        >
      </header>
      <div class="client-detail-grid">
        <section class="card">
          <header class="card-heading">
            <h2>Contact information</h2>
            <AppIcon name="user" />
          </header>
          <dl class="client-contact">
            <dt>Full name</dt>
            <dd>{{ client.name }}</dd>
            <dt>Phone</dt>
            <dd>{{ client.phone || 'Not provided' }}</dd>
            <dt>Email</dt>
            <dd>
              <a v-if="client.email" :href="`mailto:${client.email}`">{{ client.email }}</a
              ><span v-else>Not provided</span>
            </dd>
          </dl>
        </section>
        <ClientVehicles :client-id="client.id" />
      </div>
      <div v-if="deleteError" class="connection-error" role="alert">{{ deleteError }}</div>
      <footer class="client-detail-footer">
        <span>Keep client contact details accurate for every visit.</span
        ><button type="button" class="button danger" :disabled="deleting" @click="remove">
          {{ deleting ? 'Deleting…' : 'Delete client' }}
        </button>
      </footer>
    </template>
  </section>
</template>

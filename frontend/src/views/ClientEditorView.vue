<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { clientsApi } from '../services/clients'
import ClientForm from '../components/clients/ClientForm.vue'
const route = useRoute()
const router = useRouter()
const client = ref(null)
const loading = ref(false)
const error = ref('')
const editing = computed(() => !!route.params.id)
let controller
async function load() {
  controller?.abort()
  client.value = null
  error.value = ''
  if (!editing.value) {
    loading.value = false
    return
  }
  const request = new AbortController()
  controller = request
  loading.value = true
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
function saved(value) {
  router.replace({ name: 'client-detail', params: { id: value.id } })
}
function cancel() {
  router.push(
    editing.value
      ? { name: 'client-detail', params: { id: route.params.id } }
      : { name: 'clients' },
  )
}
</script>
<template>
  <section class="client-editor">
    <RouterLink :to="{ name: 'clients' }" class="back-link"> {{ $t('← All clients') }} </RouterLink>
    <header class="resource-header">
      <div>
        <h1>{{ editing ? $t('Edit client') : $t('New client') }}</h1>
        <p>
          {{
            editing
              ? $t('Keep contact information up to date.')
              : $t('A good service experience starts with knowing your client.')
          }}
        </p>
      </div>
    </header>
    <div v-if="loading" class="card empty-block" role="status">{{ $t('Loading client…') }}</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <strong>{{ $t(error) }}</strong
      ><button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <ClientForm
      v-else
      :key="client?.id || 'new'"
      :client="client"
      @saved="saved"
      @cancel="cancel"
    />
  </section>
</template>

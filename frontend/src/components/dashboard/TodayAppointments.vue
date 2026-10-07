<script setup>
import { onMounted, ref } from 'vue'
import api from '../../services/api'
import { dateInZone, displayDate, requestError } from '../../services/workshop'
const appointments = ref([]),
  timezone = ref('Europe/Riga'),
  loading = ref(true),
  error = ref(''),
  total = ref(0)
async function load() {
  loading.value = true
  error.value = ''
  appointments.value = []
  try {
    timezone.value = (await api.get('/settings')).data.timezone
    const data = (
      await api.get('/appointments', {
        params: { date: dateInZone(new Date(), timezone.value), active: 1 },
      })
    ).data
    total.value = data.total
    appointments.value = data.data.filter((item) => item.status !== 'Cancelled').slice(0, 5)
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="card module-panel">
    <header class="card-heading">
      <h2>{{ $t("Today's appointments") }}</h2>
      <RouterLink class="subtle-link" to="/calendar">{{ $t('Calendar') }}</RouterLink>
    </header>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <p v-else-if="error" role="alert">
      {{ error }} <button class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </p>
    <template v-else
      ><p v-if="!appointments.length" class="card-footnote">
        {{ $t('No active appointments on this page.') }}
      </p>
      <article v-for="item in appointments" :key="item.id">
        <strong>{{ item.title }}</strong>
        <p>{{ item.customer }}</p>
        <small
          >{{ displayDate(item.starts_at, timezone) }} · {{ $t('Service bay') }}
          {{ item.bay }}</small
        >
      </article>
      <RouterLink v-if="total > appointments.length" to="/calendar" class="subtle-link"
        >{{ $t('View all appointments') }} ({{ total }})</RouterLink
      ></template
    >
  </section>
</template>

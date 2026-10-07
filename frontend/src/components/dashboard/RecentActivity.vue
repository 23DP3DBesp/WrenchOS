<script setup>
import { onMounted, ref } from 'vue'
import api from '../../services/api'
import { displayDate, requestError } from '../../services/workshop'
import ResourcePager from '../common/ResourcePager.vue'
const data = ref(null),
  loading = ref(false),
  error = ref('')
async function load(page = 1) {
  loading.value = true
  error.value = ''
  data.value = null
  try {
    data.value = (await api.get('/activity', { params: { page } })).data
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="card activity-card">
    <header class="card-heading">
      <h2>{{ $t('Recent activity') }}</h2>
      <button class="button secondary" :disabled="loading" @click="load()">
        {{ $t('Refresh') }}
      </button>
    </header>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <p v-if="error" role="alert">{{ error }}</p>
    <template v-if="data"
      ><p v-if="!data.data.length" class="card-footnote">
        {{ $t('New order changes will appear here.') }}
      </p>
      <ol v-else class="activity-timeline">
        <li v-for="item in data.data" :key="item.id">
          <time :datetime="item.created_at">{{ displayDate(item.created_at, data.timezone) }}</time>
          <div>
            <RouterLink v-if="item.order_id" :to="`/orders/${item.order_id}`"
              ><strong>#{{ item.order_number }} · {{ $t(item.event) }}</strong></RouterLink
            ><strong v-else>#{{ item.order_number }} · {{ $t(item.event) }}</strong
            ><small>{{ item.car }} · {{ item.plate }} · {{ item.actor }}</small
            ><small v-if="item.from_status"
              >{{ $t(item.from_status) }} → {{ $t(item.to_status) }}</small
            >
          </div>
        </li>
      </ol>
      <ResourcePager :data="data" :busy="loading" @change="load" />
    </template>
  </section>
</template>

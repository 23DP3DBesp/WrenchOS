import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'

export const useOrdersStore = defineStore('orders', () => {
  const orders = ref([])
  const counts = ref({}),
    attention = ref([]),
    carsToday = ref(0)
  const loading = ref(false)
  const error = ref('')
  const loaded = ref(false)
  let pending
  function load() {
    if (pending) return pending
    loading.value = true
    error.value = ''
    pending = api
      .get('/dashboard')
      .then(({ data }) => {
        orders.value = data.orders
        counts.value = data.counts
        attention.value = data.attention
        carsToday.value = data.cars_today
        loaded.value = true
      })
      .catch(() => {
        error.value = 'Could not connect to your workshop. Please try again.'
      })
      .finally(() => {
        loading.value = false
        pending = null
      })
    return pending
  }
  return { orders, counts, attention, carsToday, loading, error, loaded, load }
})

import { defineStore } from 'pinia'
import { ref } from 'vue'
import { ordersApi } from '../services/orders'

export const useOrdersStore = defineStore('orders', () => {
  const orders = ref([])
  const loading = ref(false)
  const error = ref('')
  const loaded = ref(false)
  let pending
  function load() {
    if (pending) return pending
    loading.value = true
    error.value = ''
    pending = ordersApi
      .list()
      .then((data) => {
        orders.value = data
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
  return { orders, loading, error, loaded, load }
})

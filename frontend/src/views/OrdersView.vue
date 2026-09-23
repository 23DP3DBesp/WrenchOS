<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import OrderRow from '../components/OrderRow.vue'

const orders = ref([])
const showForm = ref(false)
const errorMessage = ref('')

const newOrder = ref({
  car: '',
  plate: '',
  customer: '',
  price: null,
})

async function loadOrders() {
  const response = await axios.get('http://127.0.0.1:8000/api/orders')

  orders.value = response.data
}

async function createOrder() {
  errorMessage.value = ''

  try {
    const response = await axios.post(
      'http://127.0.0.1:8000/api/orders',
      {
        car: newOrder.value.car,
        plate: newOrder.value.plate,
        customer: newOrder.value.customer,
        price: newOrder.value.price,
      },
    )

    orders.value.push(response.data)

    newOrder.value = {
      car: '',
      plate: '',
      customer: '',
      price: null,
    }

    showForm.value = false
  } catch (error) {
    console.error(error)
    errorMessage.value = 'Failed to create order.'
  }
}

onMounted(() => {
  loadOrders()
})
</script>

<template>
  <section>
    <header class="page-header">
      <div>
        <h1>Orders</h1>
        <p>Manage workshop repair orders</p>
      </div>

      <button @click="showForm = true">
        New order
      </button>
    </header>

    <form
      v-if="showForm"
      class="order-form"
      @submit.prevent="createOrder"
    >
      <input
        v-model="newOrder.car"
        type="text"
        placeholder="Vehicle"
        required
      >

      <input
        v-model="newOrder.plate"
        type="text"
        placeholder="Plate"
        required
      >

      <input
        v-model="newOrder.customer"
        type="text"
        placeholder="Customer"
        required
      >

      <input
        v-model.number="newOrder.price"
        type="number"
        placeholder="Price"
        min="0"
        required
      >

      <button type="submit">
        Create order
      </button>

      <button
        type="button"
        @click="showForm = false"
      >
        Cancel
      </button>
    </form>

    <div class="orders-table">
      <div class="table-header">
        <span>Order</span>
        <span>Vehicle</span>
        <span>Plate</span>
        <span>Customer</span>
        <span>Status</span>
        <span>Price</span>
      </div>

      <OrderRow
        v-for="order in orders"
        :key="order.id"
        :order="order"
      />
    </div>
  </section>
</template>

<style scoped>
.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 32px;
}

.page-header h1 {
  margin: 0;
}

.page-header p {
  margin: 6px 0 0;
  color: #777;
}

button {
  padding: 10px 16px;

  border: 0;
  border-radius: 8px;

  color: white;
  background: #111;

  cursor: pointer;
}

.orders-table {
  overflow: hidden;
  border: 1px solid #e5e5e5;
  border-radius: 12px;
}

.table-header {
  display: grid;
  grid-template-columns: 100px 1.5fr 1fr 1fr 1fr 1fr;
  gap: 16px;

  padding: 16px 20px;

  color: #777;
  background: #f7f7f7;
  font-size: 14px;
}

.order-form {
  display: grid;
  grid-template-columns: 2fr 1fr 1.5fr 1fr auto auto;
  gap: 12px;

  margin-bottom: 24px;
  padding: 16px;

  border: 1px solid #e5e5e5;
  border-radius: 12px;
}

.order-form input {
  min-width: 0;
  padding: 10px 12px;

  border: 1px solid #ddd;
  border-radius: 8px;
  outline: none;
}

.order-form input:focus {
  border-color: #111;
}
</style>
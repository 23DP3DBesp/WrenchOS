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
  try {
    const response = await axios.get(
      'http://127.0.0.1:8000/api/orders',
    )

    orders.value = response.data
  } catch (error) {
    console.error(error)
    errorMessage.value = 'Failed to load orders.'
  }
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

    orders.value.unshift(response.data)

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

async function deleteOrder(id) {
  errorMessage.value = ''

  try {
    await axios.delete(
      `http://127.0.0.1:8000/api/orders/${id}`,
    )

    orders.value = orders.value.filter(
      (order) => order.id !== id,
    )
  } catch (error) {
    console.error(error)
    errorMessage.value = 'Failed to delete order.'
  }
}

function closeForm() {
  showForm.value = false
  errorMessage.value = ''

  newOrder.value = {
    car: '',
    plate: '',
    customer: '',
    price: null,
  }
}

onMounted(() => {
  loadOrders()
})
</script>

<template>
  <section class="orders-page">
    <header class="page-header">
      <div>
        <h1>Orders</h1>
        <p>Manage workshop repair orders</p>
      </div>

      <button
        class="primary-button"
        @click="showForm = true"
      >
        New order
      </button>
    </header>

    <form
      v-if="showForm"
      class="order-form"
      @submit.prevent="createOrder"
    >
      <input
        v-model.trim="newOrder.car"
        type="text"
        placeholder="Vehicle"
        required
      >

      <input
        v-model.trim="newOrder.plate"
        type="text"
        placeholder="Plate"
        required
      >

      <input
        v-model.trim="newOrder.customer"
        type="text"
        placeholder="Customer"
        required
      >

      <input
        v-model.number="newOrder.price"
        type="number"
        placeholder="Price"
        min="0"
        step="0.01"
        required
      >

      <button
        class="primary-button"
        type="submit"
      >
        Create
      </button>

      <button
        class="secondary-button"
        type="button"
        @click="closeForm"
      >
        Cancel
      </button>
    </form>

    <p
      v-if="errorMessage"
      class="error-message"
    >
      {{ errorMessage }}
    </p>

    <div class="orders-table-wrapper">
      <div class="orders-table">
        <div class="table-header">
          <span>Order</span>
          <span>Vehicle</span>
          <span>Plate</span>
          <span>Customer</span>
          <span>Status</span>
          <span>Price</span>
          <span>Actions</span>
        </div>

        <OrderRow
          v-for="order in orders"
          :key="order.id"
          :order="order"
          @delete="deleteOrder"
        />

        <div
          v-if="orders.length === 0"
          class="empty-state"
        >
          No orders yet.
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.orders-page {
  width: 100%;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;

  margin-bottom: 28px;
}

.page-header h1 {
  margin: 0;

  font-size: 28px;
  font-weight: 600;
  line-height: 1.2;
}

.page-header p {
  margin: 6px 0 0;

  color: #777;
  font-size: 14px;
}

.primary-button,
.secondary-button {
  padding: 10px 16px;

  border-radius: 8px;

  font-weight: 500;

  cursor: pointer;

  transition:
    background 0.15s ease,
    border-color 0.15s ease;
}

.primary-button {
  border: 1px solid #111;

  color: white;
  background: #111;
}

.primary-button:hover {
  background: #2a2a2a;
}

.secondary-button {
  border: 1px solid #ddd;

  color: #222;
  background: white;
}

.secondary-button:hover {
  background: #f5f5f5;
}

.order-form {
  display: grid;
  grid-template-columns: 2fr 1fr 1.5fr 1fr auto auto;
  gap: 12px;
  align-items: center;

  margin-bottom: 20px;
  padding: 16px;

  border: 1px solid #e5e5e5;
  border-radius: 12px;

  background: #fafafa;
}

.order-form input {
  width: 100%;
  min-width: 0;
  height: 40px;
  padding: 0 12px;

  border: 1px solid #ddd;
  border-radius: 8px;
  outline: none;

  color: #111;
  background: white;

  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease;
}

.order-form input:focus {
  border-color: #999;
  box-shadow: 0 0 0 3px rgb(0 0 0 / 5%);
}

.error-message {
  margin: 0 0 16px;
  padding: 12px 14px;

  border: 1px solid #e5e5e5;
  border-radius: 8px;

  font-size: 14px;
  background: #fafafa;
}

.orders-table-wrapper {
  width: 100%;
  overflow-x: auto;

  border: 1px solid #e5e5e5;
  border-radius: 12px;
}

.orders-table {
  min-width: 900px;
}

.table-header {
  display: grid;
  grid-template-columns:
    90px
    minmax(180px, 1.5fr)
    minmax(100px, 1fr)
    minmax(140px, 1fr)
    minmax(110px, 1fr)
    90px
    100px;

  gap: 16px;
  align-items: center;

  padding: 14px 20px;

  color: #777;
  background: #f7f7f7;

  font-size: 13px;
  font-weight: 500;
}

.empty-state {
  padding: 48px 20px;

  color: #888;
  text-align: center;
  font-size: 14px;
}

@media (max-width: 1000px) {
  .order-form {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 600px) {
  .page-header {
    align-items: flex-start;
  }

  .order-form {
    grid-template-columns: 1fr;
  }
}
</style>
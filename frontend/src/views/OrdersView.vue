<script setup>
import { onMounted, ref } from 'vue'
import axios from 'axios'
import OrderRow from '../components/OrderRow.vue'

const orders = ref([])
const showForm = ref(false)
const errorMessage = ref('')
const editingOrderId = ref(null)

const newOrder = ref({
  car: '',
  plate: '',
  customer: '',
  price: null,
})

function resetForm() {
  newOrder.value = {
    car: '',
    plate: '',
    customer: '',
    price: null,
  }
}

async function loadOrders() {
  errorMessage.value = ''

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

function openCreateForm() {
  editingOrderId.value = null
  errorMessage.value = ''
  resetForm()
  showForm.value = true
}

function editOrder(order) {
  editingOrderId.value = order.id
  errorMessage.value = ''

  newOrder.value = {
    car: order.car,
    plate: order.plate,
    customer: order.customer,
    price: Number(order.price),
  }

  showForm.value = true
}

function closeForm() {
  showForm.value = false
  editingOrderId.value = null
  errorMessage.value = ''
  resetForm()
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

    closeForm()
  } catch (error) {
    console.error(error)
    errorMessage.value = 'Failed to create order.'
  }
}

async function updateOrder() {
  errorMessage.value = ''

  try {
    const response = await axios.put(
      `http://127.0.0.1:8000/api/orders/${editingOrderId.value}`,
      {
        car: newOrder.value.car,
        plate: newOrder.value.plate,
        customer: newOrder.value.customer,
        price: newOrder.value.price,
        status: 'Waiting',
      },
    )

    const index = orders.value.findIndex(
      (order) => order.id === editingOrderId.value,
    )

    if (index !== -1) {
      orders.value[index] = response.data
    }

    closeForm()
  } catch (error) {
    console.error(error)
    errorMessage.value = 'Failed to update order.'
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
        type="button"
        @click="openCreateForm"
      >
        New order
      </button>
    </header>

    <form
      v-if="showForm"
      class="order-form"
      @submit.prevent="editingOrderId ? updateOrder() : createOrder()"
    >
      <div class="form-header">
        <div>
          <h2>
            {{ editingOrderId ? 'Edit order' : 'New order' }}
          </h2>

          <p>
            {{
              editingOrderId
                ? `Editing order #${editingOrderId}`
                : 'Create a new workshop order'
            }}
          </p>
        </div>
      </div>

      <div class="form-fields">
        <div class="form-group vehicle-field">
          <label>Vehicle</label>

          <input
            v-model.trim="newOrder.car"
            type="text"
            placeholder="Mercedes-Benz E280"
            required
          >
        </div>

        <div class="form-group">
          <label>Plate</label>

          <input
            v-model.trim="newOrder.plate"
            type="text"
            placeholder="AB-1234"
            required
          >
        </div>

        <div class="form-group customer-field">
          <label>Customer</label>

          <input
            v-model.trim="newOrder.customer"
            type="text"
            placeholder="Customer name"
            required
          >
        </div>

        <div class="form-group">
          <label>Price</label>

          <input
            v-model.number="newOrder.price"
            type="number"
            placeholder="0.00"
            min="0"
            step="0.01"
            required
          >
        </div>
      </div>

      <div class="form-actions">
        <button
          class="secondary-button"
          type="button"
          @click="closeForm"
        >
          Cancel
        </button>

        <button
          class="primary-button"
          type="submit"
        >
          {{ editingOrderId ? 'Save changes' : 'Create order' }}
        </button>
      </div>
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
          @edit="editOrder"
          @delete="deleteOrder"
        />

        <div
          v-if="orders.length === 0"
          class="empty-state"
        >
          <strong>No orders yet</strong>
          <span>Create your first workshop order.</span>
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
  min-height: 40px;
  padding: 9px 16px;

  border-radius: 8px;

  font-weight: 500;
  font-size: 14px;

  cursor: pointer;

  transition:
    background 0.15s ease,
    border-color 0.15s ease;
}

.primary-button {
  border: 1px solid #111;

  color: #fff;
  background: #111;
}

.primary-button:hover {
  background: #292929;
}

.secondary-button {
  border: 1px solid #ddd;

  color: #222;
  background: #fff;
}

.secondary-button:hover {
  border-color: #ccc;
  background: #f7f7f7;
}

.order-form {
  margin-bottom: 24px;
  padding: 20px;

  border: 1px solid #e5e5e5;
  border-radius: 12px;

  background: #fafafa;
}

.form-header {
  display: flex;
  justify-content: space-between;

  margin-bottom: 20px;
}

.form-header h2 {
  margin: 0;

  font-size: 17px;
  font-weight: 600;
}

.form-header p {
  margin: 5px 0 0;

  color: #777;
  font-size: 13px;
}

.form-fields {
  display: grid;
  grid-template-columns: 1.5fr 1fr 1.25fr 0.75fr;
  gap: 14px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.form-group label {
  color: #555;

  font-size: 12px;
  font-weight: 500;
}

.form-group input {
  width: 100%;
  height: 40px;
  min-width: 0;
  padding: 0 12px;

  border: 1px solid #ddd;
  border-radius: 8px;
  outline: none;

  color: #111;
  background: #fff;

  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease;
}

.form-group input:focus {
  border-color: #999;
  box-shadow: 0 0 0 3px rgb(0 0 0 / 5%);
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;

  margin-top: 18px;
}

.error-message {
  margin: 0 0 18px;
  padding: 12px 14px;

  border: 1px solid #e5e5e5;
  border-radius: 8px;

  color: #444;
  background: #fafafa;

  font-size: 14px;
}

.orders-table-wrapper {
  width: 100%;
  overflow-x: auto;

  border: 1px solid #e5e5e5;
  border-radius: 12px;

  background: #fff;
}

.orders-table {
  min-width: 950px;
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
    150px;

  gap: 16px;
  align-items: center;

  padding: 14px 20px;

  color: #777;
  background: #f7f7f7;

  font-size: 13px;
  font-weight: 500;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;

  padding: 60px 20px;

  color: #777;
  text-align: center;
  font-size: 14px;
}

.empty-state strong {
  color: #333;
  font-weight: 500;
}

@media (max-width: 1000px) {
  .form-fields {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 600px) {
  .page-header {
    align-items: flex-start;
  }

  .form-fields {
    grid-template-columns: 1fr;
  }
}
</style>
<script setup>
import { onMounted, ref } from 'vue'
import axios from 'axios'
import OrderRow from '../components/OrderRow.vue'

const orders = ref([])
const showForm = ref(false)
const editingOrderId = ref(null)

const errorMessage = ref('')
const isLoading = ref(false)
const isSaving = ref(false)

const statuses = [
  'Waiting',
  'In Progress',
  'Completed',
  'Cancelled',
]

const newOrder = ref({
  car: '',
  plate: '',
  customer: '',
  description: '',
  status: 'Waiting',
  price: null,
})

function resetForm() {
  newOrder.value = {
    car: '',
    plate: '',
    customer: '',
    description: '',
    status: 'Waiting',
    price: null,
  }
}

async function loadOrders() {
  errorMessage.value = ''
  isLoading.value = true

  try {
    const response = await axios.get(
      'http://127.0.0.1:8000/api/orders',
    )

    orders.value = response.data
  } catch (error) {
    console.error(error)
    errorMessage.value = 'Failed to load orders.'
  } finally {
    isLoading.value = false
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
    description: order.description ?? '',
    status: order.status,
    price: Number(order.price),
  }

  showForm.value = true

  window.scrollTo({
    top: 0,
    behavior: 'smooth',
  })
}

function closeForm() {
  showForm.value = false
  editingOrderId.value = null
  errorMessage.value = ''

  resetForm()
}

async function createOrder() {
  errorMessage.value = ''
  isSaving.value = true

  try {
    const response = await axios.post(
      'http://127.0.0.1:8000/api/orders',
      {
        car: newOrder.value.car,
        plate: newOrder.value.plate,
        customer: newOrder.value.customer,
        description: newOrder.value.description,
        price: newOrder.value.price,
      },
    )

    orders.value.unshift(response.data)

    closeForm()
  } catch (error) {
    console.error(error)

    errorMessage.value =
      error.response?.data?.message ||
      'Failed to create order.'
  } finally {
    isSaving.value = false
  }
}

async function updateOrder() {
  if (!editingOrderId.value) {
    return
  }

  errorMessage.value = ''
  isSaving.value = true

  try {
    const response = await axios.put(
      `http://127.0.0.1:8000/api/orders/${editingOrderId.value}`,
      {
        car: newOrder.value.car,
        plate: newOrder.value.plate,
        customer: newOrder.value.customer,
        description: newOrder.value.description,
        status: newOrder.value.status,
        price: newOrder.value.price,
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

    errorMessage.value =
      error.response?.data?.message ||
      'Failed to update order.'
  } finally {
    isSaving.value = false
  }
}

async function deleteOrder(id) {
  const confirmed = window.confirm(
    `Delete order #${id}?`,
  )

  if (!confirmed) {
    return
  }

  errorMessage.value = ''

  try {
    await axios.delete(
      `http://127.0.0.1:8000/api/orders/${id}`,
    )

    orders.value = orders.value.filter(
      (order) => order.id !== id,
    )

    if (editingOrderId.value === id) {
      closeForm()
    }
  } catch (error) {
    console.error(error)

    errorMessage.value =
      error.response?.data?.message ||
      'Failed to delete order.'
  }
}

async function handleSubmit() {
  if (editingOrderId.value) {
    await updateOrder()
    return
  }

  await createOrder()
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
      @submit.prevent="handleSubmit"
    >
      <div class="form-header">
        <div>
          <h2>
            {{ editingOrderId ? 'Edit order' : 'New order' }}
          </h2>

          <p v-if="editingOrderId">
            Editing order #{{ editingOrderId }}
          </p>

          <p v-else>
            Add a new repair order to the workshop
          </p>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group vehicle-field">
          <label for="vehicle">
            Vehicle
          </label>

          <input
            id="vehicle"
            v-model.trim="newOrder.car"
            type="text"
            placeholder="Mercedes-Benz E280"
            required
          >
        </div>

        <div class="form-group">
          <label for="plate">
            Plate
          </label>

          <input
            id="plate"
            v-model.trim="newOrder.plate"
            type="text"
            placeholder="AB-1234"
            maxlength="20"
            required
          >
        </div>

        <div class="form-group customer-field">
          <label for="customer">
            Customer
          </label>

          <input
            id="customer"
            v-model.trim="newOrder.customer"
            type="text"
            placeholder="Customer name"
            required
          >
        </div>

        <div class="form-group">
          <label for="price">
            Price
          </label>

          <input
            id="price"
            v-model.number="newOrder.price"
            type="number"
            placeholder="0.00"
            min="0"
            step="0.01"
            required
          >
        </div>

        <div
          v-if="editingOrderId"
          class="form-group"
        >
          <label for="status">
            Status
          </label>

          <select
            id="status"
            v-model="newOrder.status"
          >
            <option
              v-for="status in statuses"
              :key="status"
              :value="status"
            >
              {{ status }}
            </option>
          </select>
        </div>

        <div class="form-group description-field">
          <label for="description">
            Work description
          </label>

          <textarea
            id="description"
            v-model.trim="newOrder.description"
            rows="4"
            maxlength="2000"
            placeholder="Describe the work that needs to be done..."
          />
        </div>
      </div>

      <div class="form-actions">
        <button
          class="secondary-button"
          type="button"
          :disabled="isSaving"
          @click="closeForm"
        >
          Cancel
        </button>

        <button
          class="primary-button"
          type="submit"
          :disabled="isSaving"
        >
          {{
            isSaving
              ? 'Saving...'
              : editingOrderId
                ? 'Save changes'
                : 'Create order'
          }}
        </button>
      </div>
    </form>

    <div
      v-if="errorMessage"
      class="error-message"
    >
      {{ errorMessage }}
    </div>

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

        <div
          v-if="isLoading"
          class="table-message"
        >
          Loading orders...
        </div>

        <template v-else>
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
        </template>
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

  font-size: 14px;
  font-weight: 500;

  cursor: pointer;

  transition:
    background 0.15s ease,
    border-color 0.15s ease,
    opacity 0.15s ease;
}

.primary-button {
  border: 1px solid #111;

  color: #fff;
  background: #111;
}

.primary-button:hover:not(:disabled) {
  background: #292929;
}

.secondary-button {
  border: 1px solid #ddd;

  color: #222;
  background: #fff;
}

.secondary-button:hover:not(:disabled) {
  border-color: #ccc;
  background: #f7f7f7;
}

.primary-button:disabled,
.secondary-button:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.order-form {
  margin-bottom: 24px;
  padding: 22px;

  border: 1px solid #e5e5e5;
  border-radius: 12px;

  background: #fafafa;
}

.form-header {
  margin-bottom: 20px;
}

.form-header h2 {
  margin: 0;

  font-size: 18px;
  font-weight: 600;
}

.form-header p {
  margin: 5px 0 0;

  color: #777;
  font-size: 13px;
}

.form-grid {
  display: grid;
  grid-template-columns:
    minmax(180px, 1.5fr)
    minmax(120px, 1fr)
    minmax(180px, 1.25fr)
    minmax(110px, 0.75fr)
    minmax(140px, 0.9fr);

  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 7px;

  min-width: 0;
}

.form-group label {
  color: #555;

  font-size: 12px;
  font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
  width: 100%;
  min-width: 0;

  border: 1px solid #ddd;
  border-radius: 8px;
  outline: none;

  color: #111;
  background: #fff;

  font: inherit;
  font-size: 14px;

  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease;
}

.form-group input,
.form-group select {
  height: 40px;
  padding: 0 12px;
}

.form-group textarea {
  min-height: 96px;
  padding: 11px 12px;

  resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
  border-color: #999;
  box-shadow: 0 0 0 3px rgb(0 0 0 / 5%);
}

.description-field {
  grid-column: 1 / -1;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;

  margin-top: 18px;
}

.error-message {
  margin-bottom: 18px;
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
    minmax(120px, 1fr)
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

.table-message,
.empty-state {
  padding: 56px 20px;

  color: #777;
  text-align: center;
  font-size: 14px;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
}

.empty-state strong {
  color: #333;
  font-weight: 500;
}

@media (max-width: 1100px) {
  .form-grid {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 650px) {
  .page-header {
    align-items: flex-start;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .description-field {
    grid-column: auto;
  }
}
</style>
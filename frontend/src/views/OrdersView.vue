<script setup>
import { useUnsavedForm } from '../services/useUnsavedForm'
import { useListMemory } from '../services/useListMemory'
import { t } from '../services/preferences'
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ordersApi, orderStatuses as statuses } from '../services/orders'
import ResourcePager from '../components/common/ResourcePager.vue'
import OrderRow from '../components/OrderRow.vue'
import VehiclePicker from '../components/cars/VehiclePicker.vue'
import { currentUser } from '../services/auth'

const orders = ref([])
function resetFilters() {
  query.value = ''
  statusFilter.value = ''
}
const memory = useListMemory('orders', () => ({
  q: query.value,
  status: statusFilter.value,
  page: pagination.value?.current_page || 1,
}))
const query = ref(memory.previous.q || '')
const statusFilter = ref(memory.previous.status || '')
const pagination = ref(null)
const filteredOrders = computed(() => orders.value)
const showForm = ref(false)
const editingOrderId = ref(null)
const errorMessage = ref('')
const fieldErrors = ref({})
const loadError = ref('')
const isLoading = ref(false)
const isSaving = ref(false)
const isSelecting = ref(false)
const selectedVehicle = ref(null)
const deletingOrderId = ref(null)
const isBusy = computed(
  () => isLoading.value || isSaving.value || isSelecting.value || deletingOrderId.value !== null,
)
const formElement = ref(null)
const newOrderButton = ref(null)
const route = useRoute()
const router = useRouter()

async function applyRouteAction() {
  if (isBusy.value) return
  if (route.query.new === '1') {
    await router.replace({
      name: 'order-new',
      query: route.query.vehicle ? { vehicle: route.query.vehicle } : {},
    })
  } else if (route.query.edit && !loadError.value) {
    try {
      const order =
        orders.value.find((order) => String(order.id) === String(route.query.edit)) ||
        (await ordersApi.get(route.query.edit))
      editOrder(order)
    } catch {
      errorMessage.value = 'This order could not be found. Refresh to check the latest orders.'
    }
    router.replace({ name: 'orders' })
  }
}
watch(() => [route.query.new, route.query.edit], applyRouteAction)

function emptyOrder() {
  return {
    car: '',
    plate: '',
    customer: '',
    description: '',
    customer_request: '',
    status: 'Waiting',
    price: null,
    vehicle_id: null,
    mileage: null,
  }
}
const newOrder = ref(emptyOrder())
const unsaved = useUnsavedForm(() => (showForm.value ? newOrder.value : null))

function selectVehicle(vehicle) {
  selectedVehicle.value = vehicle
  newOrder.value.vehicle_id = vehicle?.id ?? null
  if (vehicle) {
    const original = orders.value.find((order) => order.id === editingOrderId.value)
    if (original?.vehicle_id === vehicle.id) {
      newOrder.value.car = original.car
      newOrder.value.plate = original.plate
      newOrder.value.customer = original.customer
      return
    }
    newOrder.value.car = `${vehicle.make} ${vehicle.model}`
    newOrder.value.plate = vehicle.plate || ''
    newOrder.value.customer = vehicle.client?.name || ''
    newOrder.value.mileage = vehicle.mileage
  }
}

function clearFormErrors() {
  errorMessage.value = ''
  fieldErrors.value = {}
}

let listController, filterTimer
async function loadOrders(page = 1) {
  if (typeof page !== 'number') page = 1
  if (isSaving.value || isSelecting.value || deletingOrderId.value !== null) return
  listController?.abort()
  const request = new AbortController()
  listController = request
  loadError.value = ''
  isLoading.value = true
  try {
    const result = await ordersApi.list(
      { paginated: 1, q: query.value, status: statusFilter.value || undefined, page },
      request.signal,
    )
    if (!request.signal.aborted) {
      orders.value = result.data
      pagination.value = result
    }
  } catch {
    if (!request.signal.aborted) {
      orders.value = []
      pagination.value = null
      loadError.value = 'Failed to load orders. Check your connection and try again.'
    }
  } finally {
    if (!request.signal.aborted) {
      isLoading.value = false
      if (!loadError.value) await memory.restoreScroll()
      applyRouteAction()
    }
  }
}
watch([query, statusFilter], () => {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(() => loadOrders(), 250)
})
onUnmounted(() => {
  clearTimeout(filterTimer)
  listController?.abort()
})

async function focusForm() {
  await nextTick()
  formElement.value?.querySelector('input')?.focus()
}

function openCreateForm() {
  if (!isBusy.value) router.push({ name: 'order-new' })
}

function editOrder(order) {
  if (isBusy.value || currentUser.value?.role !== 'Admin') return
  editingOrderId.value = order.id
  clearFormErrors()
  newOrder.value = {
    car: order.car,
    plate: order.plate,
    customer: order.customer,
    description: order.description ?? '',
    customer_request: order.customer_request ?? '',
    status: order.status,
    pricing_mode: order.pricing_mode,
    price: order.price == null ? null : Number(order.price),
    vehicle_id: order.vehicle_id ?? null,
    mileage: order.mileage ?? null,
  }
  selectedVehicle.value = order.vehicle_id
    ? { id: order.vehicle_id, make: order.car, model: '', plate: order.plate }
    : null
  showForm.value = true
  unsaved.markSaved()
  focusForm()
}

function resetForm() {
  selectedVehicle.value = null
  showForm.value = false
  editingOrderId.value = null
  clearFormErrors()
  newOrder.value = emptyOrder()
  unsaved.markSaved()
  nextTick(() => newOrderButton.value?.focus())
}

function closeForm() {
  if (
    !isBusy.value &&
    (!unsaved.dirty() || window.confirm(t('Leave without saving your changes?')))
  )
    resetForm()
}

async function handleSubmit() {
  if (isBusy.value) return
  clearFormErrors()
  isSaving.value = true
  const id = editingOrderId.value
  let succeeded = false
  const { car, plate, customer, description, price, status, vehicle_id, mileage } = newOrder.value
  const payload = {
    car,
    plate,
    customer,
    description,
    customer_request: newOrder.value.customer_request,
    ...(id !== null && newOrder.value.pricing_mode !== 'automatic' ? { price } : {}),
    vehicle_id,
    mileage: mileage === '' ? null : mileage,
  }
  try {
    if (id !== null) {
      const updated = await ordersApi.update(id, { ...payload, status })
      orders.value = orders.value.map((order) => (order.id === id ? updated : order))
    } else {
      orders.value.unshift(await ordersApi.create(payload))
    }
    succeeded = true
    resetForm()
  } catch (error) {
    if (error.response?.status === 422) {
      fieldErrors.value = error.response.data.errors ?? {}
      errorMessage.value = 'Please check the highlighted fields.'
    } else {
      errorMessage.value =
        error.response?.status === 404
          ? 'This order no longer exists. Reload the orders before continuing.'
          : 'Could not save the order. Your entries are still here. Check the order list before retrying if the connection was interrupted.'
    }
  } finally {
    isSaving.value = false
    if (succeeded) await loadOrders(pagination.value?.current_page || 1)
    await nextTick()
    formElement.value?.querySelector('[aria-invalid="true"]')?.focus()
    if (!showForm.value) newOrderButton.value?.focus()
  }
}

async function deleteOrder(id) {
  if (currentUser.value?.role !== 'Admin') return
  if (isBusy.value || !window.confirm(t('Delete order #{id}? This cannot be undone.', { id })))
    return
  clearFormErrors()
  deletingOrderId.value = id
  try {
    await ordersApi.remove(id)
    orders.value = orders.value.filter((order) => order.id !== id)
    if (editingOrderId.value === id) resetForm()
  } catch {
    errorMessage.value = 'Failed to delete order. Reload the list to check its current state.'
  } finally {
    deletingOrderId.value = null
    await loadOrders(
      Math.max(1, (pagination.value?.current_page || 1) - (orders.value.length === 0 ? 1 : 0)),
    )
  }
}

onMounted(() => loadOrders(memory.previous.page || 1))
</script>

<template>
  <section class="orders-page">
    <header class="page-header">
      <div>
        <h1>{{ $t('Orders') }}</h1>
        <p>{{ $t('Manage workshop repair orders') }}</p>
      </div>

      <div class="header-actions">
        <button class="secondary-button" type="button" :disabled="isBusy" @click="loadOrders">
          {{ $t('Refresh') }}
        </button>
        <button
          ref="newOrderButton"
          :disabled="isBusy || isLoading"
          :class="showForm ? 'secondary-button' : 'primary-button'"
          type="button"
          @click="openCreateForm"
        >
          {{ $t('New order') }}
        </button>
      </div>
    </header>

    <form
      v-if="showForm"
      class="order-form"
      ref="formElement"
      :aria-busy="isSaving"
      @submit.prevent="handleSubmit"
    >
      <div class="form-header">
        <div>
          <h2>
            {{ editingOrderId ? $t('Edit order') : $t('New order') }}
          </h2>

          <p v-if="editingOrderId">{{ $t('Editing order #') }} {{ editingOrderId }}</p>

          <p v-else>{{ $t('Add a new repair order to the workshop') }}</p>
        </div>
      </div>

      <fieldset class="form-grid" :disabled="isBusy">
        <legend class="sr-only">{{ $t('Order information') }}</legend>
        <div class="description-field">
          <VehiclePicker
            :key="editingOrderId || 'new'"
            :model-value="selectedVehicle"
            @update:model-value="selectVehicle"
          />
          <p v-if="isSelecting" role="status">{{ $t('Loading selected car…') }}</p>
          <p v-if="fieldErrors.vehicle_id" class="field-error" role="alert">
            {{ $error(fieldErrors.vehicle_id[0]) }}
          </p>
          <p v-if="selectedVehicle" class="card-footnote">
            {{
              $t(
                'Order details below are saved with this order. Editing the car or its owner later will not rewrite them.',
              )
            }}
          </p>
        </div>
        <div class="form-group vehicle-field">
          <label for="vehicle"> {{ $t('Vehicle') }} </label>

          <input
            id="vehicle"
            :aria-invalid="!!fieldErrors.car"
            :aria-describedby="fieldErrors.car ? 'vehicle-error' : undefined"
            v-model.trim="newOrder.car"
            type="text"
            placeholder="Mercedes-Benz E280"
            maxlength="255"
            :readonly="!!selectedVehicle"
            required
          />
          <span v-if="fieldErrors.car" id="vehicle-error" class="field-error">{{
            $error(fieldErrors.car[0])
          }}</span>
        </div>

        <div class="form-group">
          <label for="plate"> {{ $t('Plate') }} </label>

          <input
            id="plate"
            :aria-invalid="!!fieldErrors.plate"
            :aria-describedby="fieldErrors.plate ? 'plate-error' : undefined"
            v-model.trim="newOrder.plate"
            type="text"
            placeholder="AB-1234"
            :maxlength="selectedVehicle ? 32 : 20"
            :readonly="!!selectedVehicle"
            :required="!selectedVehicle"
          />
          <span v-if="fieldErrors.plate" id="plate-error" class="field-error">{{
            $error(fieldErrors.plate[0])
          }}</span>
        </div>

        <div class="form-group customer-field">
          <label for="customer"> {{ $t('Customer') }} </label>

          <input
            id="customer"
            :aria-invalid="!!fieldErrors.customer"
            :aria-describedby="fieldErrors.customer ? 'customer-error' : undefined"
            v-model.trim="newOrder.customer"
            type="text"
            :placeholder="$t('Customer name')"
            maxlength="255"
            :readonly="!!selectedVehicle"
            :required="!selectedVehicle"
          />
          <span v-if="fieldErrors.customer" id="customer-error" class="field-error">{{
            $error(fieldErrors.customer[0])
          }}</span>
        </div>

        <div class="form-group">
          <label for="order-mileage"> {{ $t('Mileage at intake (km) · Optional') }} </label>
          <input
            id="order-mileage"
            v-model.number="newOrder.mileage"
            type="number"
            min="0"
            max="9999999"
            step="1"
            :aria-invalid="!!fieldErrors.mileage"
            :aria-describedby="fieldErrors.mileage ? 'order-mileage-error' : undefined"
          />
          <span v-if="fieldErrors.mileage" id="order-mileage-error" class="field-error">{{
            $error(fieldErrors.mileage[0])
          }}</span>
        </div>
        <div v-if="editingOrderId && newOrder.pricing_mode !== 'automatic'" class="form-group">
          <label for="price"> {{ $t('Price') }} </label>

          <input
            id="price"
            :aria-invalid="!!fieldErrors.price"
            :aria-describedby="fieldErrors.price ? 'price-error' : undefined"
            v-model.number="newOrder.price"
            type="number"
            placeholder="0.00"
            min="0"
            step="0.01"
            required
          />
          <span v-if="fieldErrors.price" id="price-error" class="field-error">{{
            $error(fieldErrors.price[0])
          }}</span>
        </div>

        <p v-if="!editingOrderId || newOrder.pricing_mode === 'automatic'" class="card-footnote">
          {{ $t('The total is calculated from parts and labour.') }}
        </p>
        <div v-if="editingOrderId" class="form-group">
          <label for="status"> {{ $t('Status') }} </label>

          <select
            id="status"
            :aria-invalid="!!fieldErrors.status"
            :aria-describedby="fieldErrors.status ? 'status-error' : undefined"
            v-model="newOrder.status"
          >
            <option v-for="status in statuses" :key="status" :value="status">
              {{ $t(status) }}
            </option>
          </select>
          <span v-if="fieldErrors.status" id="status-error" class="field-error">{{
            $error(fieldErrors.status[0])
          }}</span>
        </div>

        <div class="form-group description-field">
          <label for="customer-request">{{ $t('Customer request') }} · {{ $t('Optional') }}</label>
          <textarea
            id="customer-request"
            v-model.trim="newOrder.customer_request"
            rows="3"
            maxlength="2000"
            :placeholder="$t('Describe the customer complaint or request…')"
            :aria-invalid="!!fieldErrors.customer_request"
            :aria-describedby="fieldErrors.customer_request ? 'customer-request-error' : undefined"
          />
          <span
            v-if="fieldErrors.customer_request"
            id="customer-request-error"
            class="field-error"
            >{{ $error(fieldErrors.customer_request[0]) }}</span
          >
        </div>
        <div class="form-group description-field">
          <label for="description"> {{ $t('Work description') }} </label>

          <textarea
            id="description"
            :aria-invalid="!!fieldErrors.description"
            :aria-describedby="fieldErrors.description ? 'description-error' : undefined"
            v-model.trim="newOrder.description"
            rows="4"
            maxlength="2000"
            :placeholder="$t('Describe the work that needs to be done...')"
          />
          <span v-if="fieldErrors.description" id="description-error" class="field-error">{{
            $error(fieldErrors.description[0])
          }}</span>
        </div>
      </fieldset>

      <div class="form-actions">
        <button class="secondary-button" type="button" :disabled="isBusy" @click="closeForm">
          {{ $t('Cancel') }}
        </button>

        <button class="primary-button" type="submit" :disabled="isBusy">
          {{
            isSaving ? $t('Saving...') : editingOrderId ? $t('Save changes') : $t('Create order')
          }}
        </button>
      </div>
    </form>

    <div v-if="errorMessage" class="error-message" role="alert">
      {{ $t(errorMessage) }}
    </div>

    <div v-if="loadError" class="error-message" role="alert">
      {{ $t(loadError) }}
      <button type="button" class="secondary-button" :disabled="isBusy" @click="loadOrders">
        {{ $t('Retry') }}
      </button>
    </div>
    <div class="order-filters">
      <label class="search-field"
        ><span class="sr-only">{{ $t('Search orders') }}</span
        ><input v-model="query" type="search" :placeholder="$t('Search by order, car or client…')"
      /></label>
      <select v-model="statusFilter" :aria-label="$t('Status')">
        <option value="">{{ $t('All statuses') }}</option>
        <option v-for="status in statuses" :key="status" :value="status">{{ $t(status) }}</option>
      </select>
      <span class="filter-count" role="status"
        >{{ pagination?.total ?? 0 }} {{ $t('Orders') }}</span
      >
      <button v-if="query || statusFilter" class="button secondary" @click="resetFilters">
        {{ $t('Reset filters') }}
      </button>
    </div>
    <div
      v-if="!isLoading && (query || statusFilter) && !filteredOrders.length"
      class="card empty-block"
    >
      {{ $t('No orders match the filters') }}
    </div>
    <div class="orders-table-wrapper" :aria-busy="isLoading">
      <div class="orders-table">
        <div class="table-header">
          <span> {{ $t('Order') }} </span>
          <span> {{ $t('Vehicle') }} </span>
          <span> {{ $t('Plate') }} </span>
          <span> {{ $t('Customer') }} </span>
          <span> {{ $t('Status') }} </span>
          <span> {{ $t('Price') }} </span>
          <span> {{ $t('Actions') }} </span>
        </div>

        <div v-if="isLoading" class="table-message" role="status">
          {{ $t('Loading orders...') }}
        </div>

        <template v-else>
          <OrderRow
            v-for="order in filteredOrders"
            :key="order.id"
            :order="order"
            :disabled="isBusy || isLoading"
            :deleting="deletingOrderId === order.id"
            @edit="editOrder"
            @delete="deleteOrder"
          />

          <div v-if="orders.length === 0 && !loadError" class="empty-state">
            <strong> {{ $t('No orders yet') }} </strong>
            <span> {{ $t('Create your first workshop order.') }} </span>
          </div>
        </template>
      </div>
    </div>
    <ResourcePager :data="pagination" :busy="isBusy" @change="loadOrders" />
  </section>
</template>

<style scoped>
.header-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip-path: inset(50%);
  white-space: nowrap;
}
fieldset.form-grid {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}
.field-error {
  color: #b42318;
  font-size: 12px;
}
.form-group [aria-invalid='true'] {
  border-color: #b42318;
}
button:focus-visible {
  outline: 2px solid var(--focus);
  outline-offset: 3px;
}
.orders-page {
  width: 100%;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;

  margin-bottom: 24px;
}

.page-header h1 {
  margin: 0;

  font-size: var(--heading-page);
  font-weight: 590;
  line-height: 1.2;
}

.page-header p {
  margin: 6px 0 0;

  color: var(--muted);
  font-size: 14px;
}

.primary-button,
.secondary-button {
  min-height: 40px;
  padding: 9px 16px;

  border-radius: 6px;

  font-size: 14px;
  font-weight: 510;

  cursor: pointer;

  transition:
    background 0.15s ease,
    border-color 0.15s ease,
    opacity 0.15s ease;
}

.primary-button {
  border: 1px solid var(--action);

  color: var(--action-text);
  background: var(--action);
}

.primary-button:hover:not(:disabled) {
  background: #f0fc46;
}

.secondary-button {
  border: 1px solid var(--border);

  color: var(--text);
  background: var(--surface);
}

.secondary-button:hover:not(:disabled) {
  border-color: #ccc;
  background: var(--surface-soft);
}

.primary-button:disabled,
.secondary-button:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.order-form {
  margin-bottom: 24px;
  padding: 22px;

  border: 1px solid var(--border);
  border-radius: 12px;

  background: var(--surface);
}

.form-header {
  margin-bottom: 20px;
}

.form-header h2 {
  margin: 0;

  font-size: 16px;
  font-weight: 590;
}

.form-header p {
  margin: 5px 0 0;

  color: var(--muted);
  font-size: 13px;
}

.form-grid {
  display: grid;
  grid-template-columns:
    minmax(180px, 1.5fr)
    minmax(145px, 1fr)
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
  color: var(--muted);

  font-size: 12px;
  font-weight: 510;
}

.form-group input,
.form-group select,
.form-group textarea {
  width: 100%;
  min-width: 0;

  border: 1px solid var(--border);
  border-radius: 6px;
  outline: none;

  color: var(--text);
  background: var(--surface);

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
  box-shadow: none;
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

  border: 1px solid var(--border);
  border-radius: 6px;

  color: var(--text);
  background: var(--surface);

  font-size: 14px;
}

.orders-table-wrapper {
  width: 100%;
  overflow-x: auto;

  border: 1px solid var(--border);
  border-radius: 12px;

  background: var(--surface);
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
    minmax(145px, 1fr)
    90px
    150px;

  gap: 16px;
  align-items: center;

  padding: 14px 20px;

  color: var(--muted);
  background: var(--surface-soft);

  font-size: 13px;
  font-weight: 510;
}

.table-message,
.empty-state {
  padding: 56px 20px;

  color: var(--muted);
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
  color: var(--text);
  font-weight: 510;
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

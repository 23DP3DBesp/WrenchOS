<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute } from 'vue-router'
import { ordersApi, orderStatuses } from '../services/orders'
import { localeTag, t } from '../services/preferences'
import { money } from '../services/format'
import OrderLineItems from '../components/orders/OrderLineItems.vue'
import OrderAttachments from '../components/orders/OrderAttachments.vue'
import OrderNotes from '../components/orders/OrderNotes.vue'
import OrderParts from '../components/orders/OrderParts.vue'
import HoverHint from '../components/common/HoverHint.vue'
import StatusBadge from '../components/common/StatusBadge.vue'
import AppIcon from '../components/common/AppIcon.vue'
import { currentUser } from '../services/auth'
const partsPanel = ref(null),
  labourPanel = ref(null),
  notesPanel = ref(null),
  attachmentsPanel = ref(null)
async function quickAction(kind) {
  const panel = {
    parts: partsPanel,
    labour: labourPanel,
    notes: notesPanel,
    attachments: attachmentsPanel,
  }[kind]?.value
  if (!panel) return
  if (kind === 'attachments') panel.choose()
  else if (kind === 'notes') panel.focus()
  else await panel.open()
  await nextTick()
  panel.$el?.scrollIntoView({ behavior: 'auto', block: 'start' })
}
function beforeUnload(event) {
  if (attachmentsBusy.value || saving.value) {
    event.preventDefault()
    event.returnValue = ''
  }
}
onMounted(() => window.addEventListener('beforeunload', beforeUnload))
onBeforeRouteLeave(
  () =>
    !(attachmentsBusy.value || saving.value) ||
    window.confirm(t('A file or request is still pending. Leave this repair?')),
)
const pricingError = ref(false)
const pricingBusy = ref(false)
let pricingVersion = 0
const route = useRoute()
const order = ref(null)
const loading = ref(false)
const saving = ref(false)
const attachmentsBusy = ref(false)
const notesBusy = ref(false)
const partsBusy = ref(false)
const labourBusy = ref(false)
const error = ref('')
const statusError = ref('')
const saved = ref(false)
const selectedStatus = ref('')
let controller
let generation = 0
async function load() {
  pricingVersion++
  pricingBusy.value = false
  pricingError.value = false
  controller?.abort()
  const request = new AbortController()
  controller = request
  generation++
  loading.value = true
  saving.value = false
  order.value = null
  error.value = ''
  statusError.value = ''
  saved.value = false
  try {
    const result = await ordersApi.get(route.params.id, request.signal)
    if (!request.signal.aborted) {
      order.value = result
      selectedStatus.value = result.status
    }
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 404
          ? 'Order not found.'
          : 'Could not load this order. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
async function saveStatus() {
  if (saving.value || !order.value || selectedStatus.value === order.value.status) return
  const version = generation
  const id = order.value.id
  saving.value = true
  statusError.value = ''
  saved.value = false
  try {
    const result = await ordersApi.status(id, selectedStatus.value, order.value.status)
    if (version === generation) {
      order.value.status = result.status
      order.value.completed_at = result.completed_at
      selectedStatus.value = result.status
      saved.value = true
    }
  } catch (failure) {
    if (version === generation)
      statusError.value =
        failure.response?.status === 409
          ? 'The status changed. Refresh before trying again.'
          : failure.response?.status === 404
            ? 'This order no longer exists. Reload the orders before continuing.'
            : 'Could not save the status. Refresh to check the current status before retrying.'
  } finally {
    if (version === generation) saving.value = false
  }
}
async function refreshPricing(convert = false) {
  const id = order.value?.id
  const version = ++pricingVersion
  pricingBusy.value = true
  pricingError.value = false
  try {
    const result = convert ? await ordersApi.automaticPricing(id) : await ordersApi.get(id)
    if (order.value?.id === id && version === pricingVersion) {
      order.value.price = result.price
      order.value.pricing = result.pricing
      order.value.pricing_mode = result.pricing_mode
    }
  } catch {
    if (version === pricingVersion) pricingError.value = true
  } finally {
    if (version === pricingVersion) pricingBusy.value = false
  }
}
function date(value) {
  return new Date(value).toLocaleString(localeTag(), { dateStyle: 'medium', timeStyle: 'short' })
}
watch(() => route.params.id, load, { immediate: true })
watch(selectedStatus, () => {
  saved.value = false
})
onUnmounted(() => {
  window.removeEventListener('beforeunload', beforeUnload)
  generation++
  controller?.abort()
})
</script>
<template>
  <section class="repair-page">
    <RouterLink :to="{ name: 'orders' }" class="back-link">{{ $t('← All orders') }}</RouterLink>
    <div v-if="loading" class="card empty-block" role="status">{{ $t('Loading order…') }}</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <h1>{{ $t(error) }}</h1>
      <button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <template v-else-if="order">
      <header class="resource-header">
        <div>
          <span class="eyebrow">{{ $t('Order #') }}{{ order.id }}</span>
          <h1 class="repair-plate">{{ order.plate || order.car }}</h1>
          <p>{{ order.car }}</p>
        </div>
        <div class="resource-actions">
          <RouterLink class="button secondary" :to="`/documents/${order.id}`">{{
            $t('Print / Save PDF')
          }}</RouterLink>
          <StatusBadge :status="order.status" /><RouterLink
            v-if="currentUser?.role === 'Admin' && !saving && !partsBusy && !labourBusy && !notesBusy && !attachmentsBusy"
            :to="{ name: 'orders', query: { edit: order.id } }"
            class="button secondary"
            >{{ $t('Edit order') }}</RouterLink
          ><button
            type="button"
            class="button secondary"
            :disabled="saving || partsBusy || labourBusy || notesBusy || attachmentsBusy"
            @click="load"
          >
            {{ $t('Refresh') }}
          </button>
        </div>
      </header>
      <div class="repair-toolbar" :aria-label="$t('Repair actions')">
        <div class="module-actions">
          <button class="button secondary" type="button" @click="quickAction('notes')">
            {{ $t('Add note') }}
          </button>
          <button class="button secondary" type="button" @click="quickAction('attachments')">
            {{ $t('Add photo / video') }}
          </button>
          <button v-if="currentUser?.role === 'Admin'" class="button secondary" type="button" @click="quickAction('labour')">
            {{ $t('Add work item') }}
          </button>
          <button v-if="currentUser?.role === 'Admin'" class="button secondary" type="button" @click="quickAction('parts')">
            {{ $t('Add part') }}
          </button>
        </div>
        <label class="repair-status"
          >{{ $t('Status')
          }}<select v-model="selectedStatus" :disabled="saving" @change="saveStatus">
            <option v-for="status in orderStatuses" :key="status" :value="status">
              {{ $t(status) }}
            </option>
          </select></label
        >
        <p v-if="statusError" role="alert">
          {{ $t(statusError) }}
          <button class="button secondary" :disabled="saving || attachmentsBusy" @click="load">
            {{ $t('Reload') }}
          </button>
        </p>
        <p v-else-if="saved" role="status">{{ $t('Status saved.') }}</p>
      </div>
      <div class="order-detail-grid">
        <div class="order-detail-main">
          <section class="card order-description">
            <header class="card-heading">
              <h2>{{ $t('Customer request') }}</h2>
            </header>
            <p>{{ order.customer_request || $t('No customer request recorded') }}</p>
          </section>
          <section class="card order-description">
            <header class="card-heading">
              <h2>{{ $t('Work description') }}</h2>
            </header>
            <p>{{ order.description || $t('No description') }}</p>
          </section>
          <OrderParts
            ref="partsPanel"
            :key="order.id"
            :order-id="order.id"
            :read-only="currentUser?.role !== 'Admin'"
            @changed="refreshPricing()"
            @busy="partsBusy = $event"
          />
          <OrderLineItems
            ref="labourPanel"
            :key="'labour-' + order.id"
            kind="labour"
            :order-id="order.id"
            :read-only="currentUser?.role !== 'Admin'"
            @changed="refreshPricing()"
            @busy="labourBusy = $event"
          />
          <OrderAttachments
            ref="attachmentsPanel"
            :key="'attachments-' + order.id"
            :order-id="order.id"
            @busy="attachmentsBusy = $event"
          />
          <OrderNotes
            ref="notesPanel"
            :key="'notes-' + order.id"
            :order-id="order.id"
            @busy="notesBusy = $event"
          />
        </div>
        <aside class="order-detail-summary" :aria-label="$t('Order summary')">
          <section class="card">
            <header class="card-heading">
              <h2>{{ $t('Vehicle') }}</h2>
              <AppIcon name="car" />
            </header>
            <h2>{{ order.car }}</h2>
            <dl class="client-contact">
              <dt>{{ $t('License plate') }}</dt>
              <dd>{{ order.plate || $t('Not recorded') }}</dd>
              <dt>{{ $t('Mileage at intake') }}</dt>
              <dd>{{ $km(order.mileage) }}</dd>
              <template v-if="order.vehicle"
                ><dt>VIN</dt>
                <dd>{{ order.vehicle.vin || $t('Not provided') }}</dd></template
              >
            </dl>
            <RouterLink
              v-if="order.vehicle"
              :to="{ name: 'car-detail', params: { id: order.vehicle.id } }"
              class="button secondary"
              >{{ $t('Open car') }}</RouterLink
            >
            <HoverHint v-else :text="$t('This order uses manually entered vehicle details.')" />
          </section>
          <section class="card">
            <header class="card-heading">
              <h2>{{ $t('Customer at intake') }}</h2>
              <AppIcon name="user" />
            </header>
            <h2>{{ order.customer || $t('Not recorded') }}</h2>
            <p v-if="!order.client && order.appointment?.phone">
              <a :href="`tel:${order.appointment.phone}`">{{ order.appointment.phone }}</a>
            </p>
            <dl v-if="order.client" class="client-contact">
              <dt>{{ $t('Phone') }}</dt>
              <dd>
                <a v-if="order.client.phone" :href="`tel:${order.client.phone}`">{{
                  order.client.phone
                }}</a
                ><span v-else>{{ $t('Not provided') }}</span>
              </dd>
              <dt>{{ $t('Email') }}</dt>
              <dd>
                <a v-if="order.client.email" :href="`mailto:${order.client.email}`">{{
                  order.client.email
                }}</a
                ><span v-else>{{ $t('Not provided') }}</span>
              </dd>
            </dl>
            <RouterLink
              v-if="order.client"
              :to="{ name: 'client-detail', params: { id: order.client.id } }"
              class="button secondary"
              >{{ $t('Open client') }}</RouterLink
            >
            <HoverHint
              :text="
                $t('The customer name is saved at intake. Linked contact details are current.')
              "
            />
          </section>
          <section class="card">
            <header class="card-heading">
              <h2>{{ $t('Status') }}</h2>
            </header>
            <StatusBadge :status="order.status" />
            <HoverHint :text="$t('Use the status selector above. Changes save immediately.')" />
          </section>
          <section class="card">
            <header class="card-heading">
              <h2>{{ $t('Total') }}</h2>
            </header>
            <strong class="order-total">{{ money(order.price) }}</strong>
            <p class="card-footnote">
              {{
                $t(
                  order.pricing_mode === 'automatic'
                    ? 'The total is calculated from parts and labour.'
                    : 'This order uses a previously entered total.',
                )
              }}
            </p>
          </section>
          <section v-if="order.pricing" class="card pricing-breakdown">
            <h2>{{ $t('Cost breakdown') }}</h2>
            <dl>
              <dt>{{ $t('Parts') }}</dt>
              <dd>{{ money(order.pricing.parts) }}</dd>
              <dt>{{ $t('Labour') }}</dt>
              <dd>{{ money(order.pricing.labour) }}</dd>
              <dt>{{ $t('Calculated total') }}</dt>
              <dd>{{ money(order.pricing.total) }}</dd>
              <template v-if="currentUser?.role === 'Admin'">
                <dt>{{ $t('Purchase price') }}</dt>
                <dd>{{ money(order.pricing.purchase) }}</dd>
                <dt>{{ $t('Part margin') }}</dt>
                <dd>{{ money(order.pricing.parts_margin) }}</dd>
              </template>
            </dl>
            <p v-if="pricingError" role="alert">
              {{ $t('Could not refresh the total.') }}
              <button class="button secondary" @click="refreshPricing()">{{ $t('Retry') }}</button>
            </p>
            <p v-if="pricingBusy" role="status">{{ $t('Updating total…') }}</p>
            <template v-if="order.pricing_mode !== 'automatic'"
              ><p class="card-footnote">
                {{ $t('Switching replaces the entered total with the sum of parts and labour.') }}
              </p>
              <button
                type="button"
                class="button secondary"
                :disabled="pricingBusy || partsBusy || labourBusy || notesBusy || attachmentsBusy"
                @click="refreshPricing(true)"
              >
                {{ $t('Use calculated total') }}
              </button></template
            >
          </section>
          <section class="card">
            <header class="card-heading">
              <h2>{{ $t('Order dates') }}</h2>
            </header>
            <dl class="order-dates">
              <dt>{{ $t('Created') }}</dt>
              <dd>
                <time :datetime="order.created_at">{{ date(order.created_at) }}</time>
              </dd>
              <template v-if="order.status === 'Completed'"
                ><dt>{{ $t('Completed on') }}</dt>
                <dd>
                  <time v-if="order.completed_at" :datetime="order.completed_at">{{
                    date(order.completed_at)
                  }}</time
                  ><span v-else>{{ $t('Completion date not recorded') }}</span>
                </dd></template
              >
            </dl>
          </section>
        </aside>
      </div>
    </template>
  </section>
</template>
<style scoped>
.order-detail-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: 20px;
  align-items: start;
}
.order-detail-main {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
  min-width: 0;
}
.order-detail-summary {
  display: grid;
  gap: 18px;
}
.order-description {
  grid-column: 1/-1;
}
.order-description p {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  line-height: 1.8;
}
.order-total {
  font-size: 28px;
  font-variant-numeric: tabular-nums;
}
form {
  display: grid;
  gap: 12px;
}
.status-label,
.order-dates dt {
  color: var(--muted);
  font-size: 12px;
}
select {
  width: 100%;
  min-height: 42px;
  padding: 8px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text);
}
.order-dates {
  margin: 0;
}
.order-dates dd {
  margin: 6px 0 18px;
}
.order-dates dd:last-child {
  margin-bottom: 0;
}
.field-error {
  margin-top: 12px;
  color: #c74338;
  line-height: 1.6;
}
@media (max-width: 1100px) {
  .order-detail-grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .order-detail-summary {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 650px) {
  .order-detail-main,
  .order-detail-summary {
    grid-template-columns: minmax(0, 1fr);
  }
  .order-detail-summary {
    grid-row: auto;
  }
  .order-detail-summary .card {
    padding: 16px;
  }
}
</style>

<script setup>
import { localeTag, t } from '../services/preferences'
import { nextTick, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { vehiclesApi } from '../services/vehicles'
import AppIcon from '../components/common/AppIcon.vue'
import VehicleOrders from '../components/cars/VehicleOrders.vue'
import api from '../services/api'
const route = useRoute()
const router = useRouter()
const car = ref(null)
const loading = ref(false)
const error = ref('')
const deleteError = ref('')
const deleting = ref(false)
const activeTab = ref('overview')
const orderTabsOpened = ref(false)
const planBusy = ref(false)
const planError = ref('')
const planSaved = ref(false)
const planEditing = ref(false)
const recommendationInput = ref(null)
const planEditButton = ref(null)
const servicePlan = ref({
  deferred_recommendation: '',
  next_service_date: '',
  next_service_mileage: '',
  next_service_note: '',
})
const tabs = [
  { id: 'overview', label: 'Overview' },
  { id: 'orders', label: 'Orders' },
  { id: 'history', label: 'Service history' },
]
function moveTab(event, index) {
  const directions = {
    ArrowRight: (index + 1) % tabs.length,
    ArrowLeft: (index + tabs.length - 1) % tabs.length,
    Home: 0,
    End: tabs.length - 1,
  }
  if (!(event.key in directions)) return
  event.preventDefault()
  selectTab(tabs[directions[event.key]].id)
  document.getElementById(`car-tab-${activeTab.value}`)?.focus()
}
function selectTab(tabId) {
  activeTab.value = tabId
  if (tabId !== 'overview') orderTabsOpened.value = true
}
async function beginPlanEdit() {
  planSaved.value = false
  planEditing.value = true
  await nextTick()
  recommendationInput.value?.focus()
}
async function cancelPlanEdit() {
  setPlanDraft(car.value)
  planError.value = ''
  planEditing.value = false
  await nextTick()
  planEditButton.value?.focus()
}
let controller
function setPlanDraft(vehicle) {
  servicePlan.value = {
    deferred_recommendation: vehicle?.service_plan?.deferred_recommendation || '',
    next_service_date: vehicle?.service_plan?.next_service_date?.slice(0, 10) || '',
    next_service_mileage: vehicle?.service_plan?.next_service_mileage ?? '',
    next_service_note: vehicle?.service_plan?.next_service_note || '',
  }
}
function hasServicePlan() {
  return Boolean(
    car.value?.service_plan?.deferred_recommendation ||
    car.value?.service_plan?.next_service_date ||
    (car.value?.service_plan?.next_service_mileage !== null &&
      car.value?.service_plan?.next_service_mileage !== undefined) ||
    car.value?.service_plan?.next_service_note,
  )
}
function telephoneHref(phone) {
  return `tel:${phone.replace(/[^\d+*#]/g, '')}`
}
async function load() {
  controller?.abort()
  const request = new AbortController()
  controller = request
  loading.value = true
  error.value = ''
  deleteError.value = ''
  car.value = null
  try {
    const result = await vehiclesApi.get(route.params.id, request.signal)
    if (!request.signal.aborted) {
      car.value = result
      setPlanDraft(result)
      planEditing.value = false
    }
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 404
          ? 'Car not found.'
          : 'Could not load this car. Please try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(() => route.params.id, load, { immediate: true })
onUnmounted(() => controller?.abort())
async function remove() {
  if (deleting.value || !car.value) return
  const target = car.value
  if (
    !window.confirm(
      t('Delete car {name}? This cannot be undone.', {
        name: `${target.make} ${target.model} (${target.plate || t('No plate')})`,
      }),
    )
  )
    return
  deleting.value = true
  deleteError.value = ''
  try {
    await vehiclesApi.remove(target.id)
    if (String(route.params.id) === String(target.id)) router.replace({ name: 'cars' })
  } catch (failure) {
    deleteError.value =
      failure.response?.status === 409
        ? 'This car has orders or a customer note and cannot be deleted.'
        : 'Could not delete the car. Please try again.'
  } finally {
    deleting.value = false
  }
}
async function saveServicePlan() {
  if (planBusy.value || !car.value) return
  planBusy.value = true
  planError.value = ''
  planSaved.value = false
  try {
    const { data } = await api.put(`/vehicles/${car.value.id}/service-plan`, {
      ...servicePlan.value,
      deferred_recommendation: servicePlan.value.deferred_recommendation || null,
      next_service_date: servicePlan.value.next_service_date || null,
      next_service_mileage:
        servicePlan.value.next_service_mileage === ''
          ? null
          : Number(servicePlan.value.next_service_mileage),
      next_service_note: servicePlan.value.next_service_note || null,
    })
    car.value.service_plan = data
    planSaved.value = true
    planEditing.value = false
    await nextTick()
    planEditButton.value?.focus()
  } catch (failure) {
    planError.value =
      failure.response?.status === 422
        ? 'Please check the service plan fields.'
        : 'Could not save service plan. Please try again.'
  } finally {
    planBusy.value = false
  }
}
const details = [
  ['make', 'Make'],
  ['model', 'Model'],
  ['year', 'Year'],
  ['plate', 'License plate'],
  ['vin', 'VIN / chassis number'],
  ['fuel', 'Fuel'],
]
</script>
<template>
  <section>
    <RouterLink :to="{ name: 'cars' }" class="back-link"> {{ $t('← All cars') }} </RouterLink>
    <div v-if="loading" class="card empty-block" role="status">{{ $t('Loading car…') }}</div>
    <div v-else-if="error" class="card empty-block" role="alert">
      <h1>{{ $t(error) }}</h1>
      <button type="button" class="button secondary" @click="load">{{ $t('Retry') }}</button>
    </div>
    <template v-else-if="car">
      <header class="resource-header">
        <div>
          <span class="eyebrow"> {{ $t('VEHICLE #') }} {{ car.id }}</span>
          <h1>{{ car.make }} {{ car.model }}</h1>
          <p>
            {{ car.plate || $t('No plate recorded') }}
            <span v-if="car.year"> · {{ car.year }}</span>
          </p>
        </div>
        <div class="resource-actions">
          <RouterLink
            :to="{ name: 'orders', query: { new: '1', vehicle: car.id } }"
            class="button primary"
            ><AppIcon name="plus" /> {{ $t('New order') }}
          </RouterLink>
          <RouterLink
            v-if="!deleting"
            :to="{ name: 'car-edit', params: { id: car.id } }"
            class="button secondary"
          >
            {{ $t('Edit car') }}
          </RouterLink>
        </div>
      </header>
      <div class="resource-tabs" role="tablist" :aria-label="$t('Vehicle sections')">
        <button
          v-for="(tab, index) in tabs"
          :id="`car-tab-${tab.id}`"
          :key="tab.id"
          type="button"
          role="tab"
          :aria-selected="activeTab === tab.id"
          aria-controls="car-tab-panel"
          :tabindex="activeTab === tab.id ? 0 : -1"
          @click="selectTab(tab.id)"
          @keydown="moveTab($event, index)"
        >
          {{ $t(tab.label) }}
        </button>
      </div>
      <div id="car-tab-panel" role="tabpanel" :aria-labelledby="`car-tab-${activeTab}`">
        <div v-show="activeTab === 'overview'">
          <div class="client-detail-grid">
            <section class="card">
              <header class="card-heading">
                <h2>{{ $t('Vehicle information') }}</h2>
                <AppIcon name="car" />
              </header>
              <dl class="client-contact">
                <template v-for="[key, label] in details" :key="key"
                  ><dt>{{ $t(label) }}</dt>
                  <dd>{{ car[key] ?? $t('Not provided') }}</dd></template
                >
                <dt>{{ $t('Mileage') }}</dt>
                <dd>
                  {{ car.mileage == null ? $t('Not provided') : $km(car.mileage) }}
                </dd>
              </dl>
            </section>
            <section class="card">
              <header class="card-heading">
                <h2>{{ $t('Owner') }}</h2>
                <AppIcon name="user" />
              </header>
              <dl v-if="car.client" class="client-contact">
                <dt>{{ $t('Name') }}</dt>
                <dd>
                  <RouterLink
                    :to="{ name: 'client-detail', params: { id: car.client.id } }"
                    class="owner-card-link"
                    >{{ car.client.name }}</RouterLink
                  >
                </dd>
                <dt>{{ $t('Phone') }}</dt>
                <dd>
                  <a v-if="car.client.phone" :href="telephoneHref(car.client.phone)">{{
                    car.client.phone
                  }}</a
                  ><span v-else>{{ $t('Not provided') }}</span>
                </dd>
                <dt>{{ $t('Email') }}</dt>
                <dd>
                  <a v-if="car.client.email" :href="`mailto:${car.client.email}`">{{
                    car.client.email
                  }}</a
                  ><span v-else> {{ $t('Not provided') }} </span>
                </dd>
              </dl>
              <div v-else class="empty-block compact-empty">
                <strong> {{ $t('No owner linked') }} </strong
                ><span> {{ $t('Edit this car to select an existing client.') }} </span
                ><RouterLink
                  :to="{ name: 'car-edit', params: { id: car.id } }"
                  class="button secondary"
                >
                  {{ $t('Link a client') }}
                </RouterLink>
              </div>
            </section>
          </div>
          <section v-if="car.customer_note" class="card vehicle-note staff-note">
            <header class="card-heading">
              <h2>{{ $t('Customer note about this vehicle') }}</h2>
            </header>
            <p>{{ car.customer_note }}</p>
            <small v-if="car.customer_note_updated_at"
              >{{ $t('Last updated') }} ·
              {{ new Date(car.customer_note_updated_at).toLocaleString() }}</small
            >
          </section>
          <section class="card vehicle-service-plan">
            <header class="card-heading">
              <div>
                <h2>{{ $t('Maintenance plan') }}</h2>
                <p>{{ $t('Visible to this service team only.') }}</p>
              </div>
              <button
                v-if="!planEditing"
                ref="planEditButton"
                type="button"
                class="button secondary compact"
                @click="beginPlanEdit"
              >
                {{ $t(hasServicePlan() ? 'Edit plan' : 'Add plan') }}
              </button>
            </header>
            <Transition name="reveal" mode="out-in">
              <div v-if="!planEditing" key="summary" class="service-plan-summary">
                <p v-if="car.service_plan?.deferred_recommendation" class="plan-recommendation">
                  <strong>{{ $t('Deferred recommendation') }}</strong
                  ><span>{{ car.service_plan.deferred_recommendation }}</span>
                </p>
                <div
                  v-if="
                    car.service_plan?.next_service_date ||
                    car.service_plan?.next_service_mileage != null
                  "
                  class="plan-next-visit"
                >
                  <div v-if="car.service_plan?.next_service_date">
                    <small>{{ $t('Next service date') }}</small
                    ><strong>{{
                      new Date(
                        `${car.service_plan.next_service_date.slice(0, 10)}T00:00:00`,
                      ).toLocaleDateString(localeTag())
                    }}</strong>
                  </div>
                  <div v-if="car.service_plan?.next_service_mileage != null">
                    <small>{{ $t('Next service mileage (km)') }}</small
                    ><strong>{{ $km(car.service_plan.next_service_mileage) }}</strong>
                  </div>
                  <span v-if="car.next_service_overdue" class="plan-due-badge">{{
                    $t('Due now')
                  }}</span>
                </div>
                <p v-if="car.service_plan?.next_service_note" class="plan-note">
                  {{ car.service_plan.next_service_note }}
                </p>
                <div v-if="!hasServicePlan()" class="empty-block compact-empty">
                  <strong>{{ $t('No maintenance planned yet') }}</strong
                  ><span>{{ $t('Add a date, mileage or a reminder for the next visit.') }}</span>
                </div>
              </div>
              <div v-else key="editor" class="service-plan-editor">
                <div class="service-plan-grid">
                  <label class="client-field service-plan-wide"
                    >{{ $t('Recommendation deferred by customer') }}
                    <textarea
                      ref="recommendationInput"
                      v-model.trim="servicePlan.deferred_recommendation"
                      rows="3"
                      maxlength="2000"
                      :placeholder="$t('For example: replace rear brake pads at the next visit')"
                    />
                  </label>
                  <label class="client-field"
                    >{{ $t('Next service date')
                    }}<input v-model="servicePlan.next_service_date" type="date"
                  /></label>
                  <label class="client-field"
                    >{{ $t('Next service mileage (km)')
                    }}<input
                      v-model="servicePlan.next_service_mileage"
                      type="number"
                      min="0"
                      max="9999999"
                      step="1"
                  /></label>
                  <label class="client-field service-plan-wide"
                    >{{ $t('Plan note')
                    }}<input
                      v-model.trim="servicePlan.next_service_note"
                      maxlength="500"
                      :placeholder="$t('What should be checked or replaced?')"
                  /></label>
                </div>
                <p v-if="planError" class="field-error" role="alert">{{ $t(planError) }}</p>
                <div class="resource-actions">
                  <button
                    type="button"
                    class="button secondary"
                    :disabled="planBusy"
                    @click="cancelPlanEdit"
                  >
                    {{ $t('Cancel') }}</button
                  ><button
                    type="button"
                    class="button primary"
                    :disabled="planBusy"
                    @click="saveServicePlan"
                  >
                    {{ $t(planBusy ? 'Saving…' : 'Save service plan') }}
                  </button>
                </div>
              </div>
            </Transition>
            <Transition name="feedback"
              ><p v-if="planSaved" class="save-feedback" role="status">
                {{ $t('Service plan saved.') }}
              </p></Transition
            >
          </section>
        </div>
        <div v-if="orderTabsOpened" v-show="activeTab !== 'overview'">
          <VehicleOrders :vehicle-id="car.id" :history="activeTab === 'history'" />
        </div>
      </div>
      <div v-if="deleteError" class="connection-error" role="alert">{{ $t(deleteError) }}</div>
      <footer class="client-detail-footer">
        <span> {{ $t('Vehicle details stay available for future visits.') }} </span
        ><button type="button" class="button danger" :disabled="deleting" @click="remove">
          {{ deleting ? $t('Deleting…') : $t('Delete car') }}
        </button>
      </footer>
    </template>
  </section>
</template>
<style scoped>
.vehicle-service-plan {
  margin-top: 18px;
}
.vehicle-service-plan .card-heading > div > p {
  margin: 4px 0 0;
  color: var(--muted);
  font-size: 0.875rem;
}
.service-plan-summary {
  display: grid;
  gap: 12px;
}
.plan-recommendation {
  display: grid;
  gap: 5px;
  margin: 0;
  padding: 12px 14px;
  border-radius: 10px;
  background: var(--surface-soft);
}
.plan-recommendation strong,
.plan-next-visit small {
  color: var(--muted);
  font-size: 0.78rem;
}
.plan-next-visit {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
}
.plan-next-visit > div {
  display: grid;
  gap: 4px;
}
.plan-due-badge {
  padding: 5px 9px;
  border: 1px solid var(--warning-border);
  border-radius: 999px;
  background: var(--warning-bg);
  color: var(--warning-text);
  font-size: 0.78rem;
  font-weight: 700;
}
.plan-note {
  margin: 0;
  color: var(--muted);
}
.service-plan-editor {
  padding-top: 8px;
}
.service-plan-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin: 18px 0;
}
.service-plan-wide {
  grid-column: 1 / -1;
}
.service-plan-grid textarea {
  resize: vertical;
}
@media (max-width: 640px) {
  .service-plan-grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .service-plan-wide {
    grid-column: auto;
  }
}
</style>

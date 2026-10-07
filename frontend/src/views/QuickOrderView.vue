<script setup>
import FieldError from '../components/common/FieldError.vue'
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api'
import { ordersApi } from '../services/orders'
import { vehiclesApi } from '../services/vehicles'
import { homeFor, currentUser } from '../services/auth'
import { t } from '../services/preferences'
import { requestError } from '../services/workshop'
import { useDraft } from '../services/useDraft'
import VehiclePicker from '../components/cars/VehiclePicker.vue'
import DraftNotice from '../components/common/DraftNotice.vue'
const fieldErrors = ref({})
const route = useRoute(),
  router = useRouter(),
  busy = ref(false),
  loading = ref(false),
  error = ref(''),
  appointment = ref(null),
  details = ref(false)
const blank = () => ({
  vehicle: null,
  car: '',
  plate: '',
  customer: '',
  customer_request: '',
  description: '',
  mileage: null,
  request_id: crypto.randomUUID(),
})
const form = ref(blank())
const draft = useDraft(`intake:${route.query.appointment || 'new'}`, form, () => !loading.value)
function selectVehicle(vehicle) {
  form.value.vehicle = vehicle
  if (vehicle) form.value.mileage = vehicle.mileage ?? null
}
function discard() {
  if (!window.confirm(t('Discard this draft?'))) return
  form.value = blank()
  draft.clear()
  error.value = ''
}
async function initialize() {
  loading.value = true
  error.value = ''
  try {
    if (route.query.appointment) {
      appointment.value = (await api.get(`/appointments/${route.query.appointment}`)).data
      if (appointment.value.order_id) {
        await router.replace(`/orders/${appointment.value.order_id}`)
        return
      }
      if (appointment.value.vehicle) form.value.vehicle = appointment.value.vehicle
      form.value.customer = appointment.value.customer
      form.value.customer_request = appointment.value.title
    } else if (route.query.vehicle) selectVehicle(await vehiclesApi.get(route.query.vehicle))
  } catch (failure) {
    fieldErrors.value = failure.response?.data?.errors || {}
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
async function save() {
  fieldErrors.value = {}
  if (busy.value || loading.value) return
  draft.persist()
  busy.value = true
  error.value = ''
  try {
    let order
    if (appointment.value) {
      order = (
        await api.post(`/appointments/${appointment.value.id}/intake`, {
          version: appointment.value.version,
          vehicle_id: form.value.vehicle?.id || null,
          car: form.value.car,
          plate: form.value.plate,
        })
      ).data
    } else {
      order = await ordersApi.create({
        ...form.value,
        vehicle_id: form.value.vehicle?.id || null,
        mileage: form.value.mileage === '' ? null : form.value.mileage,
      })
    }
    draft.clear()
    await router.replace(`/orders/${order.id}`)
  } catch (failure) {
    fieldErrors.value = failure.response?.data?.errors || {}
    error.value = requestError(failure)
  } finally {
    busy.value = false
  }
}
onMounted(initialize)
</script>
<template>
  <section class="module-page quick-intake">
    <header class="resource-header">
      <div>
        <h1>{{ $t('Quick intake') }}</h1>
        <p>{{ $t('Find the car, note the problem and start the repair.') }}</p>
      </div>
      <RouterLink class="button secondary" :to="homeFor(currentUser)">{{ $t('Back') }}</RouterLink>
    </header>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <form class="card module-panel" @submit.prevent="save">
      <fieldset
        class="module-form"
        :disabled="busy || loading || (!!route.query.appointment && !appointment)"
      >
        <VehiclePicker
          :model-value="form.vehicle"
          :compact="true"
          @update:model-value="selectVehicle"
        />
        <template v-if="!form.vehicle">
          <p class="card-footnote">
            {{ $t('New car? Fill in these details without leaving this page.') }}
          </p>
          <div class="module-columns">
            <label
              >{{ $t('Plate')
              }}<input
                v-model.trim="form.plate"
                required
                maxlength="20"
                autocapitalize="characters"
                :aria-invalid="!!fieldErrors.plate" /><FieldError
                :errors="fieldErrors"
                field="plate" /></label
            ><label
              >{{ $t('Vehicle')
              }}<input
                v-model.trim="form.car"
                required
                maxlength="255"
                placeholder="Volkswagen Golf"
                :aria-invalid="!!fieldErrors.car" /><FieldError :errors="fieldErrors" field="car"
            /></label>
          </div>
          <label v-if="!appointment"
            >{{ $t('Client')
            }}<input
              v-model.trim="form.customer"
              required
              maxlength="255"
              :aria-invalid="!!fieldErrors.customer" /><FieldError
              :errors="fieldErrors"
              field="customer"
          /></label>
        </template>
        <div v-if="appointment" class="intake-summary">
          <strong>{{ appointment.customer }}</strong>
          <p>{{ appointment.title }}</p>
          <small>{{ $t('Appointment details will be copied into the order.') }}</small>
        </div>
        <template v-else>
          <label
            >{{ $t('What needs doing?')
            }}<textarea
              v-model="form.customer_request"
              rows="3"
              maxlength="2000"
              :placeholder="$t('For example: knocking from the front, check the brakes')"
              :aria-invalid="!!fieldErrors.customer_request" />
            <FieldError :errors="fieldErrors" field="customer_request"
          /></label>
          <details :open="details" @toggle="details = $event.target.open">
            <summary>{{ $t('Additional details · optional') }}</summary>
            <div class="module-form optional-details">
              <label
                >{{ $t('Mileage')
                }}<input
                  v-model.number="form.mileage"
                  type="number"
                  min="0"
                  max="9999999"
                  step="1"
                  inputmode="numeric" /></label
              ><label
                >{{ $t('Work description')
                }}<textarea
                  v-model="form.description"
                  maxlength="2000"
                  rows="2"
                  :aria-invalid="!!fieldErrors.description" />
                <FieldError :errors="fieldErrors" field="description"
              /></label>
            </div>
          </details>
        </template>
        <DraftNotice
          :restored="draft.restored.value"
          :saved="draft.saved.value"
          :unavailable="draft.unavailable.value"
        />
        <div class="module-actions">
          <button class="button primary">
            {{ $t(busy ? 'Saving…' : 'Create and open repair') }}</button
          ><button v-if="!appointment" type="button" class="button secondary" @click="discard">
            {{ $t('Clear draft') }}
          </button>
        </div>
      </fieldset>
      <p v-if="error" role="alert">
        {{ error }}
        <button
          v-if="route.query.appointment && !appointment"
          type="button"
          class="button secondary"
          @click="initialize"
        >
          {{ $t('Retry') }}
        </button>
      </p>
    </form>
  </section>
</template>

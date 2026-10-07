<script setup>
import { useUnsavedForm } from '../services/useUnsavedForm'
import { t } from '../services/preferences'
import FieldError from '../components/common/FieldError.vue'
import AppIcon from '../components/common/AppIcon.vue'
import HoverHint from '../components/common/HoverHint.vue'
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'
import VehiclePicker from '../components/cars/VehiclePicker.vue'
import ResourcePager from '../components/common/ResourcePager.vue'
import { dateInZone, displayDate, localInput, timestamp, requestError } from '../services/workshop'
const fieldErrors = ref({})
const router = useRouter()
const date = ref(dateInZone()),
  timezone = ref('Europe/Riga'),
  data = ref(null),
  loading = ref(false),
  busy = ref(false),
  error = ref(''),
  formError = ref(''),
  saved = ref(false)
const form = ref(null),
  vehicle = ref(null)
const unsaved = useUnsavedForm(() => ({ form: form.value, vehicle: vehicle.value?.id }))
const localTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone
const statuses = ['Scheduled', 'Confirmed', 'Completed', 'Cancelled']
async function load(page = 1) {
  loading.value = true
  error.value = ''
  data.value = null
  try {
    data.value = (await api.get('/appointments', { params: { date: date.value, page } })).data
  } catch (failure) {
    fieldErrors.value = failure.response?.data?.errors || {}
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
async function admit(item) {
  if (busy.value) return
  if (!item.vehicle_id) {
    await router.push({ name: 'order-new', query: { appointment: item.id } })
    return
  }
  busy.value = true
  error.value = ''
  try {
    const order = (await api.post(`/appointments/${item.id}/intake`, { version: item.version }))
      .data
    await router.push(`/orders/${order.id}`)
  } catch (failure) {
    fieldErrors.value = failure.response?.data?.errors || {}
    error.value = requestError(failure)
  } finally {
    busy.value = false
  }
}
function edit(item) {
  fieldErrors.value = {}
  saved.value = false
  formError.value = ''
  vehicle.value = item?.vehicle || null
  form.value = item
    ? { ...item, starts_at: localInput(item.starts_at), ends_at: localInput(item.ends_at) }
    : {
        title: '',
        customer: '',
        phone: '',
        bay: '1',
        starts_at: `${date.value}T09:00`,
        ends_at: `${date.value}T10:00`,
        status: 'Scheduled',
        notes: '',
      }
  unsaved.markSaved()
}
function cancelEdit() {
  if (unsaved.dirty() && !window.confirm(t('Leave without saving your changes?'))) return
  form.value = null
  vehicle.value = null
  unsaved.markSaved()
}
function selectVehicle(value) {
  vehicle.value = value
  if (value?.client) {
    form.value.customer = value.client.name
    form.value.phone = value.client.phone || ''
  }
}
async function save() {
  fieldErrors.value = {}
  busy.value = true
  formError.value = ''
  try {
    const payload = {
      ...form.value,
      vehicle_id: vehicle.value?.id || null,
      starts_at: timestamp(form.value.starts_at),
      ends_at: timestamp(form.value.ends_at),
    }
    if (form.value.id) await api.put(`/appointments/${form.value.id}`, payload)
    else await api.post('/appointments', payload)
    date.value = dateInZone(new Date(payload.starts_at), timezone.value)
    form.value = null
    vehicle.value = null
    unsaved.markSaved()
    saved.value = true
    await load()
  } catch (failure) {
    fieldErrors.value = failure.response?.data?.errors || {}
    formError.value = requestError(failure)
  } finally {
    busy.value = false
  }
}
onMounted(async () => {
  try {
    timezone.value = (await api.get('/settings')).data.timezone
    date.value = dateInZone(new Date(), timezone.value)
  } catch (failure) {
    fieldErrors.value = failure.response?.data?.errors || {}
    error.value = requestError(failure)
    return
  }
  await load()
})
</script>
<template>
  <section class="module-page calendar-page">
    <header class="resource-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t('Calendar') }}</h1>
          <HoverHint :text="$t('Bookings, service bays and arrival times.')" />
        </div>
      </div>
      <button class="button primary" :disabled="busy || loading || !!form" @click="edit(null)">
        {{ $t('New appointment') }}
      </button>
    </header>
    <form class="module-actions calendar-filters" @submit.prevent="load()">
      <label class="module-label"
        >{{ $t('Date')
        }}<input v-model="date" type="date" required :disabled="loading || busy" /></label
      ><button class="button secondary" :disabled="loading || busy">{{ $t('Show') }}</button
      ><span class="muted">{{ timezone }}</span>
    </form>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="saved" role="status">{{ $t('Appointment saved.') }}</p>
    <form v-if="form" class="card module-panel" @submit.prevent="save">
      <h2>{{ $t(form.id ? 'Edit appointment' : 'New appointment') }}</h2>
      <fieldset class="module-form" :disabled="busy">
        <VehiclePicker :model-value="vehicle" @update:model-value="selectVehicle" />
        <div class="module-columns">
          <label
            >{{ $t('Service / reason')
            }}<input
              v-model="form.title"
              required
              maxlength="160"
              :aria-invalid="!!fieldErrors.title" /><FieldError :errors="fieldErrors" field="title"
          /></label>
          <label
            >{{ $t('Client')
            }}<input
              v-model="form.customer"
              required
              maxlength="255"
              :aria-invalid="!!fieldErrors.customer" /><FieldError
              :errors="fieldErrors"
              field="customer"
          /></label>
          <label
            >{{ $t('Phone')
            }}<input
              v-model="form.phone"
              maxlength="40"
              :aria-invalid="!!fieldErrors.phone" /><FieldError :errors="fieldErrors" field="phone"
          /></label>
          <label
            >{{ $t('Service bay')
            }}<input
              v-model="form.bay"
              required
              maxlength="64"
              :aria-invalid="!!fieldErrors.bay" /><FieldError :errors="fieldErrors" field="bay"
          /></label>
          <label
            >{{ $t('Start')
            }}<input
              v-model="form.starts_at"
              type="datetime-local"
              required
              :aria-invalid="!!fieldErrors.starts_at" /><FieldError
              :errors="fieldErrors"
              field="starts_at"
          /></label>
          <label
            >{{ $t('End')
            }}<input
              v-model="form.ends_at"
              type="datetime-local"
              required
              :aria-invalid="!!fieldErrors.ends_at" /><FieldError
              :errors="fieldErrors"
              field="ends_at"
          /></label>
          <label
            >{{ $t('Status')
            }}<select v-model="form.status" :aria-invalid="!!fieldErrors.status">
              <option v-for="status in statuses" :key="status" :value="status">
                {{ $t(status) }}
              </option></select
            ><FieldError :errors="fieldErrors" field="status"
          /></label>
        </div>
        <p class="card-footnote">
          {{ $t('Enter times in your browser timezone:') }} {{ localTimezone }}.
          {{ $t('Cancelled bookings release the service bay.') }}
        </p>
        <label
          >{{ $t('Notes')
          }}<textarea
            v-model="form.notes"
            rows="3"
            maxlength="2000"
            :aria-invalid="!!fieldErrors.notes" /><FieldError :errors="fieldErrors" field="notes"
        /></label>
        <p v-if="formError" role="alert">{{ formError }}</p>
        <div class="module-actions">
          <button class="button primary">{{ $t(busy ? 'Saving…' : 'Save') }}</button
          ><button type="button" class="button secondary" @click="cancelEdit">
            {{ $t('Cancel') }}
          </button>
        </div>
      </fieldset>
    </form>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <section v-else-if="data" class="card module-panel">
      <div v-if="!data.data.length" class="calendar-empty">
        <AppIcon name="calendar" />
        <h2>{{ $t('No appointments for this day.') }}</h2>
        <p>{{ $t('Choose another date or add an appointment.') }}</p>
      </div>
      <article v-for="item in data.data" :key="item.id" class="appointment-row">
        <div>
          <strong>{{ item.title }}</strong>
          <p>
            {{ displayDate(item.starts_at, timezone) }} — {{ displayDate(item.ends_at, timezone) }}
          </p>
          <small
            >{{ $t('Service bay') }} {{ item.bay }} · {{ item.customer
            }}<template v-if="item.phone"> · {{ item.phone }}</template></small
          >
          <p v-if="item.vehicle">
            <RouterLink :to="`/cars/${item.vehicle.id}`"
              >{{ item.vehicle.make }} {{ item.vehicle.model }} ·
              {{ item.vehicle.plate }}</RouterLink
            >
          </p>
          <p v-if="item.notes" class="preserve-lines">{{ item.notes }}</p>
        </div>
        <div class="module-actions">
          <span class="status-badge">{{ $t(item.status) }}</span>
          <RouterLink
            v-if="item.order_id"
            class="button primary"
            :to="`/orders/${item.order_id}`"
            >{{ $t('Open repair') }}</RouterLink
          >
          <button
            v-else-if="['Scheduled', 'Confirmed'].includes(item.status)"
            class="button primary"
            :disabled="busy || !!form"
            @click="admit(item)"
          >
            {{ $t('Accept a car') }}
          </button>
          <button
            class="button secondary"
            :disabled="busy || !!form || item.status === 'Accepted'"
            @click="edit(item)"
          >
            {{ $t('Edit') }}
          </button>
        </div>
      </article>
      <ResourcePager :data="data" :busy="loading || busy" @change="load" />
    </section>
  </section>
</template>

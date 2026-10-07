<script setup>
import { onMounted, ref } from 'vue'
import api from '../../services/api'
import { t } from '../../services/preferences'
import { money, requestError } from '../../services/workshop'
const items = ref([]),
  form = ref(null),
  busy = ref(false),
  loading = ref(false),
  error = ref('')
async function load() {
  loading.value = true
  error.value = ''
  try {
    items.value = (await api.get('/labour-templates')).data
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
function edit(item) {
  form.value = item
    ? { ...item, name: t(item.name), customer_price: item.customer_price ?? '' }
    : { name: '', customer_price: '', note: '' }
  error.value = ''
}
async function save() {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    const payload = {
      ...form.value,
      customer_price: form.value.customer_price === '' ? null : form.value.customer_price,
    }
    if (form.value.id) await api.put(`/labour-templates/${form.value.id}`, payload)
    else await api.post('/labour-templates', payload)
    form.value = null
    await load()
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    busy.value = false
  }
}
async function remove(item) {
  if (!window.confirm(t('Delete this template? Existing orders will not change.'))) return
  busy.value = true
  error.value = ''
  try {
    await api.delete(`/labour-templates/${item.id}`)
    await load()
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    busy.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="card module-panel">
    <header class="resource-header">
      <div>
        <h2>{{ $t('Work templates') }}</h2>
        <p>{{ $t('Set common work names and optional prices once for the whole workshop.') }}</p>
      </div>
      <button class="button secondary" :disabled="busy || loading || !!form" @click="edit(null)">
        {{ $t('Add template') }}
      </button>
    </header>
    <p v-if="error" role="alert">
      {{ error }}
      <button class="button secondary" :disabled="busy || loading" @click="load">
        {{ $t('Reload') }}
      </button>
    </p>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <form v-if="form" @submit.prevent="save">
      <fieldset class="module-form" :disabled="busy">
        <label
          >{{ $t('Work name') }}<input v-model.trim="form.name" required maxlength="255" /></label
        ><label
          >{{ $t('Customer price (€)') }} · {{ $t('Optional')
          }}<input
            v-model="form.customer_price"
            type="number"
            min="0"
            max="999999.99"
            step="0.01"
            inputmode="decimal" /></label
        ><label
          >{{ $t('Work note') }}<textarea v-model="form.note" maxlength="2000" rows="2" />
        </label>
        <p class="card-footnote">
          {{ $t('Leave the price blank when it must be agreed per repair.') }}
        </p>
        <div class="module-actions">
          <button class="button primary">{{ $t('Save') }}</button
          ><button type="button" class="button secondary" @click="form = null">
            {{ $t('Cancel') }}
          </button>
        </div>
      </fieldset>
    </form>
    <article v-for="item in items" :key="item.id" class="appointment-row">
      <div>
        <strong>{{ $t(item.name) }}</strong
        ><small>{{
          item.customer_price != null ? money(item.customer_price) : $t('Price agreed per repair')
        }}</small>
      </div>
      <div class="module-actions">
        <button class="button secondary" :disabled="busy || !!form" @click="edit(item)">
          {{ $t('Edit') }}</button
        ><button class="button danger" :disabled="busy || !!form" @click="remove(item)">
          {{ $t('Delete') }}
        </button>
      </div>
    </article>
  </section>
</template>

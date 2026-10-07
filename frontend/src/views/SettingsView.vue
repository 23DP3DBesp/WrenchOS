<script setup>
import { useUnsavedForm } from '../services/useUnsavedForm'
import HoverHint from '../components/common/HoverHint.vue'
import { onMounted, ref } from 'vue'
import LabourTemplates from '../components/orders/LabourTemplates.vue'
import api from '../services/api'
import { currentUser } from '../services/auth'
import { locale, theme } from '../services/preferences'
import { requestError } from '../services/workshop'
const form = ref(null),
  loading = ref(true),
  busy = ref(false),
  error = ref(''),
  saved = ref(false)
const unsaved = useUnsavedForm(() => form.value)
async function load() {
  loading.value = true
  error.value = ''
  try {
    form.value = (await api.get('/settings')).data
    unsaved.markSaved()
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    loading.value = false
  }
}
async function save() {
  busy.value = true
  error.value = ''
  saved.value = false
  try {
    form.value = (await api.put('/settings', form.value)).data
    unsaved.markSaved()
    saved.value = true
  } catch (failure) {
    error.value = requestError(failure)
  } finally {
    busy.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="module-page">
    <header class="resource-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t('Settings') }}</h1>
          <HoverHint :text="$t('Workshop details and your workspace preferences.')" />
        </div>
      </div>
    </header>
    <p v-if="error" role="alert">
      {{ error }}
      <button class="button secondary" :disabled="loading || busy" @click="load">
        {{ $t('Reload') }}
      </button>
    </p>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <div class="module-columns">
      <form v-if="form" class="card module-panel" @submit.prevent="save">
        <h2>{{ $t('Workshop details') }}</h2>
        <fieldset class="module-form" :disabled="busy || currentUser?.role !== 'Admin'">
          <label
            >{{ $t('Workshop name') }}<input v-model="form.name" required maxlength="255"
          /></label>
          <label
            >{{ $t('Email') }}<input v-model="form.email" type="email" maxlength="255"
          /></label>
          <label>{{ $t('Phone') }}<input v-model="form.phone" maxlength="40" /></label>
          <label
            >{{ $t('Address') }}<textarea v-model="form.address" maxlength="500" rows="2" />
          </label>
          <label
            >{{ $t('Workshop timezone')
            }}<input v-model="form.timezone" required maxlength="64" placeholder="Europe/Riga"
          /></label>
          <label
            >{{ $t('Opening hours')
            }}<textarea
              v-model="form.opening_hours"
              maxlength="500"
              rows="2"
              :placeholder="$t('Mon–Fri 09:00–18:00')"
            />
          </label>
          <button v-if="currentUser?.role === 'Admin'" class="button primary">
            {{ $t(busy ? 'Saving…' : 'Save') }}
          </button>
        </fieldset>
        <p v-if="saved" role="status">{{ $t('Settings saved.') }}</p>
        <p class="card-footnote">
          {{
            $t(
              'These details appear on printed work orders. Currency: EUR. Opening hours are informational.',
            )
          }}
        </p>
        <p v-if="currentUser?.role !== 'Admin'" class="card-footnote">
          {{ $t('Only an administrator can edit workshop details.') }}
        </p>
      </form>
      <section class="card module-panel">
        <h2>{{ $t('Your preferences') }}</h2>
        <div class="module-form">
          <label
            >{{ $t('Language')
            }}<select v-model="locale">
              <option value="ru">Русский</option>
              <option value="en">English</option>
            </select></label
          >
          <label
            >{{ $t('Theme')
            }}<select v-model="theme">
              <option value="dark">{{ $t('Dark theme') }}</option>
              <option value="light">{{ $t('Light theme') }}</option>
            </select></label
          >
        </div>
        <p class="card-footnote">{{ $t('Preferences are saved in this browser.') }}</p>
      </section>
    </div>
    <LabourTemplates v-if="currentUser?.role === 'Admin'" />
  </section>
</template>

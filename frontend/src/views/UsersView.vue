<script setup>
import { onMounted, ref } from 'vue'
import api from '../services/api'
import OwnerPicker from '../components/cars/OwnerPicker.vue'
const users = ref(null),
  loading = ref(false),
  busy = ref(false),
  error = ref(''),
  errors = ref({}),
  success = ref(false)
const name = ref(''),
  email = ref(''),
  password = ref(''),
  role = ref('Mechanic'),
  client = ref(null)
async function load(page = 1) {
  loading.value = true
  error.value = ''
  try {
    users.value = (await api.get('/users', { params: { page } })).data
  } catch {
    error.value = 'Could not load users.'
  } finally {
    loading.value = false
  }
}
async function create() {
  busy.value = true
  errors.value = {}
  success.value = false
  error.value = ''
  try {
    await api.post('/users', {
      name: name.value,
      email: email.value,
      password: password.value,
      role: role.value,
      client_id: role.value === 'User' ? client.value?.id : null,
    })
    name.value = ''
    email.value = ''
    password.value = ''
    client.value = null
    success.value = true
    await load()
  } catch (failure) {
    errors.value = failure.response?.data?.errors || {}
    error.value = 'Could not create account. Check the fields.'
  } finally {
    busy.value = false
  }
}
onMounted(load)
</script>
<template>
  <section class="accounts-page">
    <header class="resource-header">
      <div>
        <h1>{{ $t('Users') }}</h1>
        <p>{{ $t('Manage access to your workshop.') }}</p>
      </div>
    </header>
    <div class="accounts-grid">
      <section class="card account-panel">
        <h2>{{ $t('New account') }}</h2>
        <form class="auth-form" @submit.prevent="create">
          <fieldset :disabled="busy">
            <label for="account-name">{{ $t('Name') }}</label
            ><input id="account-name" v-model="name" required maxlength="255" autocomplete="name" />
            <label for="account-email">{{ $t('Email') }}</label
            ><input
              id="account-email"
              v-model="email"
              required
              type="email"
              maxlength="255"
              autocomplete="off"
            />
            <label for="account-password">{{ $t('Password') }}</label
            ><input
              id="account-password"
              v-model="password"
              required
              type="password"
              minlength="12"
              maxlength="255"
              autocomplete="new-password"
            /><small>{{ $t('At least 12 characters, including letters and numbers.') }}</small>
            <label for="account-role">{{ $t('Role') }}</label
            ><select id="account-role" v-model="role">
              <option v-for="value in ['User', 'Mechanic', 'Admin']" :key="value" :value="value">
                {{ $t(value) }}
              </option>
            </select>
            <p class="card-footnote">
              {{
                $t(
                  role === 'User'
                    ? 'Own vehicles and orders only.'
                    : role === 'Admin'
                      ? 'Full workshop access and account creation.'
                      : 'Workshop orders, parts and labour, including costs.',
                )
              }}
            </p>
            <template v-if="role === 'User'"
              ><strong>{{ $t('Linked client (required)') }}</strong
              ><OwnerPicker v-model="client"
            /></template>
            <ul v-if="Object.keys(errors).length" role="alert">
              <li v-for="(messages, field) in errors" :key="field">{{ $error(messages[0]) }}</li>
            </ul>
            <button type="submit" class="button primary">
              {{ $t(busy ? 'Saving…' : 'Create account') }}
            </button>
          </fieldset>
        </form>
        <p v-if="success" role="status">{{ $t('Account created.') }}</p>
      </section>
      <section class="card account-panel">
        <h2>{{ $t('Users') }}</h2>
        <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
        <p v-if="error" role="alert">
          {{ $t(error) }}
          <button class="button secondary" @click="load()">{{ $t('Retry') }}</button>
        </p>
        <ul class="account-list">
          <li v-for="user in users?.data" :key="user.id">
            <div>
              <strong>{{ user.name }}</strong
              ><small>{{ user.email }}</small>
            </div>
            <span>{{ $t(user.role) }}</span>
          </li>
        </ul>
        <div v-if="users && users.last_page > 1" class="auth-preferences">
          <button
            class="button secondary"
            :disabled="loading || users.current_page === 1"
            @click="load(users.current_page - 1)"
          >
            {{ $t('Previous') }}</button
          ><span>{{ users.current_page }} / {{ users.last_page }}</span
          ><button
            class="button secondary"
            :disabled="loading || users.current_page === users.last_page"
            @click="load(users.current_page + 1)"
          >
            {{ $t('Next') }}
          </button>
        </div>
      </section>
    </div>
  </section>
</template>

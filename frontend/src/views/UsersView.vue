<script setup>
import FieldError from '../components/common/FieldError.vue'
import { onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api'
import { currentUser } from '../services/auth'
import OwnerPicker from '../components/cars/OwnerPicker.vue'
const route = useRoute(),
  router = useRouter()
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
const confirmLink = ref(false),
  userQuery = ref(''),
  roleFilter = ref(''),
  activeFilter = ref('')
const temporaryPassword = ref(''),
  passwordResetFor = ref(null),
  copied = ref(false),
  suspendConfirm = ref(null)
const editRole = ref('User')
const linking = ref(null),
  linkedClient = ref(null),
  linkError = ref(''),
  linkSaved = ref(false)
watch([linkedClient, editRole], () => {
  confirmLink.value = false
})
function openLink(user) {
  confirmLink.value = false
  linking.value = user
  linkedClient.value = user.client || null
  linkError.value = ''
  linkSaved.value = false
  editRole.value = user.role
  temporaryPassword.value = ''
}
async function saveLink() {
  if (busy.value) return
  if (!confirmLink.value) {
    confirmLink.value = true
    return
  }
  busy.value = true
  linkError.value = ''
  try {
    await api.patch(`/users/${linking.value.id}`, {
      role: editRole.value,
      client_id: editRole.value === 'User' ? linkedClient.value?.id || null : null,
    })
    linking.value = null
    confirmLink.value = false
    linkSaved.value = true
    await load(users.value?.current_page || 1)
  } catch (failure) {
    linkError.value =
      failure.response?.status === 422
        ? 'This client is already linked or unavailable. Choose another client.'
        : 'Could not save the link. Your selection has been kept.'
  } finally {
    busy.value = false
  }
}
async function load(page = 1) {
  loading.value = true
  error.value = ''
  try {
    users.value = (
      await api.get('/users', {
        params: {
          page,
          q: userQuery.value || undefined,
          role: roleFilter.value || undefined,
            active: activeFilter.value || undefined,
          ...(route.query.link ? { user_id: route.query.link } : {}),
        },
      })
    ).data
    if (route.query.link && Number(page) === 1) {
      const user = users.value.data.find((item) => String(item.id) === String(route.query.link))
      if (user?.role === 'User') openLink(user)
      await router.replace({ name: 'users' })
    }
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
async function toggleActive(user) {
  if (suspendConfirm.value !== user.id) {
    suspendConfirm.value = user.id
    return
  }
  busy.value = true
  error.value = ''
  try {
    await api.patch(`/users/${user.id}`, { is_active: !user.is_active })
    suspendConfirm.value = null
    await load(users.value?.current_page || 1)
  } catch (failure) {
    error.value =
      failure.response?.status === 409
        ? 'The last administrator cannot be suspended.'
        : 'Could not update account access.'
  } finally {
    busy.value = false
  }
}
async function resetPassword(user) {
  if (passwordResetFor.value !== user.id) {
    passwordResetFor.value = user.id
    temporaryPassword.value = ''
    return
  }
  busy.value = true
  try {
    temporaryPassword.value = (
      await api.post(`/users/${user.id}/reset-password`)
    ).data.temporary_password
    passwordResetFor.value = null
    copied.value = false
  } catch (failure) {
    error.value =
      failure.response?.status === 409
        ? 'Reactivate this account before resetting its password.'
        : 'Could not reset the password.'
  } finally {
    busy.value = false
  }
}
async function copyTemporaryPassword() {
  try {
    await navigator.clipboard.writeText(temporaryPassword.value)
    copied.value = true
  } catch {
    copied.value = false
  }
}
function filterUsers() {
  load(1)
}
if (route.query.active === '0' || route.query.active === '1') {
  activeFilter.value = route.query.active
}
onMounted(() => load())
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
            ><input
              id="account-name"
              v-model="name"
              required
              maxlength="255"
              autocomplete="name"
            /><FieldError :errors="errors" field="name" />
            <label for="account-email">{{ $t('Email') }}</label
            ><input
              id="account-email"
              v-model="email"
              required
              type="email"
              maxlength="255"
              autocomplete="off"
            /><FieldError :errors="errors" field="email" />
            <label for="account-password">{{ $t('Password') }}</label
            ><input
              id="account-password"
              v-model="password"
              required
              type="password"
              minlength="12"
              maxlength="255"
              autocomplete="new-password"
            /><FieldError :errors="errors" field="password" /><small>{{
              $t('At least 12 characters, including letters and numbers.')
            }}</small>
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
              ><FieldError :errors="errors" field="client_id" /><OwnerPicker v-model="client"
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
        <form class="user-filters" @submit.prevent="filterUsers">
          <input
            v-model.trim="userQuery"
            :placeholder="$t('Search accounts')"
            maxlength="255"
          /><select v-model="roleFilter">
            <option value="">{{ $t('All roles') }}</option>
            <option v-for="value in ['User', 'Mechanic', 'Admin']" :key="value" :value="value">
              {{ $t(value) }}
            </option></select
          ><select v-model="activeFilter">
            <option value="">{{ $t('Any access status') }}</option>
            <option value="1">{{ $t('Active') }}</option>
            <option value="0">{{ $t('Suspended') }}</option></select
          ><button class="button secondary">{{ $t('Search') }}</button>
        </form>
        <p v-if="temporaryPassword" class="temporary-password" role="status">
          <strong>{{ $t('Temporary password — copy it now') }}</strong
          ><code>{{ temporaryPassword }}</code
          ><button class="button secondary" @click="copyTemporaryPassword">
            {{ $t(copied ? 'Copied' : 'Copy password') }}
          </button>
        </p>
        <p v-if="linkSaved" role="status">{{ $t('Client account link saved.') }}</p>
        <form v-if="linking" class="module-panel" @submit.prevent="saveLink">
          <strong>{{ linking.email }}</strong>
          <p>
            {{
              $t(
                'Select the client who owns the vehicles. Matching names or email addresses do not grant access.',
              )
            }}
          </p>
          <p>{{ $t('Confirm account changes. Role and client selection determine this account’s access.') }}</p>
          <fieldset :disabled="busy" class="module-form">
            <label
              >{{ $t('Role')
              }}<select v-model="editRole">
                <option
                  v-for="value in ['User', 'Mechanic', 'Admin']"
                  :key="value"
                  :value="value"
                  :disabled="linking.id === currentUser?.id && value !== 'Admin'"
                >
                  {{ $t(value) }}
                </option>
              </select></label
            >
            <div v-if="editRole === 'User'">
              <strong>{{ $t('Linked client') }}</strong
              ><OwnerPicker v-model="linkedClient" />
            </div>
            <p v-if="confirmLink" role="alert">
              {{
                $t('This changes which vehicles and repairs the account can access. Save the link?')
              }}
            </p>
            <p v-if="linkError" role="alert">{{ $t(linkError) }}</p>
            <div class="module-actions">
              <button type="button" class="button secondary" @click="linking = null">
                {{ $t('Cancel') }}</button
              ><button class="button primary">
                {{ $t(busy ? 'Saving…' : confirmLink ? 'Confirm changes' : 'Save') }}
              </button>
            </div>
          </fieldset>
        </form>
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
            <div class="account-access">
              <span class="role-chip" :class="`role-${user.role.toLowerCase()}`">{{
                $t(user.role)
              }}</span>
              <span
                class="access-state"
                :class="user.is_active ? 'access-active' : 'access-suspended'"
                >{{ $t(user.is_active ? 'Active' : 'Suspended') }}</span
              >
              <small v-if="user.role === 'User'">{{
                user.client?.name || $t('No client linked')
              }}</small>
              <div class="account-actions">
                <button class="button secondary" :disabled="busy" @click="openLink(user)">
                  {{ $t('Manage') }}
                </button>
                <button
                  v-if="user.id !== currentUser?.id"
                  class="button secondary"
                  :disabled="busy"
                  @click="toggleActive(user)"
                >
                  {{
                    $t(
                      suspendConfirm === user.id
                        ? 'Confirm access change'
                        : user.is_active
                          ? 'Suspend'
                          : 'Reactivate',
                    )
                  }}
                </button>
                <button
                  v-if="user.id !== currentUser?.id"
                  class="button secondary"
                  :disabled="busy || !user.is_active"
                  @click="resetPassword(user)"
                >
                  {{
                    $t(passwordResetFor === user.id ? 'Confirm password reset' : 'Reset password')
                  }}
                </button>
              </div>
            </div>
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

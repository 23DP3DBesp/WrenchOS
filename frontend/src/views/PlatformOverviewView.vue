<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'
import { currentUser, logout, selectActiveServiceId } from '../services/auth'

const router = useRouter()
const tabs = ['Обзор', 'Сервисы', 'Пользователи', 'Журнал']
const tab = ref('Обзор')
const overview = ref(null)
const services = ref([])
const users = ref([])
const audit = ref(null)
const servicePage = ref(1)
const userPage = ref(1)
const servicePages = ref(1)
const userPages = ref(1)
const serviceQuery = ref('')
const userQuery = ref('')
const auditQuery = ref('')
const auditPages = ref({ platform: 1, accounts: 1, work: 1 })
const showArchived = ref(false)
const selectedService = ref(null)
const selectedUserId = ref(null)
const serviceForm = ref(null)
const recordType = ref('orders')
const records = ref(null)
const recordQuery = ref('')
const recordPage = ref(1)
const createForm = ref(null)
const userForm = ref(null)
const tempPassword = ref('')
const loading = ref(false)
const error = ref('')
const notice = ref('')
const busy = ref(false)

const selectedUser = computed(() => users.value.find((user) => user.id === selectedUserId.value))

function openServiceWorkspace() {
  if (!selectedService.value) return
  selectActiveServiceId(selectedService.value.id)
  router.push('/admin')
}

function messageFor(errorValue) {
  const errors = errorValue.response?.data?.errors
  if (errors) return Object.values(errors).flat().join(' ')
  return errorValue.response?.data?.message || 'Не удалось выполнить операцию. Повторите попытку.'
}

async function run(action) {
  busy.value = true
  error.value = ''
  notice.value = ''
  try {
    await action()
  } catch (actionError) {
    error.value = messageFor(actionError)
  } finally {
    busy.value = false
  }
}

async function loadOverview() {
  const { data } = await api.get('/platform/overview')
  overview.value = data
}

async function loadServices(page = servicePage.value) {
  await run(async () => {
    const { data } = await api.get('/platform/services', {
      params: { page, q: serviceQuery.value || undefined, archived: showArchived.value ? 1 : undefined },
    })
    services.value = data.data
    servicePage.value = data.current_page
    servicePages.value = data.last_page
    if (selectedService.value) await loadService(selectedService.value.id)
  })
}

async function loadService(id) {
  const { data } = await api.get(`/platform/services/${id}`)
  selectedService.value = data
  recordType.value = 'orders'
  recordQuery.value = ''
  serviceForm.value = {
    name: data.name,
    country_code: data.country_code,
    address: data.address || '',
    registration_number: data.registration_number || '',
    contact_email: data.contact_email || '',
    contact_phone: data.contact_phone || '',
    approval_status: data.approval_status,
    operational_status: data.operational_status,
  }
  await loadServiceRecords('orders', 1)
}

async function loadServiceRecords(type = recordType.value, page = 1) {
  if (!selectedService.value) return
  const { data } = await api.get(`/platform/services/${selectedService.value.id}/records`, {
    params: { type, page, q: recordQuery.value || undefined },
  })
  recordType.value = type
  recordPage.value = data.records.current_page
  records.value = data.records
}

async function loadUsers(page = userPage.value) {
  await run(async () => {
    const { data } = await api.get('/platform/users', {
      params: { page, q: userQuery.value || undefined },
    })
    users.value = data.data
    userPage.value = data.current_page
    userPages.value = data.last_page
    if (!users.value.some((user) => user.id === selectedUserId.value)) selectUser(null)
  })
}

function selectUser(user) {
  selectedUserId.value = user?.id ?? null
  tempPassword.value = ''
  userForm.value = user
    ? { name: user.name, email: user.email, is_active: user.is_active }
    : null
}

async function loadAudit(section = null, page = 1) {
  if (section) auditPages.value[section] = page
  else auditPages.value = { platform: 1, accounts: 1, work: 1 }
  await run(async () => {
    const { data } = await api.get('/platform/audit', {
      params: {
        q: auditQuery.value || undefined,
        platform_page: auditPages.value.platform,
        accounts_page: auditPages.value.accounts,
        work_page: auditPages.value.work,
      },
    })
    audit.value = data
    auditPages.value = {
      platform: data.platform.current_page,
      accounts: data.accounts.current_page,
      work: data.work_orders.current_page,
    }
  })
}

async function exportAudit() {
  await run(async () => {
    const { data } = await api.get('/platform/audit/export', { responseType: 'blob' })
    const url = URL.createObjectURL(data)
    const link = document.createElement('a')
    link.href = url
    link.download = 'wrenchos-platform-audit.csv'
    link.click()
    URL.revokeObjectURL(url)
    notice.value = 'Журнал аудита выгружен.'
  })
}

async function selectTab(value) {
  tab.value = value
  error.value = ''
  notice.value = ''
  if (value === 'Обзор' && !overview.value) await run(loadOverview)
  if (value === 'Сервисы') await loadServices(1)
  if (value === 'Пользователи') await loadUsers(1)
  if (value === 'Журнал') await loadAudit()
}

async function createService() {
  await run(async () => {
    const { data } = await api.post('/platform/services', createForm.value)
    createForm.value = null
    showArchived.value = false
    notice.value = `Сервис «${data.name}» создан и активирован.`
    await loadOverview()
    await loadServices(1)
  })
}

async function saveService() {
  if (!selectedService.value || !serviceForm.value) return
  await run(async () => {
    const { data } = await api.patch(`/platform/services/${selectedService.value.id}`, serviceForm.value)
    selectedService.value = { ...selectedService.value, ...data }
    notice.value = 'Данные сервиса сохранены.'
    await loadOverview()
    await loadServices(servicePage.value)
  })
}

async function archiveService() {
  const service = selectedService.value
  const confirmation = window.prompt(`Чтобы архивировать сервис, введите его название точно: ${service.name}`)
  if (confirmation === null) return
  await run(async () => {
    await api.delete(`/platform/services/${service.id}`, { data: { confirmation } })
    notice.value = 'Сервис архивирован. Его записи сохранены.'
    selectedService.value = null
    serviceForm.value = null
    await loadOverview()
    await loadServices(servicePage.value)
  })
}

async function restoreService() {
  const service = selectedService.value
  const confirmation = window.prompt(`Чтобы восстановить сервис, введите его название точно: ${service.name}`)
  if (confirmation === null) return
  await run(async () => {
    await api.post(`/platform/services/${service.id}/restore`, { confirmation })
    notice.value = 'Сервис восстановлен.'
    await loadOverview()
    await loadServices(servicePage.value)
  })
}

async function permanentlyDeleteService() {
  const service = selectedService.value
  const confirmation = window.prompt(
    `Безвозвратное удаление возможно только для пустого сервиса. Введите название точно: ${service.name}`,
  )
  if (confirmation === null) return
  await run(async () => {
    await api.delete(`/platform/services/${service.id}/permanent`, { data: { confirmation } })
    notice.value = 'Пустой сервис удалён безвозвратно.'
    selectedService.value = null
    serviceForm.value = null
    await loadOverview()
    await loadServices(1)
  })
}

async function saveUser() {
  if (!selectedUser.value || !userForm.value) return
  await run(async () => {
    const { data } = await api.patch(`/platform/users/${selectedUser.value.id}`, userForm.value)
    users.value = users.value.map((user) => (user.id === data.id ? { ...user, ...data } : user))
    if (!data.is_active && selectedUser.value) {
      selectedUser.value.memberships.forEach((membership) => {
        if (membership.status === 'active') membership.status = 'suspended'
      })
    }
    notice.value = 'Учётная запись обновлена.'
    await loadOverview()
  })
}

async function saveMembership(membership) {
  await run(async () => {
    const { data } = await api.patch(`/platform/memberships/${membership.id}`, {
      role: membership.role,
      status: membership.status,
    })
    const user = users.value.find((item) => item.id === selectedUserId.value)
    const target = user?.memberships.find((item) => item.id === data.id)
    if (target) Object.assign(target, data)
    notice.value = 'Членство обновлено.'
  })
}

async function resetPassword() {
  if (!selectedUser.value || !window.confirm(`Сбросить пароль для ${selectedUser.value.email}?`)) return
  await run(async () => {
    const { data } = await api.post(`/platform/users/${selectedUser.value.id}/reset-password`)
    tempPassword.value = data.temporary_password
    notice.value = 'Пароль изменён. Скопируйте временный пароль сейчас; повторно он не показывается.'
  })
}

async function copyTempPassword() {
  await navigator.clipboard.writeText(tempPassword.value)
  notice.value = 'Временный пароль скопирован.'
}

async function signOut() {
  await logout()
  await router.push({ name: 'login' })
}

onMounted(async () => {
  loading.value = true
  try {
    await loadOverview()
  } catch (loadError) {
    error.value = messageFor(loadError)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <main class="platform-shell">
    <header class="platform-header">
      <div>
        <p class="platform-eyebrow">WrenchOS · Платформа</p>
        <h1>Центр управления</h1>
        <p>Создатель платформы · {{ currentUser?.name }}</p>
      </div>
      <button class="button secondary" type="button" @click="signOut">Выйти</button>
    </header>

    <nav class="platform-tabs" aria-label="Разделы управления платформой">
      <button
        v-for="item in tabs"
        :key="item"
        type="button"
        class="platform-tab"
        :class="{ selected: tab === item }"
        :aria-current="tab === item ? 'page' : undefined"
        @click="selectTab(item)"
      >
        {{ item }}
      </button>
    </nav>

    <p v-if="error" class="platform-message error" role="alert">{{ error }}</p>
    <p v-if="notice" class="platform-message success" role="status">{{ notice }}</p>
    <p v-if="loading || busy" class="platform-message" role="status">Выполняю…</p>

    <section v-if="tab === 'Обзор' && overview" class="platform-stats" aria-label="Показатели платформы">
      <article class="platform-stat card"><span>Сервисы</span><strong>{{ overview.services.total }}</strong><small>Одобрено: {{ overview.services.approved }} · заявок: {{ overview.services.pending }}</small></article>
      <article class="platform-stat card"><span>Пользователи</span><strong>{{ overview.users }}</strong><small>Активные членства в сервисах: {{ overview.active_memberships }}</small></article>
      <article class="platform-stat card"><span>Автомобили и клиенты</span><strong>{{ overview.vehicles }}</strong><small>Клиентских карточек: {{ overview.clients }}</small></article>
      <article class="platform-stat card"><span>Заказы и записи</span><strong>{{ overview.orders }}</strong><small>Записей: {{ overview.appointments }}</small></article>
      <article class="platform-stat card"><span>Приостановленные сервисы</span><strong>{{ overview.services.suspended }}</strong><small>В архиве: {{ overview.services.archived }}</small></article>
      <button class="button secondary" type="button" :disabled="busy" @click="run(loadOverview)">Обновить сводку</button>
    </section>

    <section v-if="tab === 'Сервисы'" class="platform-grid">
      <div class="platform-panel card">
        <div class="platform-panel-head">
          <h2>Сервисы</h2>
          <button class="button primary" type="button" @click="createForm = createForm ? null : { name: '', country_code: 'LV', address: '', registration_number: '', contact_email: '', contact_phone: '', admin_email: '' }">
            {{ createForm ? 'Закрыть форму' : 'Добавить сервис' }}
          </button>
        </div>
        <form v-if="createForm" class="platform-form" @submit.prevent="createService">
          <h3>Новый сервис</h3>
          <label>Название<input v-model.trim="createForm.name" required maxlength="160" /></label>
          <div class="platform-form-row">
            <label>Страна, код<input v-model.trim="createForm.country_code" required maxlength="2" /></label>
            <label>Email администратора<input v-model.trim="createForm.admin_email" required type="email" /></label>
          </div>
          <label>Адрес<input v-model.trim="createForm.address" maxlength="500" /></label>
          <div class="platform-form-row">
            <label>Регистрационный номер<input v-model.trim="createForm.registration_number" maxlength="100" /></label>
            <label>Контактный email<input v-model.trim="createForm.contact_email" type="email" /></label>
          </div>
          <label>Телефон<input v-model.trim="createForm.contact_phone" maxlength="40" /></label>
          <p class="muted">Указанный активный аккаунт получит роль администратора этого сервиса.</p>
          <button class="button primary" type="submit" :disabled="busy">Создать одобренный сервис</button>
        </form>

        <form class="platform-search" @submit.prevent="loadServices(1)">
          <label class="platform-check"><input v-model="showArchived" type="checkbox" @change="loadServices(1)" /> Архивные</label>
          <input v-model.trim="serviceQuery" aria-label="Поиск сервисов" placeholder="Название, страна, номер, email" />
          <button class="button secondary" type="submit">Найти</button>
        </form>
        <div class="platform-table-wrap">
          <table class="platform-table">
            <thead><tr><th>Сервис</th><th>Статус</th><th>Заказы</th><th>Клиенты</th><th></th></tr></thead>
            <tbody>
              <tr v-for="service in services" :key="service.id" :class="{ chosen: selectedService?.id === service.id }">
                <td><strong>{{ service.name }}</strong><small>#{{ service.id }} · {{ service.country_code }} · {{ service.contact_email || 'email не задан' }}</small></td>
                <td><span class="platform-status">{{ service.deleted_at ? 'Архив' : service.approval_status }} · {{ service.operational_status }}</span></td>
                <td>{{ service.orders_count }}</td>
                <td>{{ service.clients_count }}</td>
                <td><button class="button secondary compact" type="button" @click="run(() => loadService(service.id))">Открыть</button></td>
              </tr>
              <tr v-if="services.length === 0"><td colspan="5" class="empty-cell">Сервисы не найдены.</td></tr>
            </tbody>
          </table>
        </div>
        <div class="platform-pagination">
          <button class="button secondary" type="button" :disabled="servicePage <= 1 || busy" @click="loadServices(servicePage - 1)">Назад</button>
          <span>Страница {{ servicePage }} из {{ servicePages }}</span>
          <button class="button secondary" type="button" :disabled="servicePage >= servicePages || busy" @click="loadServices(servicePage + 1)">Дальше</button>
        </div>
      </div>

      <section v-if="selectedService && serviceForm" class="platform-panel card">
        <div class="platform-panel-head"><div><h2>{{ selectedService.name }}</h2><small>Сервис #{{ selectedService.id }}</small></div><button class="button primary" type="button" @click="openServiceWorkspace">Открыть рабочее место</button></div>
        <div class="platform-counts">
          <span>Клиенты <strong>{{ selectedService.clients_count }}</strong></span>
          <span>Машины <strong>{{ selectedService.vehicles_count }}</strong></span>
          <span>Заказы <strong>{{ selectedService.orders_count }}</strong></span>
          <span>Записи <strong>{{ selectedService.appointments_count }}</strong></span>
        </div>
        <form class="platform-form" @submit.prevent="saveService">
          <label>Название<input v-model.trim="serviceForm.name" required maxlength="160" /></label>
          <div class="platform-form-row">
            <label>Страна<input v-model.trim="serviceForm.country_code" required maxlength="2" /></label>
            <label>Регистрационный номер<input v-model.trim="serviceForm.registration_number" maxlength="100" /></label>
          </div>
          <label>Адрес<input v-model.trim="serviceForm.address" maxlength="500" /></label>
          <div class="platform-form-row">
            <label>Контактный email<input v-model.trim="serviceForm.contact_email" type="email" /></label>
            <label>Телефон<input v-model.trim="serviceForm.contact_phone" maxlength="40" /></label>
          </div>
          <div class="platform-form-row">
            <label>Решение по регистрации<select v-model="serviceForm.approval_status"><option value="pending">На рассмотрении</option><option value="approved">Одобрен</option><option value="rejected">Отклонён</option></select></label>
            <label>Рабочий статус<select v-model="serviceForm.operational_status"><option value="active">Активен</option><option value="suspended">Приостановлен</option></select></label>
          </div>
          <button class="button primary" type="submit" :disabled="busy || selectedService.deleted_at">Сохранить изменения</button>
        </form>
        <div class="platform-members">
          <h3>Сотрудники и роли</h3>
          <div v-for="member in selectedService.memberships" :key="member.id" class="platform-member-row">
            <span><strong>{{ member.name }}</strong><small>{{ member.email }}</small></span>
            <span>{{ member.role }} · {{ member.status }}</span>
          </div>
        </div>
        <div class="platform-record-browser">
          <h3>Данные сервиса</h3>
          <nav class="platform-record-tabs" aria-label="Данные автосервиса">
            <button
              v-for="item in [
                { type: 'orders', label: 'Заказы' },
                { type: 'clients', label: 'Клиенты' },
                { type: 'vehicles', label: 'Автомобили' },
                { type: 'appointments', label: 'Записи' },
                { type: 'memberships', label: 'Членства' },
              ]"
              :key="item.type"
              class="button secondary compact"
              type="button"
              :aria-pressed="recordType === item.type"
              :disabled="busy"
              @click="run(() => loadServiceRecords(item.type, 1))"
            >
              {{ item.label }}
            </button>
          </nav>
          <form class="platform-search" @submit.prevent="run(() => loadServiceRecords(recordType, 1))">
            <input v-model.trim="recordQuery" aria-label="Поиск в данных сервиса" placeholder="Искать в выбранном разделе" />
            <button class="button secondary" type="submit">Найти</button>
          </form>
          <div v-if="records" class="platform-record-list">
            <article v-for="record in records.data" :key="record.id" class="platform-record">
              <strong>
                #{{ record.id }}
                <template v-if="recordType === 'orders'">· {{ record.status }} · {{ record.car }} {{ record.plate }}</template>
                <template v-else-if="recordType === 'clients'">· {{ record.name }}</template>
                <template v-else-if="recordType === 'vehicles'">· {{ record.make }} {{ record.model }} {{ record.year || '' }}</template>
                <template v-else-if="recordType === 'appointments'">· {{ record.title }}</template>
                <template v-else>· {{ record.name }}</template>
              </strong>
              <small v-if="recordType === 'orders'">{{ record.customer }} · {{ record.price }} EUR · {{ record.created_at }}</small>
              <small v-if="recordType === 'orders'">{{ record.customer_request || record.description || 'Нет описания' }}</small>
              <small v-if="recordType === 'clients'">{{ record.email || 'Email не указан' }} · {{ record.phone || 'Телефон не указан' }}</small>
              <small v-if="recordType === 'vehicles'">{{ record.plate || 'Нет номера' }} · VIN {{ record.vin || 'не указан' }} · {{ record.client_name || 'Владелец не указан' }}</small>
              <small v-if="recordType === 'vehicles' && record.customer_note">Заметка владельца: {{ record.customer_note }}</small>
              <small v-if="recordType === 'appointments'">{{ record.customer }} · {{ record.phone || 'Телефон не указан' }} · {{ record.status }} · {{ record.starts_at }}</small>
              <small v-if="recordType === 'appointments' && record.notes">{{ record.notes }}</small>
              <small v-if="recordType === 'memberships'">{{ record.email }} · {{ record.role }} · {{ record.status }}</small>
            </article>
            <p v-if="records.data.length === 0" class="muted">В этом разделе записей нет.</p>
            <div class="platform-pagination">
              <button class="button secondary" type="button" :disabled="recordPage <= 1 || busy" @click="run(() => loadServiceRecords(recordType, recordPage - 1))">Назад</button>
              <span>{{ records.total }} записей · страница {{ recordPage }} из {{ records.last_page }}</span>
              <button class="button secondary" type="button" :disabled="recordPage >= records.last_page || busy" @click="run(() => loadServiceRecords(recordType, recordPage + 1))">Дальше</button>
            </div>
          </div>
        </div>
        <div class="platform-danger-zone">
          <h3>Состояние сервиса</h3>
          <p v-if="selectedService.deleted_at" class="muted">Архив сохраняет данные сервиса и блокирует его рабочий доступ.</p>
          <p v-else class="muted">Архивация закрывает сервис и сохраняет его историю. Безвозвратно удалить можно только пустой сервис.</p>
          <div class="module-actions">
            <button v-if="selectedService.deleted_at" class="button secondary" type="button" :disabled="busy" @click="restoreService">Восстановить</button>
            <button v-if="selectedService.deleted_at" class="button danger" type="button" :disabled="busy" @click="permanentlyDeleteService">Удалить навсегда</button>
            <button v-else class="button danger" type="button" :disabled="busy" @click="archiveService">Архивировать сервис</button>
          </div>
        </div>
      </section>
    </section>

    <section v-if="tab === 'Пользователи'" class="platform-grid">
      <div class="platform-panel card">
        <div class="platform-panel-head"><h2>Все аккаунты</h2></div>
        <form class="platform-search" @submit.prevent="loadUsers(1)">
          <input v-model.trim="userQuery" aria-label="Поиск пользователей" placeholder="Имя или email" />
          <button class="button secondary" type="submit">Найти</button>
        </form>
        <div class="platform-table-wrap">
          <table class="platform-table">
            <thead><tr><th>Аккаунт</th><th>Роль</th><th>Доступ</th><th>Почта</th><th></th></tr></thead>
            <tbody>
              <tr v-for="user in users" :key="user.id" :class="{ chosen: selectedUserId === user.id }">
                <td><strong>{{ user.name }}</strong><small>{{ user.email }} · #{{ user.id }}</small></td>
                <td>{{ user.system_role || user.role }}</td>
                <td>{{ user.is_active ? 'Активен' : 'Приостановлен' }}</td>
                <td><small>{{ user.email_verified_at ? 'Подтверждена' : 'Ожидает подтверждения' }}</small></td>
                <td><button class="button secondary compact" type="button" @click="selectUser(user)">Управлять</button></td>
              </tr>
              <tr v-if="users.length === 0"><td colspan="5" class="empty-cell">Аккаунты не найдены.</td></tr>
            </tbody>
          </table>
        </div>
        <div class="platform-pagination">
          <button class="button secondary" type="button" :disabled="userPage <= 1 || busy" @click="loadUsers(userPage - 1)">Назад</button>
          <span>Страница {{ userPage }} из {{ userPages }}</span>
          <button class="button secondary" type="button" :disabled="userPage >= userPages || busy" @click="loadUsers(userPage + 1)">Дальше</button>
        </div>
      </div>

      <section v-if="selectedUser && userForm" class="platform-panel card">
        <h2>Аккаунт: {{ selectedUser.email }}</h2>
        <p v-if="selectedUser.system_role" class="platform-message">Системные аккаунты защищены от изменения из этой панели.</p>
        <form class="platform-form" @submit.prevent="saveUser">
          <label>Имя<input v-model.trim="userForm.name" required maxlength="255" /></label>
          <label>Email<input v-model.trim="userForm.email" required type="email" /></label>
          <label class="platform-check"><input v-model="userForm.is_active" type="checkbox" :disabled="Boolean(selectedUser.system_role) || selectedUser.id === currentUser?.id" /> Учётная запись активна</label>
          <button class="button primary" type="submit" :disabled="busy || Boolean(selectedUser.system_role)">Сохранить аккаунт</button>
        </form>
        <div class="platform-members">
          <h3>Членства в автосервисах</h3>
          <div v-for="membership in selectedUser.memberships" :key="membership.id" class="platform-membership">
            <div><strong>{{ membership.service_name || `Сервис #${membership.service_id}` }}</strong><small>{{ membership.role }} · {{ membership.status }}</small></div>
            <label>Роль<select v-model="membership.role" :disabled="Boolean(selectedUser.system_role)"><option value="service_admin">Администратор сервиса</option><option value="employee">Сотрудник</option></select></label>
            <label>Доступ<select v-model="membership.status" :disabled="Boolean(selectedUser.system_role)"><option value="active">Активен</option><option value="suspended">Приостановлен</option><option value="invited">Приглашён</option><option value="revoked">Отозван</option></select></label>
            <button class="button secondary compact" type="button" :disabled="busy || Boolean(selectedUser.system_role)" @click="saveMembership(membership)">Применить</button>
          </div>
          <p v-if="selectedUser.memberships.length === 0" class="muted">У аккаунта нет членств в сервисах.</p>
        </div>
        <div v-if="!selectedUser.system_role" class="platform-danger-zone">
          <h3>Доступ к аккаунту</h3>
          <p class="muted">Сброс пароля отключит текущие веб-сессии пользователя. Новый пароль будет показан один раз.</p>
          <button class="button danger" type="button" :disabled="busy || selectedUser.id === currentUser?.id" @click="resetPassword">Сбросить пароль</button>
          <div v-if="tempPassword" class="platform-temporary-password" role="status">
            <code>{{ tempPassword }}</code>
            <button class="button secondary compact" type="button" @click="copyTempPassword">Копировать</button>
          </div>
        </div>
      </section>
    </section>

    <section v-if="tab === 'Журнал'" class="platform-panel card">
      <div class="platform-panel-head"><h2>Журнал платформы</h2><button class="button secondary" type="button" :disabled="busy" @click="exportAudit">Экспорт CSV</button></div>
      <form class="platform-search" @submit.prevent="loadAudit()">
        <input v-model.trim="auditQuery" aria-label="Поиск по журналу" placeholder="Действие или номер заказа" />
        <button class="button secondary" type="submit">Найти</button>
      </form>
      <template v-if="audit">
        <section v-for="section in [
          { key: 'platform', title: 'Действия создателя платформы' },
          { key: 'accounts', title: 'Действия с аккаунтами сервиса' },
          { key: 'work_orders', title: 'История заказов' },
        ]" :key="section.key" class="platform-audit-section">
          <h3>{{ section.title }} <small>({{ audit[section.key].total }})</small></h3>
          <div v-for="event in audit[section.key].data" :key="`${section.key}-${event.id}`" class="platform-audit-row">
            <span class="audit-date">{{ new Date(event.created_at).toLocaleString() }}</span>
            <span v-if="section.key === 'platform'"><strong>{{ event.action }}</strong><small>{{ event.actor?.name || 'Системное событие' }} · {{ event.target_type || 'платформа' }} #{{ event.target_id || '—' }}</small><small v-if="event.details">{{ JSON.stringify(event.details) }}</small></span>
            <span v-else-if="section.key === 'accounts'"><strong>{{ event.action }}</strong><small>{{ event.actor?.name || 'Аккаунт удалён' }} → {{ event.target?.email || 'объект удалён' }}</small><small v-if="event.details">{{ JSON.stringify(event.details) }}</small></span>
            <span v-else><strong>Заказ #{{ event.order_number }} · {{ event.event }}</strong><small>{{ event.actor }} · {{ event.car }} · {{ event.plate }}</small><small>{{ event.from_status || '—' }} → {{ event.to_status || '—' }}</small></span>
          </div>
          <p v-if="audit[section.key].data.length === 0" class="muted">Записей нет.</p>
          <div class="platform-pagination">
            <button class="button secondary" type="button" :disabled="auditPages[section.key === 'work_orders' ? 'work' : section.key] <= 1 || busy" @click="loadAudit(section.key === 'work_orders' ? 'work' : section.key, auditPages[section.key === 'work_orders' ? 'work' : section.key] - 1)">Назад</button>
            <span>Страница {{ auditPages[section.key === 'work_orders' ? 'work' : section.key] }} из {{ audit[section.key].last_page }}</span>
            <button class="button secondary" type="button" :disabled="auditPages[section.key === 'work_orders' ? 'work' : section.key] >= audit[section.key].last_page || busy" @click="loadAudit(section.key === 'work_orders' ? 'work' : section.key, auditPages[section.key === 'work_orders' ? 'work' : section.key] + 1)">Дальше</button>
          </div>
        </section>
      </template>
    </section>
  </main>
</template>

<style scoped>
.platform-shell { min-height: 100vh; padding: clamp(18px, 4vw, 44px); background: var(--surface-soft); color: var(--text); }
.platform-header, .platform-tabs, .platform-grid, .platform-stats { max-width: 1440px; margin-inline: auto; }
.platform-header { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 22px; }
.platform-header h1 { margin: 0; font-size: clamp(24px, 3vw, 32px); }
.platform-header p { margin: 7px 0 0; color: var(--muted); }
.platform-eyebrow { color: var(--blue) !important; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
.platform-tabs { display: flex; gap: 6px; margin-bottom: 22px; border-bottom: 1px solid var(--border); }
.platform-tab { padding: 11px 16px; border: 0; border-bottom: 2px solid transparent; background: transparent; color: var(--muted); cursor: pointer; font: inherit; }
.platform-tab.selected { border-color: var(--blue); color: var(--text); font-weight: 700; }
.platform-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(340px, .85fr); gap: 16px; align-items: start; }
.platform-panel { display: grid; gap: 16px; min-width: 0; padding: 18px; }
.platform-panel h2, .platform-panel h3 { margin: 0; }
.platform-panel h2 { font-size: 19px; }
.platform-panel h3 { font-size: 15px; }
.platform-panel-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.platform-search { display: flex; gap: 10px; align-items: center; }
.platform-search > input { flex: 1; min-width: 150px; }
.platform-shell input:not([type='checkbox']), .platform-shell select { min-width: 0; padding: 9px 10px; border: 1px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text); font: inherit; }
.platform-check { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
.platform-form { display: grid; gap: 12px; padding: 14px; border: 1px solid var(--border); border-radius: 8px; }
.platform-form label, .platform-membership label { display: grid; gap: 6px; min-width: 0; font-size: 12px; color: var(--muted); }
.platform-form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.platform-table-wrap { overflow: auto; }
.platform-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.platform-table th, .platform-table td { padding: 10px 8px; border-bottom: 1px solid var(--border); text-align: start; vertical-align: middle; }
.platform-table th { color: var(--muted); font-weight: 600; }
.platform-table td:first-child { min-width: 190px; }
.platform-table td:first-child small, .platform-member-row small, .platform-audit-row small { display: block; margin-top: 4px; color: var(--muted); overflow-wrap: anywhere; }
.platform-table tr.chosen { background: color-mix(in srgb, var(--blue) 8%, var(--surface)); }
.platform-status { white-space: nowrap; }
.platform-pagination { display: flex; justify-content: space-between; align-items: center; gap: 10px; font-size: 12px; }
.platform-counts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.platform-counts span { display: grid; gap: 4px; padding: 10px; border: 1px solid var(--border); border-radius: 6px; color: var(--muted); font-size: 11px; }
.platform-counts strong { color: var(--text); font-size: 19px; }
.platform-members, .platform-danger-zone { display: grid; gap: 10px; padding-top: 14px; border-top: 1px solid var(--border); }
.platform-record-browser { display: grid; gap: 10px; padding-top: 14px; border-top: 1px solid var(--border); }
.platform-record-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
.platform-record-tabs button[aria-pressed='true'] { border-color: var(--blue); color: var(--text); font-weight: 700; }
.platform-record-list { display: grid; gap: 6px; }
.platform-record { display: grid; gap: 4px; min-width: 0; padding: 10px 0; border-bottom: 1px solid var(--border); overflow-wrap: anywhere; font-size: 12px; }
.platform-record small { color: var(--muted); }
.platform-member-row, .platform-audit-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 12px; }
.platform-member-row > span:first-child, .platform-audit-row > span:last-child { min-width: 0; overflow-wrap: anywhere; }
.platform-membership { display: grid; grid-template-columns: minmax(110px, 1fr) 1fr 1fr auto; gap: 8px; align-items: end; padding: 10px 0; border-bottom: 1px solid var(--border); }
.platform-danger-zone p, .platform-form p { margin: 0; font-size: 12px; }
.platform-temporary-password { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px; border-radius: 6px; background: var(--surface-soft); }
.platform-temporary-password code { overflow-wrap: anywhere; }
.platform-audit-section { display: grid; gap: 6px; margin-top: 8px; }
.platform-audit-section h3 { padding-top: 14px; border-top: 1px solid var(--border); }
.audit-date { flex: 0 0 150px; color: var(--muted); font-variant-numeric: tabular-nums; }
.empty-cell { color: var(--muted); text-align: center !important; }
.platform-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.platform-stat { display: grid; gap: 10px; align-content: start; padding: 18px; }
.platform-stat strong { font-size: 28px; font-variant-numeric: tabular-nums; }
.platform-stat small { color: var(--muted); }
.platform-message { max-width: 1440px; margin: 10px auto; padding: 11px 14px; border: 1px solid var(--border); border-radius: 7px; }
.platform-message.error { border-color: #c77755; }
.platform-message.success { border-color: #43a47c; }
.button.compact { padding: 6px 9px; font-size: 12px; }
.button.danger { border-color: #b84b42; color: #a62b24; }
@media (max-width: 1000px) { .platform-grid { grid-template-columns: 1fr; } }
@media (max-width: 680px) {
  .platform-header { align-items: flex-start; flex-direction: column; }
  .platform-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .platform-form-row { grid-template-columns: 1fr; }
  .platform-membership { grid-template-columns: 1fr 1fr; }
  .platform-counts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .audit-date { flex-basis: 115px; font-size: 10px; }
  .platform-search { align-items: stretch; flex-wrap: wrap; }
}
@media (max-width: 440px) { .platform-stats { grid-template-columns: 1fr; } .platform-panel { padding: 12px; } }
</style>

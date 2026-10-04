import { createRouter, createWebHistory } from 'vue-router'
import { currentUser, ensureSession, homeFor } from '../services/auth'
import LoginView from '../views/LoginView.vue'
import PortalView from '../views/PortalView.vue'
import UsersView from '../views/UsersView.vue'
import AppLayout from '../layouts/AppLayout.vue'
import DashboardView from '../views/DashboardView.vue'
import OrderDetailView from '../views/OrderDetailView.vue'
import OrdersView from '../views/OrdersView.vue'
import ClientsView from '../views/ClientsView.vue'
import ClientEditorView from '../views/ClientEditorView.vue'
import ClientDetailView from '../views/ClientDetailView.vue'
import CarsView from '../views/CarsView.vue'
import CarEditorView from '../views/CarEditorView.vue'
import CarDetailView from '../views/CarDetailView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/register', name: 'register', component: LoginView },
    { path: '/login', name: 'login', component: LoginView },
    { path: '/portal', name: 'portal', component: PortalView, meta: { roles: ['User'] } },
    {
      path: '/',
      component: AppLayout,
      meta: { roles: ['Admin', 'Mechanic'] },
      children: [
        {
          path: '',
          name: 'dashboard',
          component: DashboardView,
        },
        {
          path: 'orders',
          name: 'orders',
          component: OrdersView,
        },
        { path: 'orders/:id', name: 'order-detail', component: OrderDetailView },
        { path: 'users', name: 'users', component: UsersView, meta: { roles: ['Admin'] } },
        { path: 'clients', name: 'clients', component: ClientsView },
        { path: 'clients/new', name: 'client-new', component: ClientEditorView },
        { path: 'clients/:id', name: 'client-detail', component: ClientDetailView },
        { path: 'clients/:id/edit', name: 'client-edit', component: ClientEditorView },
        { path: 'cars', name: 'cars', component: CarsView },
        { path: 'cars/new', name: 'car-new', component: CarEditorView },
        { path: 'cars/:id', name: 'car-detail', component: CarDetailView },
        { path: 'cars/:id/edit', name: 'car-edit', component: CarEditorView },
      ],
    },
  ],
})

router.beforeEach(async (to) => {
  const user = await ensureSession()
  if (['login', 'register'].includes(to.name)) return user ? homeFor(user) : true
  if (!user) return { name: 'login' }
  if (to.meta.roles && !to.meta.roles.includes(user.role)) return homeFor(user)
  return true
})
window.addEventListener('wrench-session-expired', () => {
  currentUser.value = null
  if (router.currentRoute.value.name !== 'login')
    router.replace({ name: 'login', query: { expired: '1' } })
})
export default router

import { createRouter, createWebHistory } from 'vue-router'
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
    {
      path: '/',
      component: AppLayout,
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

export default router

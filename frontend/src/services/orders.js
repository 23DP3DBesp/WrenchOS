import api from './api'

export const orderStatuses = [
  'Waiting',
  'In Progress',
  'Waiting for Parts',
  'Ready',
  'Completed',
  'Cancelled',
]

export const ordersApi = {
  async list() {
    return (await api.get('/orders')).data
  },
  async create(order) {
    return (await api.post('/orders', order)).data
  },
  async update(id, order) {
    return (await api.put(`/orders/${id}`, order)).data
  },
  async remove(id) {
    await api.delete(`/orders/${id}`)
  },
}

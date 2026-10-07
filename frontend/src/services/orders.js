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
  async automaticPricing(id) {
    return (await api.post(`/orders/${id}/automatic-pricing`)).data
  },
  async get(id, signal) {
    return (await api.get(`/orders/${id}`, { signal })).data
  },
  async status(id, status, expectedStatus) {
    return (await api.patch(`/orders/${id}/status`, { status, expected_status: expectedStatus }))
      .data
  },
  async list(params, signal) {
    return (await api.get('/orders', { params, signal })).data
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

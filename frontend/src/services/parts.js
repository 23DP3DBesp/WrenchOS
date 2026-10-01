import api from './api'
export const partsApi = {
  async list(orderId, signal) {
    return (await api.get(`/orders/${orderId}/parts`, { signal })).data
  },
  async create(orderId, part) {
    return (await api.post(`/orders/${orderId}/parts`, part)).data
  },
  async update(orderId, partId, part) {
    return (await api.put(`/orders/${orderId}/parts/${partId}`, part)).data
  },
  async remove(orderId, partId) {
    await api.delete(`/orders/${orderId}/parts/${partId}`)
  },
}

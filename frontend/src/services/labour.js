import api from './api'
export const labourApi = {
  async list(orderId, signal) {
    return (await api.get(`/orders/${orderId}/labours`, { signal })).data
  },
  async create(orderId, labour) {
    return (await api.post(`/orders/${orderId}/labours`, labour)).data
  },
  async update(orderId, labourId, labour) {
    return (await api.put(`/orders/${orderId}/labours/${labourId}`, labour)).data
  },
  async remove(orderId, labourId) {
    await api.delete(`/orders/${orderId}/labours/${labourId}`)
  },
}

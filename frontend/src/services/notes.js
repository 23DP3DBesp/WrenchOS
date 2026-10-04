import api from './api'
export const notesApi = {
  async list(orderId, page = 1, signal) {
    return (await api.get(`/orders/${orderId}/notes`, { params: { page }, signal })).data
  },
  async create(orderId, body) {
    return (await api.post(`/orders/${orderId}/notes`, { body })).data
  },
  async remove(orderId, id) {
    await api.delete(`/orders/${orderId}/notes/${id}`)
  },
}

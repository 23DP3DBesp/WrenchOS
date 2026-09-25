import api from './api'

export const clientsApi = {
  async list(params = {}, signal) {
    return (await api.get('/clients', { params, signal })).data
  },
  async get(id, signal) {
    return (await api.get(`/clients/${id}`, { signal })).data
  },
  async create(client) {
    return (await api.post('/clients', client)).data
  },
  async update(id, client) {
    return (await api.put(`/clients/${id}`, client)).data
  },
  async remove(id) {
    await api.delete(`/clients/${id}`)
  },
}

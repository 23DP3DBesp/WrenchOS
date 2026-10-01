import api from './api'

export const vehiclesApi = {
  async history(id, page = 1, signal) {
    return (await api.get(`/vehicles/${id}/history`, { params: { page }, signal })).data
  },
  async orders(id, page = 1, signal) {
    return (await api.get(`/vehicles/${id}/orders`, { params: { page }, signal })).data
  },
  async list(params = {}, signal) {
    return (await api.get('/vehicles', { params, signal })).data
  },
  async get(id, signal) {
    return (await api.get(`/vehicles/${id}`, { signal })).data
  },
  async create(vehicle) {
    return (await api.post('/vehicles', vehicle)).data
  },
  async update(id, vehicle) {
    return (await api.put(`/vehicles/${id}`, vehicle)).data
  },
  async remove(id) {
    await api.delete(`/vehicles/${id}`)
  },
}

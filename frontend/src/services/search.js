import api from './api'

export async function searchWrenchOS(q, signal) {
  return (await api.get('/search', { params: { q }, signal })).data
}

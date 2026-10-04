import api from './api'
export const attachmentUrl = (orderId, id) =>
  `${api.defaults.baseURL}/orders/${orderId}/attachments/${id}/file`
export const attachmentsApi = {
  async list(orderId, page, signal) {
    return (await api.get(`/orders/${orderId}/attachments`, { params: { page }, signal })).data
  },
  async upload(orderId, file, shared, onUploadProgress) {
    const data = new FormData()
    data.append('file', file)
    data.append('shared_with_client', shared ? '1' : '0')
    return (await api.post(`/orders/${orderId}/attachments`, data, { onUploadProgress })).data
  },
  async share(orderId, id, shared) {
    return (await api.patch(`/orders/${orderId}/attachments/${id}`, { shared_with_client: shared }))
      .data
  },
  async remove(orderId, id) {
    await api.delete(`/orders/${orderId}/attachments/${id}`)
  },
}

import { apiClient } from './api'

export const dashboardService = {
  async getDashboard() {
    const response = await apiClient.get('/dashboard')
    return response.data
  },
}

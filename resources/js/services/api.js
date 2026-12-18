import axios from 'axios'

const API_BASE_URL = '/api'

export const apiClient = axios.create({
  baseURL: API_BASE_URL,
  withCredentials: true,
  headers: {
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

// Add CSRF token to request headers
const token = document.querySelector('meta[name="csrf-token"]')
if (token) {
  apiClient.defaults.headers.common['X-CSRF-TOKEN'] = token.getAttribute('content')
}

export default apiClient

import apiClient from './api'

export const profileService = {
  /**
   * Update user profile
   */
  updateProfile: (data) => {
    return apiClient.post('/profile/update', data)
  },

  /**
   * Get current user profile (can fetch from context/state)
   * This would typically be called on app init
   */
  getCurrentUser: () => {
    return apiClient.get('/user') // Laravel Sanctum endpoint
  }
}

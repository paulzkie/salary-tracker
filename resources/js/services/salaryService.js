import apiClient from './api'

export const salaryService = {
  /**
   * Fetch all salary records with pagination
   */
  fetchSalaries: (page = 1, perPage = 10) => {
    return apiClient.get('/salary_maintenance/get_list_page', {
      params: { page, per_page: perPage }
    })
  },

  /**
   * Fetch monthly summary data
   */
  fetchSalesSummary: () => {
    return apiClient.get('/salary_maintenance/fetch')
  },

  /**
   * Fetch salary by ID
   */
  fetchSalaryById: (id) => {
    return apiClient.get(`/salary_maintenance/id/${id}`)
  },

  /**
   * Create new salary record
   */
  createSalary: (data) => {
    return apiClient.post('/salary_maintenance/insert_data', data)
  },

  /**
   * Update salary record
   */
  updateSalary: (id, data) => {
    return apiClient.put(`/salary_maintenance/update/${id}`, data)
  },

  /**
   * Delete salary record
   */
  deleteSalary: (id) => {
    return apiClient.delete(`/salary_maintenance/delete/${id}`)
  },

  /**
   * Get month details
   */
  fetchMonthDetails: (month, year) => {
    return apiClient.get(`/salary_maintenance/month-details/${month}/${year}`)
  },

  /**
   * Check if date exists
   */
  checkDate: (date) => {
    return apiClient.get('/salary_maintenance/check-date', {
      params: { date }
    })
  },

  /**
   * Save date total sale
   */
  saveDateTotalSale: (data) => {
    return apiClient.post('/salary_maintenance/save_date_total_sale', data)
  }
}

import apiClient from './api'

export const bannedWordService = {
  /**
   * Fetch all banned words
   */
  fetchBannedWords: (page = 1, perPage = 10) => {
    return apiClient.get('/banned_word/get_list', {
      params: { page, per_page: perPage }
    })
  },

  /**
   * Add new banned word
   */
  addBannedWord: (word) => {
    return apiClient.post('/banned_word/add', {
      banned_word: word
    })
  },

  /**
   * Check if word is banned
   */
  checkBannedWord: (word) => {
    return apiClient.post('/banned_word/check', {
      word
    })
  },

  /**
   * Generate an AI reply for pasted conversation text
   */
  generateAiReply: (conversation) => {
    return apiClient.post('/banned_word/ai-reply', {
      conversation
    })
  },

  /**
   * Fetch the status of a queued AI reply request
   */
  getAiReplyStatus: (requestId) => {
    return apiClient.get(`/banned_word/ai-reply-status/${requestId}`)
  },

  /**
   * Update banned word
   */
  updateBannedWord: (id, word) => {
    return apiClient.put(`/banned_word/update/${id}`, {
      banned_word: word
    })
  },

  /**
   * Delete banned word
   */
  deleteBannedWord: (id) => {
    return apiClient.delete(`/banned_word/delete/${id}`)
  }
}

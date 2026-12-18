import React, { createContext, useState, useCallback, useEffect } from 'react'

export const AuthContext = createContext()

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)

  /**
   * Initialize auth state from window object (set by Laravel)
   */
  useEffect(() => {
    const initializeAuth = () => {
      try {
        // Check if Laravel has set the user in window
        if (window.initialUser) {
          setUser(window.initialUser)
        } else {
          // If not set, try to get from API
          console.warn('window.initialUser not found')
        }
        setLoading(false)
      } catch (err) {
        console.error('Auth initialization error:', err)
        setError(err.message)
        setLoading(false)
      }
    }

    initializeAuth()
  }, [])

  /**
   * Logout user
   */
  const logout = useCallback(async () => {
    try {
      setLoading(true)
      // Call logout endpoint
      await fetch('/logout', { method: 'GET' })
      setUser(null)
      window.location.href = '/login'
    } catch (err) {
      setError(err.message)
      setLoading(false)
    }
  }, [])

  /**
   * Update user in context
   */
  const updateUser = useCallback((userData) => {
    setUser(userData)
  }, [])

  const value = {
    user,
    loading,
    error,
    logout,
    updateUser,
    isAuthenticated: !!user
  }

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  )
}

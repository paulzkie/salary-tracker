import { useContext } from 'react'
import React from 'react'
import { AuthContext } from '../context/AuthContext'

/**
 * Custom hook to use auth context
 */
export const useAuth = () => {
  const context = useContext(AuthContext)
  if (!context) {
    throw new Error('useAuth must be used within AuthProvider')
  }
  return context
}

/**
 * Custom hook for loading and error handling
 */
export const useAsyncState = (initialState = null) => {
  const [data, setData] = React.useState(initialState)
  const [loading, setLoading] = React.useState(false)
  const [error, setError] = React.useState(null)

  const setState = React.useCallback((newData) => {
    setData(newData)
  }, [])

  const setLoadingState = React.useCallback((isLoading) => {
    setLoading(isLoading)
  }, [])

  const setErrorState = React.useCallback((err) => {
    setError(err)
  }, [])

  return {
    data,
    loading,
    error,
    setState,
    setLoadingState,
    setErrorState
  }
}

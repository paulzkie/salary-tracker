import './bootstrap.js'
import React from 'react'
import ReactDOM from 'react-dom/client'
import Login from './pages/Login'

if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/serviceworker.js').catch(() => {})
  })
}

const root = ReactDOM.createRoot(document.getElementById('login-root'))
root.render(
  <React.StrictMode>
    <Login />
  </React.StrictMode>
)

import React, { useEffect, useState } from 'react'
import { useAuth } from '../hooks/useAuth'

export const Header = () => {
  const { user, logout } = useAuth()
  const [installPrompt, setInstallPrompt] = useState(null)
  const [canInstall, setCanInstall] = useState(false)

  const handleToggleSidebar = (event) => {
    event.preventDefault()

    if (window.$ && window.$.PushMenu && typeof window.$.PushMenu.toggle === 'function') {
      window.$.PushMenu.toggle()
      return
    }

    document.body.classList.toggle('sidebar-collapse')
    document.body.classList.toggle('sidebar-open')
  }

  useEffect(() => {
    const handleBeforeInstall = (event) => {
      event.preventDefault()
      setInstallPrompt(event)
      setCanInstall(true)
    }

    const handleInstalled = () => {
      setInstallPrompt(null)
      setCanInstall(false)
    }

    window.addEventListener('beforeinstallprompt', handleBeforeInstall)
    window.addEventListener('appinstalled', handleInstalled)

    return () => {
      window.removeEventListener('beforeinstallprompt', handleBeforeInstall)
      window.removeEventListener('appinstalled', handleInstalled)
    }
  }, [])

  const handleInstallClick = async (event) => {
    event.preventDefault()
    if (!installPrompt) return
    installPrompt.prompt()
    await installPrompt.userChoice
    setInstallPrompt(null)
    setCanInstall(false)
  }

  return (
    <nav className="main-header navbar navbar-expand navbar-white navbar-light">
      <ul className="navbar-nav">
        <li className="nav-item">
          <a
            className="nav-link"
            data-widget="pushmenu"
            href="#"
            role="button"
            onClick={handleToggleSidebar}
          >
            <i className="fas fa-bars"></i>
          </a>
        </li>
      </ul>

      <form className="form-inline ml-3">
        <div className="input-group input-group-sm">
          <input
            className="form-control form-control-navbar"
            type="search"
            placeholder="Search for datas & reports..."
            disabled
          />
          <div className="input-group-append">
            <button className="btn btn-navbar" type="submit" disabled>
              <i className="fas fa-search"></i>
            </button>
          </div>
        </div>
      </form>

      <ul className="navbar-nav ml-auto">
        {canInstall && (
          <li className="nav-item">
            <a href="#" className="nav-link" onClick={handleInstallClick}>
              <i className="fas fa-download"></i>
              <span className="ml-2">Install</span>
            </a>
          </li>
        )}
        <li className="nav-item dropdown">
          <a className="nav-link" data-toggle="dropdown" href="#">
            <img
              src="/images/icon/avatar-01.jpg"
              alt={user?.name || 'User'}
              className="img-circle elevation-2"
              style={{ width: 28, height: 28, objectFit: 'cover' }}
            />
            <span className="ml-2">{user?.name || 'User'}</span>
          </a>
          <div className="dropdown-menu dropdown-menu-right">
            <span className="dropdown-item-text text-muted">{user?.email || ''}</span>
            <div className="dropdown-divider"></div>
            <a
              href="#"
              className="dropdown-item"
              onClick={(event) => {
                event.preventDefault()
                logout()
              }}
            >
              <i className="fas fa-sign-out-alt mr-2"></i>Logout
            </a>
          </div>
        </li>
      </ul>
    </nav>
  )
}

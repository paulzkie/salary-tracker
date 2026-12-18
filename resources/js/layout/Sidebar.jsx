import React from 'react'
import { useAuth } from '../hooks/useAuth'

export const Sidebar = ({ activeMenu, onMenuChange }) => {
  const { user, logout } = useAuth()

  const handleMenuClick = (event, itemId, itemPath) => {
    event.preventDefault()
    onMenuChange(itemId, itemPath)

    if (window.matchMedia && window.matchMedia('(max-width: 991.98px)').matches) {
      if (window.$ && window.$.PushMenu && typeof window.$.PushMenu.toggle === 'function') {
        window.$.PushMenu.toggle()
      } else {
        document.body.classList.add('sidebar-collapse')
        document.body.classList.remove('sidebar-open')
      }
    }
  }

  const menuItems = [
    { id: 'home', label: 'Dashboard', icon: 'fas fa-tachometer-alt', path: '/dashboard' },
    { id: 'salary', label: 'Salary Maintenance', icon: 'fas fa-money-bill', path: '/salary_maintenance' },
    { id: 'bannedWords', label: 'Banned Words', icon: 'fas fa-ban', path: '/banned_word' },
    { id: 'profile', label: 'Profile', icon: 'fas fa-user', path: '/profile' },
  ]

  return (
    <aside className="main-sidebar sidebar-dark-primary elevation-4 custom-sidebar">
      <div className="custom-sidebar-brand">
        <img src="/images/icon/salarytracker_logo.png" alt="Salary Tracker" className="custom-sidebar-logo" />
      </div>

      <div className="sidebar">
        <nav className="mt-2">
          <ul className="nav nav-pills nav-sidebar flex-column custom-sidebar-nav" data-widget="treeview" role="menu" data-accordion="false">
            {menuItems.map((item) => (
              <li className="nav-item" key={item.id}>
                <a
                  href={item.path}
                  className={`nav-link ${activeMenu === item.id ? 'active' : ''}`}
                  onClick={(event) => handleMenuClick(event, item.id, item.path)}
                >
                  <i className={`nav-icon ${item.icon}`}></i>
                  <p>{item.label}</p>
                </a>
              </li>
            ))}
            <li className="nav-item mt-3">
              <a
                href="#"
                className="nav-link"
                onClick={(event) => {
                  event.preventDefault()
                  logout()
                }}
              >
                <i className="nav-icon fas fa-sign-out-alt"></i>
                <p>Logout</p>
              </a>
            </li>
          </ul>
        </nav>
      </div>
    </aside>
  )
}

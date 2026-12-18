import { useEffect, useState } from 'react'
import { AuthProvider } from './context/AuthContext'
import { MainLayout } from './layout/MainLayout'
import { Sidebar } from './layout/Sidebar'
import { Header } from './layout/Header'
import { SalaryList } from './features/salary/SalaryList'
import { BannedWordsList } from './features/bannedWords/BannedWordsList'
import { ProfileForm } from './features/profile/ProfileForm'
import { Dashboard } from './features/home/Dashboard'
import { useAuth } from './hooks/useAuth'
import './App.css'

/**
 * Main app content component
 */
function AppContent() {
  const getMenuFromPath = (pathname) => {
    if (pathname.startsWith('/salary_maintenance')) return 'salary'
    if (pathname.startsWith('/banned_word')) return 'bannedWords'
    if (pathname.startsWith('/profile')) return 'profile'
    return 'home'
  }

  const [activeMenu, setActiveMenu] = useState(getMenuFromPath(window.location.pathname))
  const { loading } = useAuth()

  useEffect(() => {
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/serviceworker.js').catch(() => {})
    }
  }, [])

  useEffect(() => {
    const enforceSidebarState = () => {
      if (window.innerWidth >= 992) {
        try {
          localStorage.removeItem('remember.lte.pushmenu')
        } catch (e) {
          // ignore
        }
        document.body.classList.remove('sidebar-collapse')
        document.body.classList.remove('sidebar-open')
      }
    }

    enforceSidebarState()
    const intervalId = window.setInterval(enforceSidebarState, 200)
    const timeoutId = window.setTimeout(() => window.clearInterval(intervalId), 2000)
    window.addEventListener('resize', enforceSidebarState)
    return () => {
      window.clearInterval(intervalId)
      window.clearTimeout(timeoutId)
      window.removeEventListener('resize', enforceSidebarState)
    }
  }, [])

  useEffect(() => {
    const handleLocationChange = () => {
      setActiveMenu(getMenuFromPath(window.location.pathname))
    }

    const originalPushState = window.history.pushState
    const originalReplaceState = window.history.replaceState

    window.history.pushState = function pushState(...args) {
      const result = originalPushState.apply(this, args)
      window.dispatchEvent(new Event('locationchange'))
      return result
    }

    window.history.replaceState = function replaceState(...args) {
      const result = originalReplaceState.apply(this, args)
      window.dispatchEvent(new Event('locationchange'))
      return result
    }

    window.addEventListener('popstate', handleLocationChange)
    window.addEventListener('locationchange', handleLocationChange)
    handleLocationChange()

    return () => {
      window.removeEventListener('popstate', handleLocationChange)
      window.removeEventListener('locationchange', handleLocationChange)
      window.history.pushState = originalPushState
      window.history.replaceState = originalReplaceState
    }
  }, [])

  const handleMenuChange = (menuId, menuPath) => {
    const menuPaths = {
      home: '/dashboard',
      salary: '/salary_maintenance',
      bannedWords: '/banned_word',
      profile: '/profile',
    }

    const nextPath = menuPath || menuPaths[menuId] || '/dashboard'
    if (window.location.pathname !== nextPath) {
      window.history.pushState({}, '', nextPath)
    }
    setActiveMenu(menuId)
  }

  const pageTitles = {
    home: 'Dashboard',
    salary: 'Salary Maintenance',
    bannedWords: 'Banned Words',
    profile: 'Profile',
  }

  const pageTitle = pageTitles[activeMenu] || 'Dashboard'

  if (loading) {
    return (
      <div className="d-flex justify-content-center align-items-center min-vh-100">
        <div className="text-center">
          <div className="spinner-border text-primary" role="status" aria-label="Loading"></div>
          <p className="text-muted mt-3">Loading...</p>
        </div>
      </div>
    )
  }

  const renderContent = () => {
    switch (activeMenu) {
      case 'salary':
        return <SalaryList />
      case 'bannedWords':
        return <BannedWordsList />
      case 'profile':
        return <ProfileForm />
      case 'home':
      default:
        return <Dashboard />
    }
  }

  return (
    <MainLayout
      sidebar={<Sidebar activeMenu={activeMenu} onMenuChange={handleMenuChange} />}
      header={<Header />}
    >
      <section className="content-header">
        <div className="container-fluid">
          <div className="row mb-2">
            <div className="col-sm-6">
              <h1>{pageTitle}</h1>
            </div>
          </div>
        </div>
      </section>
      {renderContent()}
    </MainLayout>
  )
}

/**
 * Main App component with provider
 */
function App() {
  return (
    <AuthProvider>
      <AppContent />
    </AuthProvider>
  )
}

export default App

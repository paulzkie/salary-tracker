import './bootstrap'
import $ from 'jquery'
import 'bootstrap/dist/css/bootstrap.min.css'
import 'admin-lte/dist/css/adminlte.min.css'
import '@fortawesome/fontawesome-free/css/all.min.css'
import React from 'react'
import ReactDOM from 'react-dom/client'
import App from './app.jsx'

window.$ = $
window.jQuery = $

import('bootstrap/dist/js/bootstrap.bundle.min.js')
import('admin-lte/dist/js/adminlte.min.js')

const root = ReactDOM.createRoot(document.getElementById('app'))
root.render(React.createElement(React.StrictMode, null, React.createElement(App)))

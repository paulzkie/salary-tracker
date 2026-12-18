import React from 'react'

export const MainLayout = ({ sidebar, header, children }) => {
  return (
    <div className="wrapper">
      {header}
      {sidebar}
      <div className="content-wrapper">
        {children}
      </div>
    </div>
  )
}

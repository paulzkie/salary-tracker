import React, { useEffect, useState } from 'react'
import Swal from 'sweetalert2'
import { salaryService } from '../../services'

export const SalaryList = () => {
  const [summaryRows, setSummaryRows] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)
  const [usdToPhp, setUsdToPhp] = useState(null)

  useEffect(() => {
    const load = async () => {
      try {
        setLoading(true)
        const response = await salaryService.fetchSalesSummary()
        setSummaryRows(response.data || [])
        setError(null)
      } catch (err) {
        setError(err.message)
      } finally {
        setLoading(false)
      }
    }

    load()
  }, [])

  useEffect(() => {
    const loadRate = async () => {
      try {
        const res = await fetch('https://open.er-api.com/v6/latest/USD')
        const data = await res.json()
        const rate = Number(data?.rates?.PHP)
        setUsdToPhp(Number.isFinite(rate) ? rate : 57)
      } catch {
        setUsdToPhp(57)
      }
    }

    loadRate()
  }, [])

  const handleViewMonth = async (month, year, monthName) => {
    const title = `${monthName || month} ${year} Details`

    Swal.fire({
      title,
      html: 'Loading...',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading()
      },
    })

    try {
      const response = await salaryService.fetchMonthDetails(month, year)
      const rows = response.data || []

      const formatWithPhp = (value) => {
        const usd = Number(value || 0)
        if (!Number.isFinite(usdToPhp)) {
          return `$${formatMoney(usd)}`
        }
        const php = usd * usdToPhp
        return `$${formatMoney(usd)}<br/><small class="text-muted">₱${formatMoney(php)}</small>`
      }

      const tableRows = rows.length
        ? rows
          .map(
            (item) => `
              <tr>
                <td>${item.date ?? ''}</td>
                <td>${formatWithPhp(item.total_sales)}</td>
                <td>${formatWithPhp(item.net_sales_after_8)}</td>
                <td>${formatWithPhp(item.commission_2_percent)}</td>
                <td class="text-right">
                  ${item.encrypted_id
                    ? `<a class="btn btn-sm btn-info" href="/salary_maintenance/id/${item.encrypted_id}">Open</a>`
                    : '<span class="text-muted">N/A</span>'}
                </td>
              </tr>
            `
          )
          .join('')
        : ''

      const html = rows.length
        ? `
          <div class="table-responsive">
            <table class="table table-striped mb-0">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Total Sales</th>
                  <th>Net Sales</th>
                  <th>Commission</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                ${tableRows}
              </tbody>
            </table>
          </div>
        `
        : '<p class="text-muted mb-0">No details available.</p>'

      Swal.fire({
        title,
        html,
        width: '90%',
        showCloseButton: true,
        focusConfirm: false,
      })
    } catch (err) {
      setError(err.message)
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: err.message,
      })
    }
  }

  const handleAddNew = () => {
    window.location.href = '/salary_maintenance/add'
  }

  const formatMoney = (value) => {
    const number = Number(value || 0)
    return number.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  }

  if (loading) {
    return (
      <div className="content">
        <div className="container-fluid">
          <div className="d-flex justify-content-center align-items-center" style={{ minHeight: 200 }}>
            <div className="spinner-border text-primary" role="status" aria-label="Loading"></div>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="content">
      <div className="container-fluid">
        <div className="d-flex justify-content-end mb-3">
          <button className="btn btn-primary" onClick={handleAddNew}>
            <i className="fas fa-plus mr-1"></i> Add
          </button>
        </div>

        {error && (
          <div className="alert alert-danger" role="alert">
            {error}
          </div>
        )}

        <div className="card">
          <div className="card-header">
            <h3 className="card-title">
              <i className="fas fa-receipt mr-2"></i>Monthly Summary
            </h3>
          </div>
          <div className="card-body p-0">
            <div className="table-responsive">
              <table className="table table-striped mb-0">
                <thead>
                  <tr>
                    <th>Month</th>
                    <th>Total Sales</th>
                    <th>Net Sales</th>
                    <th>Commission</th>
                    <th className="text-right">Action</th>
                  </tr>
                </thead>
                <tbody>
                  {summaryRows.length === 0 ? (
                    <tr>
                      <td colSpan={5} className="text-center text-muted py-4">
                        No salary records found.
                      </td>
                    </tr>
                  ) : (
                    summaryRows.map((item) => (
                      <tr key={`${item.year}-${item.month}`}>
                        <td>{item.month_name} {item.year}</td>
                        <td>${formatMoney(item.total_sales)}</td>
                        <td>${formatMoney(item.net_sales_after_8)}</td>
                        <td>${formatMoney(item.commission_2_percent)}</td>
                        <td className="text-right">
                          <button
                            className="btn btn-sm btn-primary"
                            onClick={() => handleViewMonth(item.month, item.year, item.month_name)}
                            aria-label="View details"
                            title="View details"
                          >
                            <i className="fas fa-eye"></i>
                          </button>
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div>
    </div>
  )
}

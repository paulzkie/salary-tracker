import { useEffect, useRef, useState } from 'react'
import Chart from 'chart.js/auto'
import { dashboardService } from '../../services/dashboardService'

const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

const formatCurrency = (value) => {
  if (value === null || value === undefined) return '0.00'
  return Number(value).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

const formatNumber = (value) => {
  if (value === null || value === undefined) return '0'
  return Number(value).toLocaleString('en-US')
}

export function Dashboard() {
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)
  const salesChartRef = useRef(null)
  const chartInstanceRef = useRef(null)

  useEffect(() => {
    let isMounted = true

    const load = async () => {
      try {
        const response = await dashboardService.getDashboard()
        if (isMounted) {
          setData(response)
        }
      } catch (err) {
        if (isMounted) {
          setError(err.message || 'Failed to load dashboard data')
        }
      } finally {
        if (isMounted) {
          setLoading(false)
        }
      }
    }

    load()

    return () => {
      isMounted = false
    }
  }, [])

  useEffect(() => {
    if (!data) return

    if (chartInstanceRef.current) {
      chartInstanceRef.current.destroy()
    }

    const ctx = salesChartRef.current
    if (!ctx) return

    const usdSeries = Array.isArray(data.salesData) ? data.salesData : []
    const phpSeries = Array.isArray(data.salesDataPhp) ? data.salesDataPhp : []

    chartInstanceRef.current = new Chart(ctx, {
      type: 'line',
      data: {
        labels: monthLabels,
        datasets: [
          {
            label: 'Sales (USD)',
            data: usdSeries,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.15)',
            borderWidth: 2,
            fill: true,
            tension: 0.4,
          },
          {
            label: 'Sales (PHP)',
            data: phpSeries,
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
          },
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: {
              color: 'rgba(0,0,0,0.05)',
            },
          },
          x: {
            grid: {
              display: false,
            },
          },
        },
      },
    })

    return () => {
      if (chartInstanceRef.current) {
        chartInstanceRef.current.destroy()
      }
    }
  }, [data])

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

  if (!data) {
    return (
      <div className="content">
        <div className="container-fluid">
          <div className="alert alert-danger" role="alert">
            Unable to load dashboard data.
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="content">
      <div className="container-fluid">
        {error && (
          <div className="alert alert-danger" role="alert">
            {error}
          </div>
        )}

        <div className="row">
          <div className="col-12 col-sm-6 col-md-3">
            <div className="info-box">
              <span className="info-box-icon bg-info elevation-1">
                <i className="fas fa-money-bill"></i>
              </span>
              <div className="info-box-content">
                <span className="info-box-text">Total Sales</span>
                <span className="info-box-number">${formatCurrency(data.totalSales?.usd)}</span>
                <span className="progress-description">PHP {formatCurrency(data.totalSales?.php)}</span>
              </div>
            </div>
          </div>

          <div className="col-12 col-sm-6 col-md-3">
            <div className="info-box">
              <span className="info-box-icon bg-success elevation-1">
                <i className="fas fa-calendar-week"></i>
              </span>
              <div className="info-box-content">
                <span className="info-box-text">Weekly Sales</span>
                <span className="info-box-number">${formatCurrency(data.weeklySales?.usd)}</span>
                <span className="progress-description">PHP {formatCurrency(data.weeklySales?.php)}</span>
              </div>
            </div>
          </div>

          <div className="col-12 col-sm-6 col-md-3">
            <div className="info-box">
              <span className="info-box-icon bg-warning elevation-1">
                <i className="fas fa-calendar-alt"></i>
              </span>
              <div className="info-box-content">
                <span className="info-box-text">Monthly Sales</span>
                <span className="info-box-number">${formatCurrency(data.monthlySales?.usd)}</span>
                <span className="progress-description">PHP {formatCurrency(data.monthlySales?.php)}</span>
              </div>
            </div>
          </div>

          <div className="col-12 col-sm-6 col-md-3">
            <div className="info-box">
              <span className="info-box-icon bg-danger elevation-1">
                <i className="fas fa-percentage"></i>
              </span>
              <div className="info-box-content">
                <span className="info-box-text">Commission (Month)</span>
                <span className="info-box-number">${formatCurrency(data.totalCommission?.usd)}</span>
                <span className="progress-description">PHP {formatCurrency(data.totalCommission?.php)}</span>
              </div>
            </div>
          </div>
        </div>

        <div className="row">
          <div className="col-lg-8">
            <div className="card card-outline card-primary">
              <div className="card-header">
                <h3 className="card-title">
                  <i className="fas fa-chart-line mr-2"></i>Monthly Sales Trend
                </h3>
              </div>
              <div className="card-body" style={{ height: 320 }}>
                <canvas ref={salesChartRef}></canvas>
              </div>
            </div>
          </div>
          <div className="col-lg-4">
            <div className="card card-outline card-info">
              <div className="card-header">
                <h3 className="card-title">
                  <i className="fas fa-info-circle mr-2"></i>Overview
                </h3>
              </div>
              <div className="card-body">
                <dl className="row mb-0">
                  <dt className="col-6">Users</dt>
                  <dd className="col-6 text-right">{formatNumber(data.totalUser)}</dd>
                  <dt className="col-6">Monthly Sales (USD)</dt>
                  <dd className="col-6 text-right">${formatCurrency(data.monthlySales?.usd)}</dd>
                  <dt className="col-6">Monthly Sales (PHP)</dt>
                  <dd className="col-6 text-right">PHP {formatCurrency(data.monthlySales?.php)}</dd>
                  <dt className="col-6">Weekly Sales (USD)</dt>
                  <dd className="col-6 text-right">${formatCurrency(data.weeklySales?.usd)}</dd>
                  <dt className="col-6">Total Sales (USD)</dt>
                  <dd className="col-6 text-right">${formatCurrency(data.totalSales?.usd)}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api'

export async function checkVoucher(flightNumber, date) {
  const res = await fetch(`${API_URL}/check`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify({ flightNumber, date }),
  })

  const data = await res.json()

  if (!res.ok) {
    const error = new Error(data.message || 'Failed to check voucher status.')
    error.status = res.status
    error.errors = data.errors
    throw error
  }

  return data
}

export async function generateVoucher(payload) {
  const res = await fetch(`${API_URL}/generate`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(payload),
  })

  const data = await res.json()

  if (!res.ok) {
    const error = new Error(data.message || 'Failed to generate voucher.')
    error.status = res.status
    error.errors = data.errors
    throw error
  }

  return data
}

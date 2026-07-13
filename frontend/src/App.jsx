import { useState } from 'react'
import { checkVoucher, generateVoucher } from './api'

const AIRCRAFT_OPTIONS = ['ATR', 'Airbus 320', 'Boeing 737 Max']

const initialForm = {
  name: '',
  id: '',
  flightNumber: '',
  date: '',
  aircraft: AIRCRAFT_OPTIONS[0],
}

function formatDisplayDate(isoDate) {
  if (!isoDate) return ''
  const [year, month, day] = isoDate.split('-')
  return `${day}-${month}-${year}`
}

export default function App() {
  const [form, setForm] = useState(initialForm)
  const [status, setStatus] = useState('idle')
  const [seats, setSeats] = useState([])
  const [errorMessage, setErrorMessage] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})

  function handleChange(e) {
    const { name, value } = e.target
    setForm((prev) => ({ ...prev, [name]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setStatus('loading')
    setErrorMessage('')
    setFieldErrors({})
    setSeats([])

    try {
      const { exists } = await checkVoucher(form.flightNumber, form.date)

      if (exists) {
        setStatus('duplicate')
        return
      }

      const result = await generateVoucher({
        name: form.name,
        id: form.id,
        flightNumber: form.flightNumber,
        date: form.date,
        aircraft: form.aircraft,
      })

      setSeats(result.seats)
      setStatus('success')
    } catch (err) {
      if (err.status === 409) {
        setStatus('duplicate')
        return
      }
      if (err.status === 422 && err.errors) {
        setFieldErrors(err.errors)
        setStatus('error')
        setErrorMessage('Please double-check the data you entered.')
        return
      }
      setStatus('error')
      setErrorMessage(err.message || 'An unexpected error occurred. Please try again.')
    }
  }

  function resetForm() {
    setForm(initialForm)
    setStatus('idle')
    setSeats([])
    setErrorMessage('')
    setFieldErrors({})
  }

  return (
    <div className="min-h-screen bg-cloud flex items-center justify-center px-4 py-10">
      <div className="w-full max-w-md">
        <div className="mb-6 flex items-center gap-3">
          <div className="h-10 w-10 rounded-full bg-ink flex items-center justify-center text-beacon text-lg">
            ✈
          </div>
          <div>
            <h1 className="text-ink text-xl font-semibold tracking-tight">Voucher Seat Assignment</h1>
            <p className="text-runway/70 text-sm">Cabin crew tool — flight promo vouchers</p>
          </div>
        </div>

        <form onSubmit={handleSubmit} className="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
          <Field label="Crew Name" error={fieldErrors.name}>
            <input
              name="name"
              value={form.name}
              onChange={handleChange}
              required
              className="input"
              placeholder="Sarah"
            />
          </Field>

          <Field label="Crew ID" error={fieldErrors.id}>
            <input
              name="id"
              value={form.id}
              onChange={handleChange}
              required
              className="input"
              placeholder="98123"
            />
          </Field>

          <Field label="Flight Number" error={fieldErrors.flightNumber}>
            <input
              name="flightNumber"
              value={form.flightNumber}
              onChange={handleChange}
              required
              className="input font-mono uppercase"
              placeholder="GA102"
            />
          </Field>

          <Field label="Flight Date" error={fieldErrors.date}>
            <input
              type="date"
              name="date"
              value={form.date}
              onChange={handleChange}
              required
              className="input"
            />
            {form.date && (
              <p className="mt-1 text-xs text-runway/60">Format sent: {formatDisplayDate(form.date)}</p>
            )}
          </Field>

          <Field label="Aircraft Type" error={fieldErrors.aircraft}>
            <select name="aircraft" value={form.aircraft} onChange={handleChange} className="input">
              {AIRCRAFT_OPTIONS.map((option) => (
                <option key={option} value={option}>
                  {option}
                </option>
              ))}
            </select>
          </Field>

          <button
            type="submit"
            disabled={status === 'loading'}
            className="w-full bg-ink hover:bg-runway transition-colors text-white font-medium rounded-lg py-2.5 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {status === 'loading' ? 'Processing...' : 'Generate Vouchers'}
          </button>
        </form>

        {status === 'success' && seats.length > 0 && (
          <div className="mt-4 bg-white rounded-2xl border border-emerald-200 p-6">
            <p className="text-sm text-emerald-700 font-medium mb-3">3 seats successfully assigned</p>
            <div className="flex gap-3">
              {seats.map((seat) => (
                <span
                  key={seat}
                  className="flex-1 text-center font-mono text-lg font-semibold bg-emerald-50 text-emerald-800 rounded-lg py-3 border border-emerald-200"
                >
                  {seat}
                </span>
              ))}
            </div>
            <button onClick={resetForm} className="mt-4 text-sm text-runway underline">
              Create new voucher
            </button>
          </div>
        )}

        {status === 'duplicate' && (
          <div className="mt-4 bg-white rounded-2xl border border-amber-200 p-6">
            <p className="text-sm text-amber-800">
              Vouchers for flight{' '}
              <span className="font-mono font-semibold">{form.flightNumber || '-'}</span> on{' '}
              {formatDisplayDate(form.date)} have already been generated.
            </p>
            <button onClick={resetForm} className="mt-3 text-sm text-runway underline">
              Try another flight
            </button>
          </div>
        )}

        {status === 'error' && (
          <div className="mt-4 bg-white rounded-2xl border border-red-200 p-6">
            <p className="text-sm text-red-700">{errorMessage}</p>
          </div>
        )}
      </div>
    </div>
  )
}

function Field({ label, error, children }) {
  return (
    <label className="block">
      <span className="block text-sm font-medium text-ink/80 mb-1">{label}</span>
      {children}
      {error && <p className="mt-1 text-xs text-red-600">{Array.isArray(error) ? error[0] : error}</p>}
    </label>
  )
}

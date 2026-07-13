# Voucher Seat Assignment

A web application for an airline promotional campaign. For each flight, the system
assigns **3 unique, randomly generated seat numbers** to voucher winners. The seat
map differs depending on the aircraft type, and duplicate voucher assignments for
the same flight number on the same date are prevented.

The project consists of a **Laravel REST API** (backend) and a **React** (frontend)
that consumes two endpoints: `POST /api/check` and `POST /api/generate`.

## Tech Stack

- **Backend:** Laravel 13, PHP 8.3, SQLite
- **Frontend:** React (Vite) + Tailwind CSS
- **Tooling:** Docker Compose (optional)

## Project Structure

```
project/
├── frontend/   # React (Vite + Tailwind)
├── backend/    # Laravel (Controllers, Requests, Services, Models, Migrations, Tests)
├── docker-compose.yml
└── README.md
```

## Prerequisites

- PHP 8.3+
- Composer 2.x
- Node.js 18+ and npm
- (Optional) Docker & Docker Compose

## Backend Setup (Laravel)

```bash
cd backend

# Install dependencies
composer install

# Configure environment
cp .env.example .env
php artisan key:generate

# Create the SQLite database file
touch database/database.sqlite
# On Windows PowerShell instead: New-Item database/database.sqlite -ItemType File

# Run migrations
php artisan migrate

# Start the server
php artisan serve
# API available at http://localhost:8000/api
```

CORS is configured in `config/cors.php` to allow the frontend at
`http://localhost:5173`.

### Running Tests

The backend ships with a Feature test suite covering the seat generation logic,
validation, duplicate prevention, and both API endpoints.

```bash
php artisan test
```

## Frontend Setup (React)

```bash
cd frontend

# Install dependencies
npm install

# Configure environment
cp .env.example .env
# VITE_API_URL=http://localhost:8000/api (already the default)

# Start the dev server
npm run dev
# Open http://localhost:5173
```

## Running with Docker (Optional)

From the project root:

```bash
docker-compose up --build
```

- Backend: http://localhost:8000 (migrations run automatically on start)
- Frontend: http://localhost:5173

## API Endpoints

### `POST /api/check`

Checks whether voucher assignments already exist for a given flight number and date.

**Request**

```json
{
  "flightNumber": "GA102",
  "date": "2025-07-12"
}
```

**Response** — `200 OK`

```json
{
  "exists": true
}
```

### `POST /api/generate`

Generates three unique random seats valid for the aircraft layout, persists the
record, and returns the generated seats.

**Request**

```json
{
  "name": "Sarah",
  "id": "98123",
  "flightNumber": "ID102",
  "date": "2025-07-12",
  "aircraft": "Airbus 320"
}
```

**Response** — `201 Created`

```json
{
  "success": true,
  "seats": ["3B", "7C", "14D"]
}
```

**Response** — `409 Conflict` (vouchers already exist for this flight + date)

```json
{
  "success": false,
  "message": "Vouchers have already been generated for this flight and date."
}
```

Validation errors are returned as `422 Unprocessable Entity` in Laravel's standard
format (`{ "message": ..., "errors": { ... } }`).

## Seat Layout Reference

| Aircraft       | Rows | Seat Letters      |
|----------------|------|-------------------|
| ATR            | 1–18 | A, C, D, F        |
| Airbus 320     | 1–32 | A, B, C, D, E, F  |
| Boeing 737 Max | 1–32 | A, B, C, D, E, F  |

ATR aircraft skip letters **B** and **E** (4-seat rows); the Airbus 320 and
Boeing 737 Max use the full 6-seat layout.

## Implementation Notes

- **Seat generation** (`app/Services/SeatGeneratorService.php`): all valid seats
  for the aircraft are built, shuffled, and 3 unique ones are returned.
- **Duplicate prevention**: enforced at the application level (`/api/check` and a
  re-check before insert in `/api/generate`) **and** guaranteed at the database
  level via a composite unique constraint on `flight_number` + `flight_date`,
  which also protects against race conditions between two near-simultaneous
  requests.
- **Validation**: handled by Laravel Form Request classes
  (`CheckVoucherRequest`, `GenerateVoucherRequest`) with custom messages, not
  inline in the controller.
- **Response formatting**: kept consistent through an API Resource
  (`VoucherResource`).

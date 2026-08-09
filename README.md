# Clinic Appointment Booking

A small full-stack demo: patients book a free slot with a doctor, the backend enforces no double-bookings, and available times are computed from each doctor's working hours and existing appointments.

Built to demonstrate a Laravel + Vue stack similar to production healthcare scheduling systems — API design, validation, and a race-condition-safe booking flow — without any real client or patient data.

## Stack

- **Backend:** PHP 8.2, Laravel 11, MySQL/SQLite
- **Frontend:** Vue 3 (Composition API), Vite
- **Testing:** PHPUnit (Feature tests for booking + conflict handling)

## Features

- List doctors and their specialties
- Compute free slots for a doctor on a given date, based on working hours and slot length
- Book an appointment, with server-side conflict detection to prevent double-booking the same slot
- Cancel an appointment (soft status change, not a hard delete)
- Feature tests covering the booking flow and the double-booking edge case

## How availability is calculated

`App\Services\AvailabilityService` builds the doctor's working day into fixed-length slots, then filters out any slot that overlaps an existing non-cancelled appointment. The same overlap check is enforced again server-side at booking time (`Appointment::scopeOverlapping`), so two patients can't win a race on the same slot even if the frontend shows it as free for both of them for a moment.

## Getting started

```bash
git clone https://github.com/ssathsara/clinic-appointment-booking.git
cd clinic-appointment-booking

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed

npm install
npm run build   # or: npm run dev

php artisan serve
```

Visit `http://localhost:8000` to use the booking UI.

## Running tests

```bash
php artisan test
```

## API

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/doctors` | List doctors |
| GET | `/api/doctors/{id}/availability?date=YYYY-MM-DD` | Free slots for a doctor on a date |
| GET | `/api/appointments` | List all appointments |
| POST | `/api/appointments` | Book an appointment |
| DELETE | `/api/appointments/{id}` | Cancel an appointment |

## Notes

This is an independent demo project, not affiliated with or derived from any employer's codebase.

# BusGo — Online Bus Booking System

BusGo is a full-stack academic web application that demonstrates online bus reservations using PHP and a relational database. Users can register, search for scheduled buses, select seats, enter passenger details, confirm demo bookings and download PDF tickets.

## Live Demo

[Open BusGo Website](https://busgo-booking.infinityfreeapp.com/)

Accessible on mobile phones and laptops without installing any software.

**Note:** This is an academic demonstration project. No real payments or travel reservations are processed.


## Features

- Seven-city route network with AC and Non-AC buses.
- PDF tickets with journey dates, a bus icon, passenger details and safety instructions.

- User registration, login and logout with password hashing and session-based authentication.
- Bus search by source, destination and journey date.
- Interactive seat layout with available, selected and booked seat states.
- Automatic fare calculation and server-side fare validation.
- Passenger information validation and booking confirmation with a generated PNR.
- Double-booking prevention using database transactions, availability checks and a unique seat constraint.
- PDF ticket viewing and downloading using FPDF.
- User-specific booking history and ticket access checks.
- Responsive homepage and layouts for smaller screens.

## Technologies

| Layer | Technology |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript |
| Backend | PHP 8.x |
| Database | MariaDB / MySQL-compatible SQL, MySQLi |
| Web server | Apache (XAMPP) |
| Database administration | phpMyAdmin |
| PDF generation | FPDF |
| Development editor | Visual Studio Code |

## Application workflow

Registration / Login → Search Buses → View Available Buses → Select Seats → Enter Passenger Details → Validate Availability → Confirm Booking → Generate PNR → View / Download PDF → My Bookings

If a selected seat becomes unavailable, the booking request is rejected and the user must choose another seat.

## Project structure

```text
bus_booking_system/
├── config/
│   └── db.php
├── fpdf/
│   ├── font/
│   └── fpdf.php
├── index.php
├── register.php
├── login.php
├── logout.php
├── select_seats.php
├── passenger_details.php
├── generate_ticket.php
├── booking_history.php
├── bus_icon.png
├── busgo_setup.sql
└── README.md
```

## Database design

| Table | Purpose |
| --- | --- |
| users | Account details and password hashes |
| buses | Bus information and seating capacity |
| schedules | Routes, departure/arrival times and fares |
| seats | Seat inventory for each schedule |
| bookings | Booking records, PNR and total amount |
| passengers | Passenger details and assigned seats |

Primary and foreign keys link the tables. A unique constraint on `passengers(schedule_id, seat_number)` prevents duplicate reservations for the same scheduled journey.

## Run locally on Windows

1. Install XAMPP with Apache, PHP and MariaDB, if not already installed.
2. Download or clone this repository into `C:\xampp\htdocs\bus_booking_system` (ensure the PHP files are directly inside that folder).
3. Start Apache and MySQL in the XAMPP Control Panel.
4. Open `http://localhost/phpmyadmin/` and use the Import tab to import `busgo_setup.sql`. The script creates `bus_booking_db` and six tables. Use a fresh database only; do not import it over an existing installation. If you already have a database with this name, use a separate local installation or adapt the SQL and configuration to a new database name.
5. Check `config/db.php`. The local development defaults are host `localhost`, user `root`, empty password and database `bus_booking_db`. Adjust these for your own local configuration. Never commit real credentials.
6. Ensure `fpdf/fpdf.php` and the `fpdf/font/` directory are present. If the library is not bundled, extract FPDF from https://www.fpdf.org/en/download.php into the `fpdf` directory.
7. Open `http://localhost/bus_booking_system/` in your browser. Register a new account with fictional information and log in.
8. Search from Hyderabad to Guntur for tomorrow relative to the database server's date at import. Select a bus, choose seats and complete a demo booking.
9. View or download your ticket and check My Bookings.

The setup script defines 84 demo buses across 42 directional routes between Bengaluru, Chennai, Guntur, Hyderabad, Tirupati, Vijayawada and Visakhapatnam. Each route has one AC and one Non-AC service per day for seven days starting tomorrow (588 scheduled journeys and 18,816 seat records expected). No pre-existing users, bookings, passengers or password hashes are included. The demo journey dates are assigned once, at import time. For later demonstrations, add fresh future schedules and corresponding seats in the database; do not change historical bookings or their schedules.

## Testing

The local development application was manually exercised for registration, duplicate email rejection, invalid and valid login, bus search, seat selection, fare calculation, booking confirmation, duplicate booking rejection, duplicate-seat SQL verification, PDF generation/download, booking history, separate-account privacy, unauthorized ticket access rejection, and logout protection. The homepage was also previewed at a 400-pixel mobile width; complete mobile workflow and independent concurrent-user testing remain recommended.

The expanded clean setup SQL has been statically checked for route coverage and absence of personal records; it still needs a fresh database import test. The latest local PHP files have not been independently audited.

## Limitations and future improvements

- Academic demonstration only: routes and fares are sample data, no real bus inventory or online payments are connected, and generated tickets are not valid for travel.
- Sample schedules are limited to the supplied routes and dates.
- Standard PDF fonts have limited Unicode support.
- Admin dashboard, cancellation and refunds, payment gateway integration and broader schedule management are possible future enhancements.
- XAMPP defaults are for local development, not production hosting. A public deployment requires additional security hardening and testing.

## Privacy

Do not publish private database backups, real user or passenger details, password hashes, personal tickets, credentials or screenshots containing personal information. Use the clean `busgo_setup.sql` for sharing the demo.

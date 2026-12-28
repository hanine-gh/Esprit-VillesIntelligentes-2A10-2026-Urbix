# Urbix – Smart Cities Platform

## Overview

Urbix is a smart urban mobility platform that brings all of a city's transport services together in one web application, with a single user account.

Citizens can find a trip, book a seat, pay online, receive a ticket with a QR code and follow their journey on a map. Administrators manage every service from one back office.

The platform covers six services:
- **Bus**: urban bus lines, stop on demand, online tickets with QR code.
- **Bike & scooter rental**: self-service vehicles unlocked with a PIN code.
- **Train**: lines, trains, timetables, live map and disruption alerts.
- **Louage** (shared taxi): seat booking, PDF ticket with QR code sent by e-mail, live tracking.
- **Carpooling**: shared trips, recommendations and passenger reviews.
- **Maintenance**: breakdown reports, repair orders and technicians.

## Features

### Front office (citizens)
- One account for every service: sign-up with **e-mail verification code**, login, **forgotten password** by e-mail code, profile.
- **Bus**: available trips, stop request (with or without a station), online ticket purchase (e-mail code + Stripe payment), QR code ticket, loyalty discount.
- **Bus driver space**: missions (accept / refuse), passenger stop requests, **QR code scanner** to check tickets, bus status and accident report with PDF.
- **Rental**: book, unlock, extend, report an incident, end and rate a rental.
- **Train**: available trains, timetables, network (lines and trains), live map (Leaflet / OpenStreetMap), alerts.
- **Louage**: search, booking, PDF ticket with QR code by e-mail, live tracking on a map, complaints.
- **Carpooling**: search trips, book a seat, my bookings, recommendations.
- **Maintenance**: report a breakdown and follow its repair with a reference number.

### Back office (administrators)
- Dashboard and **user management** (create, edit, delete accounts).
- Two admin roles: **super admin** (every service) and **bus admin** (bus only).
- Bus: drivers, buses, trips and stations, tickets (with QR scanner), accidents.
- Rental fleet, train (lines, trains, timetables, alerts), louage (stations, vehicles, drivers, routes, timetables, bookings, prices, ticket control, complaints), carpooling (trips, bookings, vehicles, reviews), maintenance (reports, repair orders, technicians, charts).

### Security
- MVC architecture with a single entry point (`index.php?page=…`).
- Prepared SQL statements (PDO), passwords and e-mail codes hashed with `password_hash()`.
- CSRF token on every form, output escaping, Content-Security-Policy header.
- Input validation in **JavaScript and PHP** (no HTML5 validation: every form uses `novalidate`).
- Secret keys (Gmail, Stripe) kept in `config.local.php`, which is never pushed to GitHub. Only Stripe **test** keys are accepted.

## Tech Stack

### Frontend
- HTML, CSS, JavaScript
- TXT template (front office) and Mazer / Bootstrap 5 (back office)
- Leaflet + OpenStreetMap (maps), Chart.js (charts), jsQR (QR code scanning)

### Backend
- PHP 8 (MVC, no framework)
- FPDF (PDF tickets and reports), PHP QR Code
- Gmail SMTP (e-mails), Stripe Checkout in test mode (payments)

### Database
- MySQL / MariaDB (database `urbix_db`)

## Architecture

```
ProjetSmartCity/
├── index.php              Front controller (routing, security headers)
├── config.php             Global configuration
├── config.local.example.php  Model for your secret keys
├── app/
│   ├── routes.php         page → Controller::action
│   ├── Controllers/       One controller per feature
│   ├── Models/            Entities (getters / setters)
│   ├── Services/          E-mail, payment, louage tickets
│   ├── Modules/Maintenance/  Maintenance module
│   ├── Libs/              FPDF, QR code
│   └── Views/             Pages, layouts, CSS, JS
├── database/              SQL scripts, one per module
└── uploads/constats/      Accident reports (never pushed to Git)
```

### Front Office
Designed for citizens: explore services, book, pay, receive tickets and follow trips.

### Back Office
Designed for administrators: manage users and all transport data (add, edit, delete, supervise).

## Contributors

This project was developed by:

- Ahmed Hajjaji
- Hassen Bessaoud
- Hanine Ghrab
- Ali Wizani
- Salma Missaoui
- Adriel Sere Obde

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**.

Project: Urbix – Smart Urban Mobility Platform

Program: 2A10 – Villes Intelligentes

Academic Year: 2026–2027

## Getting Started

### 1. Requirements
- [XAMPP](https://www.apachefriends.org/) with PHP 8 and MySQL (or MariaDB).
- A web browser. The QR scanner camera works on `http://localhost` or HTTPS only.

### 2. Install the project
Clone the repository into the XAMPP `htdocs` folder, in a folder named **`ProjetSmartCity`**:

```bash
cd C:\xampp\htdocs
git clone -b integration https://github.com/hanine-gh/Esprit-VillesIntelligentes-2A10-2026-Urbix.git ProjetSmartCity
```

Start **Apache** and **MySQL** from the XAMPP control panel.

### 3. Create the database
Open phpMyAdmin (`http://localhost/phpmyadmin`), then **import the SQL files from the `database/` folder in this order**:

| # | File | Content |
|---|------|---------|
| 1 | `users.sql` | creates `urbix_db` and the shared `users` table |
| 2 | `admins.sql` | admin roles and the two admin accounts |
| 3 | `bus.sql` | trips, stations, buses, stop requests |
| 4 | `demande_sans_station.sql` | stop request without a station |
| 5 | `accidents.sql` | bus accidents |
| 6 | `tickets.sql` | online bus tickets |
| 7 | `tickets_reduction.sql` | loyalty discount |
| 8 | `location.sql` | bike & scooter rental |
| 9 | `train.sql` | train |
| 10 | `louage.sql` | louage |
| 11 | `louage_billets.sql` | louage PDF tickets and complaints |
| 12 | `covoiturage.sql` | carpooling |
| 13 | `maintenance.sql` | maintenance |

### 4. Configure e-mail and payment (optional)
Copy `config.local.example.php` to **`config.local.php`** and put your own keys in it:
- `SMTP_USER` / `SMTP_PASS`: a Gmail address and its [app password](https://myaccount.google.com/apppasswords).
- `STRIPE_SECRET_KEY`: a Stripe **test** key (`sk_test_…`). Test card: `4242 4242 4242 4242`.

Without these keys, set `define('MODE_TEST', true);` in `config.local.php`: no e-mail is sent and the verification codes are shown on screen.

`config.local.php` is listed in `.gitignore`: never push it.

### 5. Open the website
- Website: `http://localhost/ProjetSmartCity/`
- Back office: log in with an admin account, then **Espace Admin**.

### Demo accounts

| Role | E-mail | Password |
|------|--------|----------|
| Super admin (every service) | `adminadmin@gmail.com` | `admin123` |
| Bus admin (bus only) | `adminBus@gmail.com` | `admin123` |
| Traveller | `salma@urbix.tn` | `Urbix2026` |

Driver and other accounts can be created from the back office (**Utilisateurs**).

## Acknowledgments

We would like to thank Esprit School of Engineering, our project supervisors and everyone who contributed to the development of Urbix.

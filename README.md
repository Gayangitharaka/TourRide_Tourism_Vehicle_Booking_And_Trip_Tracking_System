# TourRide: Tourism Vehicle Booking and Trip Tracking System

TourRide is a PHP and MySQL web application for booking tourism vehicles, assigning drivers, tracking trips, and recording vehicle maintenance. It uses no PHP or CSS framework.

## Roles

| Role | What they can do | How the account is created |
| --- | --- | --- |
| Customer | Book and pay for a ride, track an active trip, see past trips | Signs up on the site |
| Transport officer | Assign vehicles and drivers, set rates, manage the fleet and staff, read reports | Setup script (see step 4) |
| Driver | Start and complete assigned trips, share location | Added by the transport officer |
| Maintenance officer | Record services and see what is due | Added by the transport officer |

## Setup

You need Apache with `mod_rewrite`, PHP 8.0 or later with the `pdo_mysql`, `curl`, and `fileinfo` extensions, and MySQL or MariaDB. XAMPP includes all of these.

1. **Files.** Put the project in `htdocs`. If you rename the folder, change `BASE_URL` in `src/config/app.php`.

2. **Database.** From the project folder, open the MySQL client and run:

   ```sql
   CREATE DATABASE tourride_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE tourride_db;
   SOURCE database/schema.sql;
   ```

   The connection settings are in `src/config/database.php`. The defaults match a new XAMPP installation.

3. **Keys.** Copy `.env.example` to `.env` and fill it in. Git ignores `.env`.

   | Key | Used for |
   | --- | --- |
   | `PAYHERE_MERCHANT_ID`, `PAYHERE_MERCHANT_SECRET` | Opening the PayHere sandbox checkout. Bookings need these |
   | `PAYHERE_APP_ID`, `PAYHERE_APP_SECRET` | Asking PayHere whether a payment was received. Needed on localhost, where PayHere cannot reach the notification page |
   | `GOOGLE_MAPS_API_KEY` | Maps and driving distance. The Google project needs the Maps JavaScript, Geocoding, and Routes APIs |
   | `APP_URL` | Optional. The full address of the `public` folder, used in email links |
   | `MAIL_FROM` | Optional. The sender address for email |

4. **Officer account and demo data.** Run one of these from the project folder:

   ```
   C:\xampp\php\php.exe database\seed_demo.php
   C:\xampp\php\php.exe database\seed_demo.php --officer-only
   ```

   The script prints the accounts and their password once. Set `TOURRIDE_DEMO_PASSWORD` first if you want to choose the password. Demo dates are relative to the day you run it. Do not use the demo data on a live site.

5. **Open the site** at `http://localhost/TourRide_Tourism_Vehicle_Booking_And_Trip_Tracking_System/public/`.

## Email on a local machine

XAMPP does not send email by default. While `MAIL_FROM` is empty, messages such as password reset links are saved as text files in `storage/mail`. Apache blocks that folder and Git ignores it. To send real email, set `MAIL_FROM` and configure PHP `mail()`.

## Project structure

| Folder | Contents |
| --- | --- |
| `public/` | The pages, grouped by role: `customer`, `admin` (transport officer), `driver`, `maintenance` |
| `src/models/` | Database access and business rules, such as `Booking.php` and `Rate.php` |
| `src/controllers/` | Login and signup handling |
| `src/helpers/` | Shared functions for page layout, validation, uploads, maps, payments, and email |
| `src/middleware/` | The sign-in check |
| `src/views/` | Page sections used by more than one page |
| `src/config/` | Application, database, and session settings |
| `assets/` | CSS, JavaScript, and images |
| `database/` | The schema and the setup script |
| `tests/` | The automated tests |

## Tests

```
C:\xampp\php\php.exe tests\run.php
```

The tests are plain PHP. They cover booking and assignment, trips, fares, payments, maintenance, and access control. They create a separate database, `tourride_test`, and delete it at the end, so the real data is not touched. The run ends with a table of results for each area.

Not covered: the live Google Maps and PayHere services, the JavaScript, and the page layout.

## Security

- Passwords are hashed with bcrypt.
- Queries that include user input use PDO prepared statements.
- Forms carry a CSRF token. The PayHere notification is checked by its signature instead.
- Each role's pages check the signed-in role on the server. The account is checked again on every request, so deactivating it ends an open session.
- The session ID changes at sign-in, and session cookies are HttpOnly and SameSite=Lax.
- Password reset links are sent only to the account's email, work once, and expire after 30 minutes.

## Known limitations

- The fare is distance times rate. A multi-day tour does not cost more for its extra days.
- Multi-day tours booked before the last day was recorded still block only their first day.
- If Google cannot return a distance, the fare uses the distance sent by the browser.
- Payments use the PayHere sandbox. No real money is taken.

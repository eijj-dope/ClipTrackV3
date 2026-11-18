# Analytics (admin and staff)

Page: **Analytics** in the dashboard menu.

## What it shows
- Total sales, completed visits, customers served (each with a change vs the previous period of the same length)
- Average sale per visit, average spend per customer, customers per day
- New vs returning customers, cancellation / no-show rate, online vs walk-in bookings
- Sales per day / week / month (chart), sales by service, bookings by status
- Busiest times (day x hour), top customers, and (admin) a table per barber
- Periods: Today, 7 days, 30 days, This month, Last month, 90 days, This year, or any custom dates (up to 1 year)
- "Download sales (CSV)" opens in Excel

## Who sees what
- Admin: the whole shop, and can pick one barber.
- Staff: only their own visits and customers (the server enforces this).

## How it is counted
- Sales = the price of every visit marked **Completed**.
- The price is saved at the moment the visit is completed, so changing a service price later does not change past sales.
- Customers = different people with at least one completed visit.
- "Returning" = had a completed visit at the shop before the chosen period.
- Cancellation rate = (cancelled + no-show) / (completed + cancelled + no-show).

## Install
Copy the files over the project, then run: php artisan migrate
(It adds a `price` column to appointments and fills it for visits that were already completed.)

# KADRAS – photo and video equipment rental platform

A web platform where photographers, videographers and creative students can rent cameras, lenses, lighting and other gear, and owners can rent out their own equipment.

![KADRAS](docs/pagrindinis.jpg)

**PHP · MySQL / MariaDB · JavaScript · HTML/CSS · Figma**

## Features

- **Catalog** – equipment and bundles with filters.
- **Reservations** – calendar with availability and automatic confirmation.
- **Pickup** – a 24/7 locker or in person from the owner.
- **Accounts** – separate renter and owner accounts; owners manage their equipment and incoming reservations.
- **Reviews** and order status tracking from preparation to return.

| Catalog | Reservation calendar | Owner dashboard |
|---|---|---|
| ![Catalog](docs/katalogas.jpg) | ![Calendar](docs/kalendorius.jpg) | ![Owner](docs/savininkas.jpg) |

## My role

A Software Systems Engineering course project built by a team of two – from the project plan, requirements and Figma design to a working, tested system. I was responsible for **programming and the database**.

## Running locally (XAMPP)

1. Copy the project to `C:\xampp\htdocs\kadras`.
2. Start Apache and MySQL in XAMPP.
3. Import `database/kadras.sql` in phpMyAdmin (it creates the `kadras` database with demo data).
4. Open <http://localhost/kadras/>.

Demo accounts (password `Kadras2026!`): owner `tomas@kadras.test`, renter `ilona@kadras.test`.
Emails are simulated: they are written to the database instead of being sent.

Equipment photos are from Wikimedia Commons under Creative Commons licenses; authors and licenses are listed in `assets/img/iranga/saltiniai.json`.

---

**Lietuviškai.** KADRAS – fotografavimo ir filmavimo įrangos nuomos platforma: katalogas su filtrais ir komplektais, rezervacijų kalendorius su automatiniu patvirtinimu, du atsiėmimo būdai, atsiliepimai, nuomininko ir savininko paskyros. Komandinis projektas – buvau atsakinga už programavimą ir duomenų bazę.

Author: **Rusnė Stankevičiūtė** – [portfolio](https://rusne-stankeviciute.vercel.app)

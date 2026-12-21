<!-- This is the front page of the repo. GitHub shows it on the main page, so it needs to explain the project quickly. -->
<!-- Comments like this one don't show up on GitHub, they are just notes for me. -->

# Food Donation and Redistribution App

<!-- One or two lines so anyone landing on the repo knows what the project is straight away. -->
A free web app where people and small food businesses can share surplus food with others nearby, safely and before it expires.

Final Year Project (6COSC023W), University of Westminster.
Student: Aftab Khan (w1973895) | Supervisor: Jeffrey Ferguson

<!-- I update this line at the end of each sprint so the repo always shows where the project is. -->
**Status:** In development (Sprint 0)

---

## Main features

<!-- These match the scope slide in my proposal. If the scope changes, I change this list too. -->
- **Listings:** donors add food with the date type (use-by or best-before), allergens from the 14 UK groups, portions, a pickup window and a postcode
- **Search and matching:** finds food nearby and ranks it by distance and how close it is to expiring
- **Reservations:** only one person can claim each portion, even if lots of people try at the same time
- **Automatic clean up:** expired food is removed and missed pickups are released for someone else
- **Request board:** users can ask for food and get notified when a matching listing is added
- **AI cooking assistant:** a Chatbase agent that suggests recipes and asks about allergies first

## Tech stack

<!-- Everything here is free. That was one of my main rules for the project. -->
| Part | Tool |
| --- | --- |
| Backend | Laravel (PHP) |
| Frontend | Blade templates and Alpine.js |
| Database | PostgreSQL with PostGIS |
| Maps | Leaflet and OpenStreetMap |
| Postcodes | postcodes.io |
| AI assistant | Chatbase (free plan) |
| Testing | Pest, Playwright, k6 |
| CI | GitHub Actions |

## Running it locally

<!-- Short steps so my supervisor or anyone marking it can get the app running on their own machine. -->
1. Install PHP 8.3 or later, Composer, Node.js and PostgreSQL with PostGIS
2. Create two empty databases, `food_redistribution` for the app and `food_redistribution_test` for the tests (the PostGIS extension is turned on by a migration)
3. Clone the repo and set it up:

```bash
git clone <repo-url>
cd <repo-folder>
cp .env.example .env
```

4. Add your database username and password to `.env` (`DB_USERNAME` and `DB_PASSWORD`)
5. Install the packages, make the app key, create the tables and build the CSS and JavaScript:

```bash
composer install
php artisan key:generate
php artisan migrate
npm install
npm run build
```

6. Start the app, each in its own terminal (the queue sends notifications and the scheduler runs the clean-up jobs):

```bash
php artisan serve
php artisan queue:work
php artisan schedule:work
```

Then open http://localhost:8000.

7. Run the tests to check everything works:

```bash
php artisan test
```

**Photo uploads:** listings can have photos of up to 5 MB each (3 per listing), so PHP needs these settings in its `php.ini`, then restart the server:

```ini
upload_max_filesize = 5M
post_max_size = 20M
```

PHP's defaults (2M and 8M) are lower, so bigger photos would fail to upload. Run `php --ini` to see which `php.ini` is in use.

## Project management

<!-- This links the repo to my methodology, so examiners can see Scrum actually being used. -->
- The backlog is on the **FYP Backlog** board in GitHub Projects, prioritised with MoSCoW
- Work is done in two-week sprints, from Sprint 0 in December to Sprint 6 in March
- Sprint notes and retrospectives are in [docs/sprint-log.md](docs/sprint-log.md)

## Credits

<!-- OpenStreetMap needs to be credited under its licence (ODbL), so this has to stay. -->
- Map data © OpenStreetMap contributors
- Postcode data from postcodes.io

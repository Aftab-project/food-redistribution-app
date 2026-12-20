<!-- Claude in VS Code reads this file automatically every time I start a chat in this folder. -->
<!-- It means I don't have to explain the project again each time, and Claude sticks to my decisions. -->

# Project context: Food Donation and Redistribution App

Final Year Project (6COSC023W), University of Westminster. Student: Aftab Khan (w1973895). Supervisor: Jeffrey Ferguson.

## What this is

<!-- Short summary so Claude knows what the app is for before it writes anything. -->
A free, mobile-first web app where individuals and small food businesses list surplus food, and nearby people reserve and collect it before it expires. No payments, no delivery and no native apps.

## Tech decisions (don't change these without asking me)

<!-- These come from my proposal. I put them here so Claude doesn't suggest other tools halfway through. -->
- Laravel (latest stable, PHP 8.3+) as a modular monolith. No microservices and no separate frontend app.
- Blade templates with Alpine.js. No React or Vue.
- PostgreSQL with PostGIS. Locations are stored as geography points (SRID 4326) with a GiST index.
- Leaflet with OpenStreetMap tiles, with the OpenStreetMap credit showing. No Google Maps.
- postcodes.io to turn postcodes into coordinates. Save the coordinates so the same postcode isn't looked up again.
- Laravel scheduler and the database queue for background jobs. No Redis or Sidekiq.
- Laravel database notifications for in-app notifications. No paid email service.
- Chatbase (free plan) embedded as a widget for the AI cooking assistant. Never send any account data to Chatbase.
- Testing with Pest, Playwright for full user journeys, and k6 for load tests. CI runs on GitHub Actions.
- Runs on my laptop only. No cloud hosting.
- Everything must be free. Never add a paid API, package or service.

## How the code is organised

<!-- Each feature has its own folder, so the code stays tidy and easy to find. -->
Feature modules go in app/Modules: Accounts, Listings, Matching, Reservations, Requests, Moderation and Assistant. Each module has its own models, controllers, actions, policies, form requests and tests. Shared code goes in app/Support. Keep controllers short and put the main logic in action classes.

## Food and safety rules

<!-- These are the rules from my food safety research. Claude needs to build these into validation. -->
- Roles: individual, food business, moderator and admin. Users must confirm they are 18 or over.
- Every listing has: title, description, portions, date type (use-by or best-before), date, allergens, dietary tags, pickup window (start and end), postcode and coordinates.
- Allergens use the 14 UK groups: celery, cereals containing gluten, crustaceans, eggs, fish, lupin, milk, molluscs, mustard, tree nuts, peanuts, sesame, soya, and sulphur dioxide and sulphites. Donors must pick allergens, or choose "none of the 14", or choose "unknown". If it's unknown, show a clear warning.
- Food past its use-by date can never be listed, shown or reserved. Food past its best-before date can be listed, with a notice.
- Individuals can only list sealed packaged food or whole raw produce, and they tick a box to confirm it. No home-cooked food from individuals.
- Food businesses add their food business registration to their profile.
- The exact pickup address stays hidden until a reservation is Confirmed.
- Dietary filters include halal, kosher, vegetarian and vegan.

## Reservations

<!-- This is the part of my project I'm researching (RQ1), so the rules need to be strict. -->
- States: Pending, Confirmed, Collected, Cancelled, NoShow and Expired. Only allowed changes between states can happen, and this is checked in one place.
- The donor marks food as Collected. There is no pickup code.
- A claim must never give out more portions than there are, even when lots of people claim at once.
- There are three claim methods for my experiment: naive read-then-write (experiment only, never the default), row lock with SELECT FOR UPDATE, and an atomic conditional update. A config setting picks which one is used. The default is the atomic update.
- The scheduler expires listings at their use-by date, and marks missed pickups as NoShow so the portions go back on the listing.

## Search and ranking

<!-- This is my second research question (RQ2), comparing expiry-aware ranking with distance only. -->
- Find nearby food with PostGIS ST_DWithin using the GiST index. Then filter out allergens, wrong diets and anything past its use-by date. Then rank what's left by a score that mixes distance and time until expiry.
- The ranking weights go in config, with a short note explaining them. There's also a distance-only mode for the comparison.
- Target: searches under 0.5 seconds (p95) with 50,000 listings.

## Security, privacy and accessibility

<!-- From the ethics slide in my proposal: UK GDPR, OWASP Top 10 and WCAG. -->
- Follow the OWASP Top 10. Check permissions on every action with policies, validate with form requests, and add rate limits on posting and claiming.
- Allergy profiles are optional and need clear consent. Users can export and delete their data.
- Moderation: report and block, a moderation queue, and an audit log of everything moderators and admins do.
- Aim for WCAG 2.2 AA: proper HTML, labels on every input, keyboard access, visible focus and good colour contrast.

## How I want Claude to work

<!-- My own rules for how Claude helps me, so I stay in control of my project. -->
- Tell me what you're going to change before making big edits, and only do the task I asked for.
- Write Pest tests for each rule and run them before saying something is done.
- Don't make up features, data or results. If something isn't clear, ask me.
- Use British English and plain language in anything users will see.
- Keep my existing comments when editing code, unless they've become wrong. Then fix or remove them.
- Keep code and comments simple and easy to follow, so I can explain every part in my report and viva.

- Keep replies short. No long explanations unless I ask for them.
- Only read the files the task needs. Don't scan the whole project.
- Don't ask questions you can answer from CLAUDE.md or the code. Only ask when a decision is really mine to make.
- Don't repeat back my prompt or summarise what you're about to do in detail. Just do the task, then give a short summary of what changed.
- Don't rerun the full test suite after every small edit. Run the related tests, then the full suite once at the end.

-When you finish an issue, close it, move it to Done on the FYP Backlog board, move the next issue to In Progress, and add one line about what was done to the current sprint in docs/sprint-log.md.

- When a task produces an important result or decision, add an entry to docs/report-notes/key-notes.md in the same format.
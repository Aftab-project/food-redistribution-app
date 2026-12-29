<!-- My sprint log. I fill in one section at the end of each sprint. -->
<!-- It's my written record for the Scrum retrospectives, and I can use it in the report's evaluation chapter. -->

# Sprint Log

<!-- Quick overview of all sprints so I can see the timeline at a glance. -->
| Sprint | Dates | Goal | Status |
| --- | --- | --- | --- |
| Sprint 0 | Dec 2026 | Setup and technical experiments | In progress |
| Sprint 1 | Jan 2027 | Accounts and listings | Done |
| Sprint 2 | Jan 2027 | Listings, search and map | Done |
| Sprint 3 | Feb 2027 | Reservations and scheduler | Done |
| Sprint 4 | Feb 2027 | Notifications and request board | Done |
| Sprint 5 | Mar 2027 | Moderation and AI assistant | In progress |
| Sprint 6 | Mar 2027 | Fallback recipe finder and evaluation tools | Not started |

---

<!-- I copy this block for each new sprint and fill it in. -->

## Sprint 0

**Dates:** 
**Sprint goal:** Set up the project, CI and the two technical experiments

### What I planned

<!-- The issues I picked from the backlog at the start of the sprint. -->
- 

### What I finished

<!-- What actually got done. If it's different from the plan, I explain why below. -->
- #2 PostGIS radius search experiment: benchmarked ST_DWithin at 10,000 and 50,000 listings with and without a GiST index (results in docs/experiments/radius-results.md).
- #3 Claim strategies experiment: built naive, row lock and atomic claim strategies with a local-only endpoint and k6 script; Pest shows lock and atomic never oversell (naive gave 18 reservations for 10 portions in one test run).
- #3 Claim experiment results: ran k6 at 10, 50 and 100 claims on 10 portions, 3 runs each; naive oversold every run at 50 and 100 (up to 24 reservations) and lost updates at 10, while lock and atomic were always correct with similar latency (results in docs/experiments/claim-results.md).

### What went well

- 

### What didn't go well

<!-- Honest notes here. Problems and how I dealt with them are useful for the critical evaluation. -->
- 

### What I'll change next sprint

- 

### Supervisor feedback

<!-- Notes from the fortnightly meeting, so I can show how feedback changed the project. -->
- 

---

## Sprint 1

**Dates:** 
**Sprint goal:** Accounts and listings

### What I planned

- 

### What I finished

- #4 Accounts, roles and data rights: registration as individual or food business with a required 18+ tick box (time saved), admin-only role changes plus an accounts:create-admin command, food business profile with a canPostListings() check, "Download my data" JSON export and password-confirmed account deletion, all behind policies and form requests (Pest tests pass).
- #5 Allergy profile with consent: optional page to tick any of the 14 UK allergen groups, saved only with a UK GDPR consent tick (time saved); withdrawing consent deletes it straight away; included in the data export and removed on account deletion; never sent outside the app (Pest tests pass).

### What went well

- 

### What didn't go well

- 

### What I'll change next sprint

- 

### Supervisor feedback

- 

---

## Sprint 2

**Dates:** 
**Sprint goal:** Listings, search and map

### What I planned

- 

### What I finished

- #6 Listings with safety data: donors list food with date type, the 14 allergens (or "none"/"unknown" with a warning), dietary tags, pickup window, postcode (looked up on postcodes.io, saved as a PostGIS point with a GiST index and cached) and a private address; use-by dates can't be past, best-before past shows a notice, individuals tick the sealed/raw declaration, businesses need canPostListings(); My listings with edit and withdraw, owner-only, 10 posts an hour (Pest tests pass).
- #7 Search, ranking and map: Find food page searches by postcode or browser location within 1, 2, 5 or 10 km (ST_DWithin on the GiST index), hides withdrawn and past use-by food, allergens ticked or in a consented profile (unknown hidden when filtering) and wrong diets, ranks by weighted distance and time until expiry (weights in config/matching.php, distance-only mode for RQ2), and shows a list plus a Leaflet/OpenStreetMap map of approximate areas only (Pest tests pass).

### What went well

- 

### What didn't go well

- 

### What I'll change next sprint

- 

### Supervisor feedback

- 

---

## Sprint 3

**Dates:** 
**Sprint goal:** 

### What I planned

- 

### What I finished

- #8 Reservation state machine: logged-in users reserve portions from a listing page using the atomic conditional update on the real listings table (lock and naive still selectable in config), never their own, withdrawn or past use-by food; Pending, Confirmed, Collected, Cancelled, NoShow and Expired with allowed changes only in ReservationStatus::allowedNext(); donor confirms (address then shown to the recipient) and marks Collected, either side cancels and portions go back; My reservations page and Requests for my food on My listings; policies on every action, 10 claims an hour (Pest tests pass, including 25 concurrent processes on 10 portions).
- #9 Scheduler for expiry and no-shows: three queued jobs run every five minutes by the Laravel scheduler, all through ChangeReservationStatus: past use-by listings are withdrawn and their Pending and Confirmed reservations expired; Pending reservations not confirmed by the start of the pickup window are expired; Confirmed reservations not collected by the end of the window become NoShow and the portions go back; running a job twice changes nothing; expired reservations put their portions back only if the listing is still active (Pest tests with time travel pass).

### What went well

- 

### What didn't go well

- 

### What I'll change next sprint

- 

### Supervisor feedback

- 

---

## Sprint 4

**Dates:** 
**Sprint goal:** Notifications and request board

### What I planned

- 

### What I finished

- #10 In-app notifications: Laravel database notifications (no email), queued on the database queue after the transaction saves, sent from ChangeReservationStatus, ClaimPortions and ExpireUseByListings for a new reservation (donor), confirmed with a link to the listing (recipient), cancelled (the other person), expired unconfirmed and no-show (recipient) and use-by take-down (donor); header bell with a screen-reader unread count, a Notifications page to open and mark one or all as read, owner-only by policy, included in the data export and deleted with the account; nothing is sent twice when a job runs twice (Pest tests pass).
- #20 Restyle UI with shared components: new home page in place of the Laravel welcome page, deep green and amber look on a warm off-white background with the Nunito font from Bunny Fonts, shared Blade components (button, card, input, label, badge, alert, empty state, listing card) used on every page, restyled Laravel pagination, app name taken from APP_NAME, visible focus outline, 44px tap targets and text with every colour; only views and styling changed (all 302 Pest tests pass).
- #21 Photos on listings: donors can add up to 3 optional photos (JPEG, PNG or WebP, 5 MB each) when listing or editing food and remove them when editing; each photo is re-saved as a JPEG with GD (removing hidden data like GPS location, turned upright, shrunk to 1600 px), stored privately and only served to people ListingPolicy::view allows; shown on the listing page and cards with an optional alt text per photo (the title if empty), linked in the data export and deleted with the account (Pest tests pass).
- #11 Community request board: logged-in users post a request (short title, optional dietary tags, postcode looked up with postcodes.io, 1/2/5/10 km radius, end date up to 14 days away), limited to 5 a day; a Requests board shows open requests near a postcode, newest first, by area only (e.g. "SW1A"), and people can close or delete their own; each new listing is matched against open requests (inside the request's radius with PostGIS, every title word in the listing's title or description ignoring case and short common words, every dietary tag on the listing) and each requester is notified once with a link, never the donor; the scheduler closes requests after their end date; requests are in the data export and deleted with the account (Pest tests pass).

### What went well

- 

### What didn't go well

- 

### What I'll change next sprint

- 

### Supervisor feedback

- 

---

## Sprint 5

**Dates:** 
**Sprint goal:** Moderation and AI assistant

### What I planned

- 

### What I finished

- #12 Moderation, blocking and audit log: logged-in users report a listing, a listing photo or a request with a reason (unsafe food, wrong allergen information, inappropriate, spam, other) and an optional note, once per item and at most 10 a day; users block someone from a listing, a request or a reservation on their food, which hides each other's listings (search and listing page) and requests both ways, stops reservations and request-match notifications between them, and blocks can be seen and undone on a Blocked people page; a moderation queue for moderators and admins groups open reports by item with the count, reasons and notes, with dismiss, remove (withdraw the listing through WithdrawListing, close the request or delete the photo) and suspend; suspended users can't log in and are logged out on their next click; every moderator and admin action, including role changes, goes in an audit log only admins can view, which a database trigger stops anyone editing or deleting, kept after account deletion as "deleted user"; reports and blocks are in the data export and deleted with the account (all 437 Pest tests pass).
- #12 Moderation fixes: admins can lift a suspension from Manage users (recorded in the audit log); while someone is suspended their active listings and open requests are hidden from everyone else (search, listing page, reserving, the board and request matching) and come back when it's lifted, and the Pending and Confirmed reservations on their food are cancelled through ChangeReservationStatus; a listing or request removed by a moderator is marked Removed, the owner is notified with the reasons it was reported for, and their pages say a moderator removed it instead of "You withdrew this listing" (Pest tests pass).
- #22 UI polish with frontend-design skill: improved the shared components (pressed state and ghost and large buttons, card headings, status badges with a shape as well as words, alerts with an action slot, empty states with a hint, form boxes with 4.8:1 borders and a red error border, tick boxes as tappable chips) and added hint and form section components; a numbered "How it works", a footer on every page, long forms (list food, edit, ask for food, search) split into titled sections with hints, a big first photo and a side panel on the listing page, the map beside the results on big screens, and danger-zone styling for deleting; motion respects reduced motion; only views changed (all 449 Pest tests pass).
- Find food fixes: listings whose pickup window has ended are hidden straight away from search, the listing page for non-owners, reserving (all three claim methods) and request matching; a new EndFinishedListings job on the scheduler expires their Pending reservations through ChangeReservationStatus and marks them with a new Ended status that the donor sees on My listings and the listing page; the Search button is the solid primary style, the allergen chips are in an open-and-close "Hide allergens" details/summary that starts open when any are ticked and shows how many are ticked, and the map is brand green and fills its card (all 463 Pest tests pass).
- #23 Find food browse grid: Find food is now a browse page with one compact search bar (postcode, Use my location, a 1/2/5/10 km dropdown, Search) and a Filters button that opens the diet and allergen panel and shows how many are ticked; before a postcode is entered every available listing shows in a grid, newest first, with no distances and the same safety filters, allergy profile and blocks as a search (24 a page); cards in 1, 2 or 3 columns with the first photo or a crate drawing, title, one-line description, portions, date and distance, an "Allergens unknown" badge, allergen and diet badges, pickup time, and View details and Reserve (to the Reserve panel, not on your own listing); a Grid / Map toggle with the map drawn only when opened, a result count, sort links (Best match, Nearest, Ending soonest by pickup end; Newest and Ending soonest when browsing), and the last postcode searched remembered in the session (all 478 Pest tests pass).

### What went well

- 

### What didn't go well

- 

### What I'll change next sprint

- 

### Supervisor feedback

- 


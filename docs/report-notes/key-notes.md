# Key notes for the final report

A running log of findings to reuse in the report. Newest entries go at the bottom.

Each entry has: date, issue, title, what was found, what it shows, what to say in the report (including limitations) and the evidence.

---

## 2026-12-20, #2: PostGIS radius search and the GiST index

**What was found**

- At 50,000 listings, a 1 km search took 1.02 ms (median) with the GiST index and 65.79 ms without it, about 65 times faster. At 2 km it was 1.70 ms against 65.96 ms (about 39 times) and at 5 km 6.35 ms against 67.42 ms (about 11 times).
- At 10,000 listings, the index gave 0.92 to 2.38 ms against 13.47 to 13.84 ms without it.
- Without the index, the time stayed about the same for every radius (13.5 to 13.8 ms at 10,000 rows, 65.8 to 67.4 ms at 50,000 rows) and went up about 5 times from 10,000 to 50,000 rows.

**What it shows**

Without the index, PostgreSQL checks every row, so the time depends on the number of listings, not the radius. With the index, the time depends mostly on how many listings are found.

**What to say in the report**

The GiST index makes radius search much faster and keeps it well inside the 0.5 second target at 50,000 listings. The speed up is largest for small radii (about 65 times at 1 km) and smaller for large ones (about 11 times at 5 km), because more rows are returned. Limitations: these are database query times only (with the round trip from Laravel), measured on my laptop with randomly spread listings in Greater London. Full page response time is tested later with k6 (#15).

**Conclusion**

Keep the GiST index on the location column.

**Evidence**

- docs/experiments/radius-results.md
- Commits 1555dbe (experiment) and aff8503 (results)

---

## 2026-12-20, #3: RQ1 claim strategies (naive, row lock, atomic update)

**What was found**

10 portions, 10, 50 and 100 claims sent at the same time with k6, 3 runs each.

- Naive oversold in every run at 50 and 100 claims: 16, 18 and 24 reservations at 50 claims, and 22, 17 and 22 at 100 claims.
- At 10 claims, naive did not oversell but had lost updates: all 10 portions were reserved but the listing still showed 3, 6 and 5 portions left.
- Row lock and atomic gave exactly 10 reservations and 0 portions left in every run.
- Latency (k6 median, ms) was about the same for all three:

| Claims | Naive | Lock | Atomic |
|---|---|---|---|
| 10 | 719 to 1360 | 834 to 842 | 811 to 845 |
| 50 | 653 to 1712 | 596 to 665 | 557 to 641 |
| 100 | 1131 to 1195 | 1116 to 1248 | 1171 to 1188 |

p95 at 100 claims was 2113 to 2254 ms for all three.

**What it shows**

Read then write without a lock is not safe when people claim at once. The oversold portions and the lost updates match the lost update anomaly described by Berenson et al. (1995). Both the row lock and the atomic conditional update prevent it.

**What to say in the report**

Lock and atomic were correct in all 18 of their runs, and naive was wrong in all 9. Atomic did not add any measurable latency compared with the other two. Limitation: the latency of all three was about the same, probably because the laptop's web server is the bottleneck (requests queue in Herd's PHP workers) rather than the claim strategy. I have not tested this, so the latency numbers cannot show a real difference between the strategies. One naive run had 2 requests that k6 logged as failed ("unexpected EOF"). Future work: time the database claim on its own, without the web server.

**Conclusion**

Atomic is correct and adds no extra latency, which supports making it the default.

**Evidence**

- docs/experiments/claim-results.md
- Commits 6271478 (experiment) and e629353 (results)

**Reference**

Berenson, H., Bernstein, P., Gray, J., Melton, J., O'Neil, E. and O'Neil, P. (1995) 'A critique of ANSI SQL isolation levels', *Proceedings of the 1995 ACM SIGMOD International Conference on Management of Data*, pp. 1 to 10.

---

## 2026-12-20, #4: Accounts, roles and data rights

**What was found**

- Users register as individual or food business, and must tick "I confirm I am 18 or over". The time they ticked it is saved in users.age_confirmed_at.
- The role column is not mass assignable, so a role sent with any form is ignored. Only an admin can change roles (UserPolicy::changeRole), and not their own. The first admin is made with php artisan accounts:create-admin, which refuses if an admin already exists.
- Food businesses have a business profile (business name and declared registration number). User::canPostListings() returns false for a food business until it has a registration number.
- "Download my data" gives a JSON file of the user's own account and business profile. "Delete my account" needs the password, deletes the user, business profile (cascade), saved sessions and password reset tokens, and logs the user out.
- Pest tests cover each rule, including: registration fails without the 18+ tick, a normal user can't make themselves admin, the export only has the user's own data, and deletion removes the account.

**What it shows**

Permissions are checked in one place per action (policies) and input in form requests, in line with OWASP A01 (Broken Access Control). The export and deletion give users the UK GDPR rights of access and erasure for the data held so far.

**What to say in the report**

Roles and data rights are built and tested. Limitations: the 18+ confirmation and the food business registration number are self-declared and not checked against any outside source. The export and deletion only cover account data for now; later modules (listings, reservations, allergy profile) must add their data to ExportUserData and DeleteAccount. Admin role changes are not yet written to an audit log; that comes with moderation (#12).

**Conclusion**

Keep role changes admin-only and keep "role" out of the fillable fields.

**Evidence**

- app/Modules/Accounts and its tests in app/Modules/Accounts/Tests
- Commit "Accounts, roles and data rights #4"

---

## 2026-12-20, #5: Optional allergy profile with consent

**What was found**

- Users can tick any of the 14 UK allergen groups on an "Allergy profile" page. The 14 groups are in one shared list (app/Support/Allergen.php) so listings can use the same list later.
- Nothing is saved unless the user ticks a consent box saying allergy information may count as health data under UK GDPR, that it's optional, and that it's only used to filter listings. The consent time is saved with the profile.
- Withdrawing consent deletes the allergy profile straight away. It is included in "Download my data" and removed when the account is deleted (cascade on delete).
- Only the user can see or change their own profile (UserPolicy::manageAllergyProfile). The routes have no user id, so there is no address for someone else's profile.
- Pest tests cover: no save without consent, withdrawing deletes the data, the export includes it, deletion removes it, users only see their own, and no outgoing web request is made when saving.

**What it shows**

Allergy data is treated as special category (health) data: it's opt-in, needs explicit consent, can be withdrawn at any time, and is covered by the rights of access and erasure (UK GDPR Articles 9, 7(3), 15 and 17).

**What to say in the report**

The allergy profile is optional and consent-based, and withdrawing consent deletes the data rather than just hiding it. Limitations: the "never sent outside the app" test only proves no outgoing web request happens when saving; the Chatbase widget (#13) must also be checked so it never receives allergy data. The search filter that uses the profile comes with #7. Users must tick at least one allergen to save; to have no profile they withdraw consent instead.

**Conclusion**

Keep allergy data in its own table, saved only with consent, and delete it on withdrawal.

**Evidence**

- app/Modules/Accounts (AllergyProfile, SaveAllergyProfile, WithdrawAllergyConsent) and app/Modules/Accounts/Tests/AllergyProfileTest.php
- Commit "Allergy profile with consent #5"

---

## 2026-12-20, #6: Listings with safety data

**What was found**

- Donors can list food with a title, description, portions, date type (use-by or best-before), date, allergens, dietary tags (halal, kosher, vegetarian, vegan), pickup window, postcode and a private pickup address.
- Allergens are one required choice: "contains" (then at least one of the 14 UK groups must be ticked), "none of the 14" or "unknown". Ticking allergens with "none" or "unknown" is rejected. "Unknown" shows a red warning on the listing page and on My listings.
- A use-by date in the past is rejected (today is allowed). A past best-before date is allowed and shows a notice. Other users can't open a listing that is past its use-by date or withdrawn.
- Individuals must tick a declaration that the food is sealed packaged food or whole raw produce; the time is saved. Food businesses can only post when canPostListings() is true (registration number added). Moderators and admins can't post.
- The postcode is looked up on postcodes.io and saved as a geography point (SRID 4326) with a GiST index. Each postcode is cached in postcode_locations, so it's only looked up once. An invalid postcode or postcodes.io being down gives a friendly error and saves nothing.
- The exact address is only shown to the donor (ListingPolicy::viewAddress) and is hidden from JSON. Only the donor can edit or withdraw. Posting is limited to 10 listings an hour per user.
- Listings are included in "Download my data" and deleted with the account.

**What it shows**

The food safety rules (use-by, allergens, declaration, business registration) are enforced on the server in one form request and one policy, not just in the form, so they can't be skipped.

**What to say in the report**

Safety data is required on every listing and checked on the server. Limitations: the declaration and the registration number are self-declared and not checked. Listings past their use-by date are hidden from others on the detail page, but the scheduler that expires them comes later. The address is only shown to donors until confirmed reservations (#8). Postcode lookup depends on postcodes.io being up; cached postcodes still work when it's down. The pickup window is not checked against the use-by date or the current time, because the issue didn't ask for it.

**Conclusion**

Keep the allergen choice as one required option (contains, none or unknown) and keep the pickup address behind its own policy check.

**Evidence**

- app/Modules/Listings and its tests in app/Modules/Listings/Tests
- app/Support/Postcodes/PostcodeLookup.php
- Commit "Listings with safety data #6"

---

## 2026-12-20, #7: Search, ranking and map

**What was found**

- The Find food page searches from a postcode (postcodes.io, cached) or the browser location, within 1, 2, 5 or 10 km. Search needs a login and is limited to 60 searches a minute.
- Step 1 uses ST_DWithin on the location column. EXPLAIN (with sequential scans turned off on the tiny test table) shows it uses listings_location_gist.
- Step 2 hides withdrawn listings and use-by food past its date (the use-by day itself still shows; past best-before shows with a notice). It hides listings with any allergen ticked on the page or in a consented allergy profile, and hides "unknown" allergens whenever an allergen filter is on (without a filter they show with the warning). Every ticked diet must be on the listing; vegan food also counts as vegetarian.
- Step 3 ranks in SQL by score = 0.5 x (distance / radius) + 0.5 x (hours left / most hours left in the results); lower comes first, ties go to the closer one. Hours left run to the end of the food date. The weights and a distance-only mode (for RQ2) are in config/matching.php. At most 50 results are shown.
- Results show as a list and on a Leaflet map with OpenStreetMap tiles and credit. The database only sends coordinates rounded to 2 decimal places, drawn as 750 m circles; the exact point and address are never selected. Map dots can be reached with Tab and the map moves with the arrow keys.

**What it shows**

Filtering happens in the database before ranking, so unsafe food never reaches the page, and a test with known data confirms the weighted and distance-only orders differ as expected.

**What to say in the report**

The ranking mixes two normalised parts with config weights, so RQ2 can compare it with distance-only ranking by changing one setting. Limitations: the 0.5/0.5 weights aren't tuned yet; the 0.5 s p95 target with 50,000 listings still needs the k6 load test; the distance is shown rounded to 0.1 km, so repeated searches from different points could narrow down a location a little (the full postcode is already public); map tiles come from the OpenStreetMap tile server, which is fine for a laptop demo but not heavy use; the vegan-counts-as-vegetarian rule is my choice.

**Conclusion**

Keep filtering in SQL, rank with config weights, and only ever send rounded positions to the map.

**Evidence**

- app/Modules/Matching (SearchListings, SearchController, SearchRequest, search view), config/matching.php, resources/js/search-map.js
- app/Modules/Matching/Tests/SearchTest.php
- Commit "Search, ranking and map #7"

---

## 2026-12-20, #8: Reservation state machine with the atomic claim

**What was found**

- Reservations are saved in a new reservations table (listing, recipient, portions, status). listings.portions now means "portions still available": a claim takes portions off it and a cancel or no-show puts them back.
- The claim on the real listings table uses the three #3 methods, picked by config('reservations.claim_strategy'). The default atomic method is one UPDATE that only takes the portions if enough are left, the listing is still active and use-by food isn't past its date. If no row changes, the claim fails.
- In a Pest test, 25 separate PHP processes reserved 1 portion each of a 10-portion real listing at the same moment. With both the atomic and row-lock methods, exactly 10 portions were reserved and 0 were left.
- The allowed changes are kept in one place, ReservationStatus::allowedNext(): Pending to Confirmed, Cancelled or Expired; Confirmed to Collected, Cancelled, NoShow or Expired. Collected, Cancelled, NoShow and Expired are final. A test tries all 36 pairs of states: the 7 allowed ones work and the other 29 are refused.
- Every change goes through ChangeReservationStatus, which only updates the row if it is still in the state that was checked. So if both sides press Cancel at once, the portions only go back once.
- ReservationPolicy: nobody can reserve their own, withdrawn, past use-by or fully reserved listings; only the donor confirms and marks Collected; the recipient or donor can cancel before collection. Claims are limited to 10 an hour per person.
- The exact pickup address is shown to the donor, and to a recipient only while their reservation is Confirmed (ListingPolicy::viewAddress). Search now hides listings with no portions left.
- Withdrawing a listing cancels its Pending and Confirmed reservations through ChangeReservationStatus, in the same transaction.

**What it shows**

The atomic update from the #3 experiment works on the real table with multi-portion claims, and putting the state rules and the "only if unchanged" update in one place stops illegal changes and double-counted portions.

**What to say in the report**

The state machine is a small table of allowed changes in an enum, checked before every change and enforced again in the database update. Limitations: NoShow and Expired are only allowed changes so far, the scheduler that sets them is #9; a Pending reservation that is never confirmed stays Pending until #9 handles it; showing the address only while Confirmed (not after Collected) is my choice; the recipient's name is shown to the donor; the concurrency test runs on my laptop, not under the k6 load.

**Conclusion**

Use the atomic conditional update as the default claim, and keep every state change in ChangeReservationStatus with the rules in ReservationStatus.

**Evidence**

- app/Modules/Reservations (ClaimPortions, ChangeReservationStatus, ReservationStatus, ReservationPolicy, ReservationController, views, reservations migration)
- app/Modules/Reservations/Tests/ReservationTest.php and ReservationConcurrencyTest.php
- Commit "Reservation state machine #8"

## 2026-12-20, #9: Scheduler for expiry and no-shows

**What was found**

- Three jobs run every five minutes with the Laravel scheduler, which puts them on the database queue (routes/console.php). No Redis.
- ExpireUseByListings withdraws active listings whose use-by date was before today (the use-by day itself still counts as OK) and moves their Pending and Confirmed reservations to Expired. Best-before listings are left alone.
- ExpireUnconfirmedReservations moves Pending reservations to Expired once the listing's pickup window has started.
- MarkNoShows moves Confirmed reservations to NoShow once the pickup window has ended without the donor marking them Collected, and the portions go back on the listing.
- Every change goes through ChangeReservationStatus. Each job only picks up rows still in the starting state, and ChangeReservationStatus only updates a row that is still in that state, so running a job twice (or two copies at once) changes nothing the second time. withoutOverlapping() also stops a second copy starting.
- When a reservation becomes Expired, its portions go back on the listing, but only if the listing is still active. A listing taken down for its use-by date is withdrawn first in the same transaction, so nothing goes back to it.
- Pest tests use time travel for each job: just before and just after each cut-off, and a second run. The no-show test checks the portions go back once (2 to 3, not 4).

**What it shows**

Running the same query twice is safe because the jobs only select by the current state and the state change itself is a conditional update.

**What to say in the report**

The jobs are idempotent by design rather than by keeping a record of what has run. Limitations: a job can be up to five minutes late; an expired listing is shown as Withdrawn to the donor; the scheduler only runs while my laptop is on.

**Conclusion**

Use three small scheduled jobs that all go through ChangeReservationStatus, selected by current state, so they are safe to run again.

**Evidence**

- app/Modules/Listings/Jobs/ExpireUseByListings.php, app/Modules/Reservations/Jobs (ExpireUnconfirmedReservations, MarkNoShows), routes/console.php
- app/Modules/Reservations/Tests/SchedulerTest.php
- Commit "Scheduler for expiry and no-shows #9"

## 2026-12-20, #10: In-app notifications

**What was found**

- Notifications use Laravel's database channel only (a notifications table), so there is no email and no paid service. Each one is a short message and a link inside the app.
- They are queued on the database queue, and only after the database transaction they come from has saved (afterCommit), so a rolled-back change never sends one.
- Every reservation state change sends its notification from ChangeReservationStatus: confirmed (recipient, linking to the listing where the address now shows), cancelled (the other person, worked out from who cancelled), no-show (recipient) and expired because the donor didn't confirm (recipient). A new reservation isn't a state change, so ClaimPortions tells the donor. ExpireUseByListings tells the donor when a listing is taken down for its use-by date, and each recipient whose reservation expires with it is told the use-by date has passed (not that the donor didn't confirm).
- Notifications are only sent after the conditional update has changed the row, and the jobs only pick up rows still in the starting state, so running a job twice sends nothing the second time. Pest tests run each job twice and check one notification.
- The pickup address is never put in a notification; the recipient follows the link, and ListingPolicy still decides whether they can see it.
- A header bell shows the unread count, with screen-reader text such as "Notifications, 2 unread". The Notifications page lists only the user's own; opening or marking one is checked by NotificationPolicy (someone else's gives 403). Notifications are in the data export and deleted with the account.

**What it shows**

Keeping every state change in one action also gives one place to send notifications, so no change can be missed.

**What to say in the report**

In-app notifications meet the brief without any cost. Limitations: people only see them when they open the app (no push or email); they arrive when the queue worker runs, so the worker must be running on my laptop; the bell count is worked out on each page load rather than updating live.

**Conclusion**

Send notifications from ChangeReservationStatus and the scheduler jobs, queued after commit, using the database channel only.

**Evidence**

- app/Support/Notifications/InAppNotification.php, app/Modules/Reservations/Notifications, app/Modules/Listings/Notifications/ListingTakenDown.php
- app/Modules/Accounts (NotificationController, NotificationPolicy, notifications view), resources/views/layouts/navigation.blade.php
- app/Modules/Reservations/Tests/NotificationEventsTest.php and app/Modules/Accounts/Tests/NotificationsTest.php
- Commit "In-app notifications #10"

## 2026-12-20, #20: Restyle UI with shared components

**What was found**

- Every page now uses a small set of shared Blade components in resources/views/components: button (primary, secondary, danger), card, input, textarea, select, checkbox, label, badge (allergen, dietary, date type, status, highlight), alert (success, warning, error), empty state and listing card. The old Breeze button, text-input and input-label components were removed, so each style is defined in one place.
- The colours are named in tailwind.config.js: brand (Tailwind green, with buttons on green-800, white text about 7:1 contrast), accent (amber, for the unread badge and the focus outline) and cream (the page background). Red is only used for errors and the unknown allergens warning, and muted yellow for the best-before notice.
- Tailwind's content list didn't include app/Modules, so styles used only in module pages were not being built. That path is now included.
- Accessibility: a skip link, one h1 per page from the layout, aria-current on the active menu link, aria-expanded on the phone menu button, a 3px amber focus outline on everything, 44px tap targets, and an icon or words with every colour (alert icons and titles, "Allergens:" and "Diet:" labels before badges, an "Unread" badge, the current page number in pagination marked with aria-current).
- The home page says what the app does, has "Find food" and "List food" buttons, a three-step "How it works" and a food safety note taken from the app's own rules. It has no statistics.
- The app name comes from config('app.name') (APP_NAME) in the head, header, guest pages and home page.
- Only views, Blade components, Tailwind config and CSS changed. No routes, controllers, actions or tests were changed, and all text the tests check for was kept.

**What it shows**

Shared components keep the look consistent and make later changes cheap: changing a button or badge colour is one edit.

**What to say in the report**

The restyle supports objective O3 (usability and accessibility). Limitations: contrast was chosen from Tailwind's colour values and not checked with an automated tool or with users; the Leaflet map controls and the map circle colour (set in resources/js/search-map.js) still use their own styles; some Breeze wording (for example "Email Password Reset Link" and title-case headings like "Update Password") was kept unchanged so the tests stay the same.

**Conclusion**

Use the shared components for every new page instead of writing Tailwind classes again.

**Evidence**

- resources/views/components, resources/views/layouts, resources/views/welcome.blade.php, resources/views/vendor/pagination
- tailwind.config.js and resources/css/app.css
- All 302 Pest tests pass
- Commit "Restyle UI #20"

## 2026-12-21, #21: Photos on listings

**What was found**

- Photos were added during development. They weren't in the original proposal, which only listed text details for each listing.
- Donors can add up to 3 photos to a listing (optional), as JPEG, PNG or WebP, up to 5 MB and 5000 pixels a side. The "up to 3" rule counts photos already saved, minus ones being removed, plus new ones, in the form request.
- Every photo is opened and saved again as a new JPEG with PHP's GD extension (free, already installed). This throws away hidden data such as the GPS location phones add, which could reveal a donor's home even though the app hides the pickup address until a reservation is confirmed. Photos are turned the right way up first and shrunk to 1600 pixels on the longest side.
- Photos are stored on the private disk (storage/app/private/listing-photos/{listing id}) with random file names, and only sent through a route that checks ListingPolicy::view, so a withdrawn or past use-by listing's photos are hidden in the same way as the listing. scopeBindings() makes the photo belong to the listing in the web address.
- Saving a listing and its photos happens in one database transaction, and all photos are processed before anything is saved, so a bad photo saves nothing.
- Photos show on the listing page and the first one on listing cards, with alt text. Search loads photos with one extra query (eager loading) to avoid one query per result.
- Each photo has an optional description (alt text, up to 150 characters) for screen reader users, typed next to the photo and editable later. If it's empty, the listing title is used. Only the listing's own photos can be changed.
- Data rights: the export lists a link and the description for each photo, and deleting the account deletes the photo files as well as the rows.

**What it shows**

Letting people upload files brings a privacy risk (hidden location data) and a security risk (files served to the wrong people); re-encoding and policy-checked serving deal with both without paid services.

**What to say in the report**

Photos make listings clearer. They were a change of scope during development, not part of the original proposal. Limitations: photos are not checked for unsuitable content (left to moderation, #12); the test for removing the location uses a pretend EXIF block rather than a real phone photo; PHP's upload limits had to be raised in Herd's php.ini (upload_max_filesize 5M, post_max_size 20M) to match the app's 5 MB limit, so anyone running the app needs the same settings; the title used as default alt text doesn't describe what the photo shows; the export links to photos instead of including the image files.

**Conclusion**

Re-save every uploaded image and serve it through the listing's policy.

**Evidence**

- app/Modules/Listings/Actions/SaveListingPhotos.php, Http/Controllers/ListingPhotoController.php, Models/ListingPhoto.php, the listing_photos migration
- app/Modules/Listings/Tests/ListingPhotosTest.php (21 tests)
- Commits "Photos on listings #21" and "Photo alt text #21"

## 2026-12-21, #11: Community request board

**What was found**

- Logged-in users post a request with a short title, optional dietary tags, a postcode (looked up through the same PostcodeLookup as listings, so saved postcodes are shared), a radius of 1, 2, 5 or 10 km and an end date up to 14 days away. Each request's location is a PostGIS geography point with a GiST index, like listings.
- The board shows open requests near a postcode the user types, newest first, 20 a page. Only the first part of the postcode (e.g. "SW1A") is shown, and not who asked. Users don't have a saved postcode, so the board asks for one, like Find food.
- When a listing is created, NotifyMatchingRequesters finds open requests from other people whose own radius reaches the listing (ST_DWithin with radius_km * 1000), then keeps those where every title word is in the listing's title or description and the listing has every dietary tag asked for. Words are compared in lower case, whole words only, with words under 3 letters and a short list of common words ("looking", "please", "some" and so on) ignored. A title with no matchable words is refused on the form.
- Each match is saved in food_request_matches, whose primary key is the request and listing together. insertOrIgnore only adds a row the first time, and the notification is only sent when a row was added, so nobody is told twice even if matching runs again. The donor's own requests are skipped.
- The scheduler closes requests the day after their end date (CloseExpiredRequests, every five minutes, one UPDATE).
- Posting is limited to 5 requests a day per person. Laravel's throttle middleware shares one counter per user across every route unless it's given a name, so the request routes have their own ("requests-post", "requests-board"). The existing listing (10 an hour) and search (60 a minute) limits have no name, so they still share one counter.
- Requests are in "Download my data" with the full postcode, and are deleted with the account by cascade (and their matches with them).

**What it shows**

A simple word match plus PostGIS distance is enough to link what people ask for with what's listed, without any paid or AI service, and a database key is a simple way to make "notify once" hold.

**What to say in the report**

The board covers the "request board" feature from the proposal. Limitations: matching is whole words only, so "apple" doesn't match "apples" and spelling mistakes don't match; every word must match, so long titles match less; matching only runs when a listing is created, not when it's edited; the rate limit also counts failed attempts (for example a wrong postcode); the 5-a-day limit is a rolling 24 hours from the first post, not a calendar day.

**Conclusion**

Match new listings to open requests by distance, words and diets, and record each match so each requester is notified once.

**Evidence**

- app/Modules/Requests (Actions/NotifyMatchingRequesters.php, Actions/FindRequestsNear.php, Jobs/CloseExpiredRequests.php, Models/FoodRequest.php, the food_requests migration)
- app/Modules/Requests/Tests/RequestBoardTest.php (36 tests)
- Commit "Community request board #11"

## 2026-12-22, #12: Moderation, blocking and audit log

**What was found**

- Users report a listing, a listing photo or a request with one of five reasons and an optional note (500 characters). A unique index on (reporter, item type, item id) and a form check allow one report per person per item. Reporting is limited to 10 a day with its own throttle counter. Nobody can report their own items or items they can't see.
- Blocks work both ways. Search and the Requests board leave out listings and requests from anyone blocked either way (whereNotIn on the user ids, added to the existing PostGIS queries), ListingPolicy::view and ReservationPolicy::create say no, and NotifyMatchingRequesters skips them. People are blocked from a listing, a request or a reservation on their food, so the app never has to show a donor's or requester's name; the Blocked people page shows where they were blocked from instead.
- The moderation queue (moderators and admins only, by ReportPolicy) groups open reports by item, with the count, reasons and notes. Dismiss closes every open report on the item; remove withdraws a listing through the existing WithdrawListing (so its reservations are cancelled and recipients notified as usual), closes a request or deletes a photo and its file; suspend marks the person who posted it. Moderators can't suspend themselves, other moderators or admins.
- Suspension is checked in three places: the login form refuses a suspended account even with the right password, a middleware on every web page logs out a suspended user who was already logged in, and the create policies for listings, reservations, reports and requests say no.
- Every moderator and admin action, including role changes from #4, adds an audit_logs row in the same transaction: who, what, which item (type and id, plus its title), which user, and when. Only admins can view it. The model refuses updates and deletes, and a PostgreSQL trigger refuses them even from plain SQL. The trigger only lets the database empty actor_id or target_user_id when that account is deleted (ON DELETE SET NULL), so the entry is kept and shown as "deleted user".
- Reports and blocks are in "Download my data" (blocks without the other person's name or id) and are deleted with the account by cascade.

**What it shows**

Blocking can reuse the existing search and matching queries with one extra filter, and a database trigger gives a stronger "nobody can edit the audit log" guarantee than application code alone.

**What to say in the report**

This covers report and block, the moderation queue and the audit log from the proposal (OWASP A01 and A09). Fixes after the first version: admins can lift a suspension (recorded in the audit log); a suspended person's active listings and open requests are hidden from everyone else (search, the listing page, reserving, the board and request matching) and come back when the suspension is lifted, because the hiding only checks suspended_at; the Pending and Confirmed reservations on their food are cancelled through ChangeReservationStatus; listings and requests removed by a moderator get their own Removed status, and the owner is notified with the reasons they were reported for. Limitations: reservations cancelled by a suspension don't come back when it's lifted; the owner's notification gives the reporters' reasons, not a reason written by the moderator; photo removals and suspensions don't notify anyone; the person who reported doesn't hear what happened; hiding suspended users' items adds a subquery to search (still covered by the existing GiST index tests); reports on items their owner has since deleted stay in the queue until dismissed; blocking doesn't cancel reservations that already exist; audit entries keep the item's title after the account is deleted (but never names or emails); a database superuser could still drop the trigger.

**Conclusion**

Keep moderation in its own module, check every action with policies, and make the audit log append-only in the database itself.

**Evidence**

- app/Modules/Moderation (Actions, Models, Policies, Http/Middleware/EnsureUserIsNotSuspended.php, the moderation migration with the audit_logs trigger)
- app/Modules/Moderation/Tests (ReportingTest.php, BlockingTest.php, ModerationQueueTest.php, AuditLogTest.php: 78 tests)
- Commit "Moderation, blocking and audit log #12"

## 2026-12-22, #22: UI polish with frontend-design skill

**What was found**

- The shared components were already used on every page, so most of the polish went into them: buttons (pressed state, a ghost style for small extra actions like Report, and a large size for the main action), cards (an optional heading and description), status badges (a small shape next to the words, like a clock for Pending), alerts (an action slot), empty states (a hint line and a compact version) and form boxes.
- Form box borders were Tailwind gray-300, about 1.5:1 against white, which is below the 3:1 WCAG 2.2 needs for the edges of inputs (1.4.11). They are now gray-500, about 4.8:1, and turn red when aria-invalid is set.
- Long forms (list food, edit listing, ask for food, search) are split into titled sections with a one-line hint each, using a new form section component. Hints are linked to their boxes with aria-describedby, so screen readers read them out.
- Tick boxes and radio buttons for allergens, diets and distances are shown as bordered chips that turn green when ticked. The real tick box still shows, so the meaning doesn't rely on colour.
- The listing page shows the first photo large with the others underneath, and puts the portions, the date, the Reserve form and the buttons in a side panel on big screens. The search page shows the map beside the results on big screens.
- I didn't add a sticky save bar on phones, because it could cover the focused box and fail WCAG 2.2 "Focus not obscured" (2.4.11).

**What it shows**

Putting the styling in shared Blade components meant one change improved every page, and the existing Pest tests could check that nothing the user reads or does had changed.

**What to say in the report**

The UI work covered views, Tailwind and SVG only, with no changes to logic, routes or tests. Limitations: there were no automated accessibility or screenshot checks (Playwright isn't set up yet, see #15), so contrast was checked by hand against the Tailwind colour values.

**Conclusion**

Keep page styling in the shared components, and check new colours against WCAG 2.2 AA before using them.

**Evidence**

- resources/views/components (button, card, badge, alert, empty-state, input, label, hint, form-section, listing-card)
- app/Modules/Listings/resources/views/partials/form.blade.php, app/Modules/Listings/resources/views/show.blade.php, app/Modules/Matching/resources/views/search.blade.php
- Commits "UI polish part 1" and "UI polish part 2" (all 449 Pest tests pass)

## 2026-12-29: Find food fixes (ended pickup windows)

**What was found**

- Checking Find food in the browser showed listings whose pickup window had already ended. Nobody can collect them, so they're now hidden from everyone but the donor.
- The check is on pickup_ends_at in every place that decides what others can see or reserve: the search query (SearchListings), ListingPolicy::view, ReservationPolicy::create, and both forms of the claim rule in ClaimPortions (the SQL used by the atomic update and the PHP check used by the lock and naive methods). Request matching (NotifyMatchingRequesters) skips a listing whose pickup has ended. Because these check the time directly, a listing is hidden the moment its pickup ends, not only once the scheduler runs.
- A new EndFinishedListings job runs every five minutes. For each active listing whose pickup has ended, it expires the Pending reservations through ChangeReservationStatus and then marks the listing with a new Ended status, in one transaction. The donor sees "Ended" on My listings and a note on the listing page. Confirmed reservations are left for MarkNoShows, which already marks them NoShow.
- The Pending reservations are expired before the listing is marked Ended. ChangeReservationStatus picks its notification by whether the listing is still active, so this order makes the recipient get "the donor didn't confirm it before the pickup time" instead of the use-by message.
- One existing test (the report limit) moved the clock forward a day past the factory's pickup window, so it only failed late in the day. Its listings now have a later pickup window.

**What it shows**

A rule about what people can see has to be checked in every query and policy, not only in a scheduled job, or there's a gap of up to five minutes where the old data still shows.

**What to say in the report**

This closes a food safety and usability gap found during manual testing: food that can no longer be collected is hidden from search, the listing page, reserving and request matching. Limitations: portions on an Ended listing aren't reset, because the listing can't be reserved anyway; Ended listings can't be edited or listed again, so the donor has to post a new listing.

**Conclusion**

Check the pickup end time wherever visibility is decided, and use the scheduled job only to record the Ended status and tidy up reservations.

**Evidence**

- app/Modules/Listings/Jobs/EndFinishedListings.php, app/Modules/Listings/Enums/ListingStatus.php, routes/console.php
- SchedulerTest, SearchTest, ListingAccessTest, ReservationTest and RequestBoardTest (14 new tests; all 463 Pest tests pass)
- Commit "Find food fixes"

## 2026-12-29: Find food browse grid (#23)

**What was done**

- Find food now opens as a browse page: every available listing in a grid of cards, newest first, with no distances. Searching with a postcode or the browser location gives the ranked results with distances, as before.
- Browsing and searching share one set of filters in SearchListings (available): active only, pickup not ended, use-by not passed, portions left, no suspended or blocked donors, and the allergen and diet rules. Browsing also uses the ticked filters and a consented allergy profile, so it's just as safe as a search.
- Three sort options after a search: Best match (the weighted score, or distance only in distance mode), Nearest, and Ending soonest. Ending soonest sorts by when the pickup window ends, not by the date on the food. Browsing offers Newest and Ending soonest, because Best match and Nearest need a place to measure from. A sort that doesn't fit the page falls back to the default.
- The last postcode searched is kept in the session and filled in next time. The browser location is never kept.
- The map is behind a Grid / Map toggle and only drawn when it's first opened. It still only gets rounded positions.

**What it shows**

Sharing one filter method between browsing and searching means a safety rule can't be added to one and forgotten in the other.

**What to say in the report**

Browsing first lets people see what's on offer before giving a location, which is a privacy plus. Limitations: browsing shows 24 a page with no distances; the remembered postcode lasts only as long as the session.

**Conclusion**

Keep one place for the "what can others see" filters, and build browsing and searching on top of it.

**Evidence**

- app/Modules/Matching/Actions/SearchListings.php, app/Modules/Matching/Enums/SortOrder.php, app/Modules/Matching/Http/Requests/BrowseRequest.php, app/Modules/Matching/Http/Controllers/SearchController.php, app/Modules/Matching/resources/views/search.blade.php, resources/views/components/food-card.blade.php
- SearchTest (11 new tests; all 478 Pest tests pass)
- Commit "Find food browse grid"

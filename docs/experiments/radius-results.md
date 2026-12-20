# PostGIS radius search results (issue #2)

ST_DWithin radius search on `experiment_listings`, ordered by distance, from central London (51.5074, -0.1278). Each row is 100 runs of `php artisan experiment:radius`. Listings were spread randomly across Greater London by `ExperimentListingSeeder`, which runs ANALYZE after each seed. Run on my laptop with PostgreSQL 19 and PHP 8.5. Times include the round trip from Laravel.

| Date | Rows | Radius | GiST index | Listings found | Median (ms) | p95 (ms) |
|---|---|---|---|---|---|---|
| 2026-12-20 | 10000 | 1 km | On | 14 | 0.92 | 1.26 |
| 2026-12-20 | 10000 | 2 km | On | 50 | 1.24 | 1.57 |
| 2026-12-20 | 10000 | 5 km | On | 300 | 2.38 | 3.44 |
| 2026-12-20 | 10000 | 1 km | Off | 14 | 13.47 | 14.72 |
| 2026-12-20 | 10000 | 2 km | Off | 50 | 13.84 | 14.41 |
| 2026-12-20 | 10000 | 5 km | Off | 300 | 13.81 | 14.72 |
| 2026-12-20 | 50000 | 1 km | On | 52 | 1.02 | 1.39 |
| 2026-12-20 | 50000 | 2 km | On | 226 | 1.7 | 2.07 |
| 2026-12-20 | 50000 | 5 km | On | 1408 | 6.35 | 6.9 |
| 2026-12-20 | 50000 | 1 km | Off | 52 | 65.79 | 69.1 |
| 2026-12-20 | 50000 | 2 km | Off | 226 | 65.96 | 69 |
| 2026-12-20 | 50000 | 5 km | Off | 1408 | 67.42 | 71.16 |

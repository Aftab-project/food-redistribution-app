# Claim strategy results (issue #3)

k6 burst test (`evaluation/k6/claim-burst.js`, k6 v2.4.0): N virtual users each send one claim at the same time to `POST /experiment/claims/1` on http://food-distribution.test (Laravel Herd). Before every run, `php artisan experiment:claims-reset 1 --portions=10` sets the listing to 10 portions. Reservations and portions left come from `php artisan experiment:claims-report 1`. Each setting was run 3 times. Run on my laptop on 2026-12-20.

- **Double allocations**: reservations created above the 10 portions.
- **Lost updates**: portions that were given out but not taken off the count (reservations + portions left − 10).
- **Latency**: k6 `http_req_duration`, median and p95, in ms.

| Strategy | Concurrent claims | Run | Reservations / portions | Portions left | Double allocations | Lost updates | Median (ms) | p95 (ms) |
|---|---|---|---|---|---|---|---|---|
| naive | 10 | 1 | 10 / 10 | 3 | 0 | 3 | 1162.4 | 1854.7 |
| naive | 10 | 2 | 10 / 10 | 6 | 0 | 6 | 1360.2 | 1494.5 |
| naive | 10 | 3 | 10 / 10 | 5 | 0 | 5 | 719.2 | 1112.1 |
| naive | 50 | 1 | 16 / 10 | 0 | 6 | 6 | 1712.1 | 2271.7 |
| naive | 50 | 2 | 18 / 10 | 0 | 8 | 8 | 660.5 | 1142.0 |
| naive | 50 | 3 | 24 / 10 | 0 | 14 | 14 | 652.9 | 1102.9 |
| naive | 100 | 1 | 22 / 10 | 0 | 12 | 12 | 1194.9 | 2125.3 |
| naive | 100 | 2 | 17 / 10 | 0 | 7 | 7 | 1172.4 | 2180.6 |
| naive | 100 | 3 | 22 / 10 | 0 | 12 | 12 | 1131.2 | 2113.3 |
| lock | 10 | 1 | 10 / 10 | 0 | 0 | 0 | 841.5 | 1223.6 |
| lock | 10 | 2 | 10 / 10 | 0 | 0 | 0 | 837.1 | 1217.4 |
| lock | 10 | 3 | 10 / 10 | 0 | 0 | 0 | 834.4 | 1265.1 |
| lock | 50 | 1 | 10 / 10 | 0 | 0 | 0 | 607.0 | 1116.5 |
| lock | 50 | 2 | 10 / 10 | 0 | 0 | 0 | 665.4 | 1147.0 |
| lock | 50 | 3 | 10 / 10 | 0 | 0 | 0 | 596.1 | 1073.4 |
| lock | 100 | 1 | 10 / 10 | 0 | 0 | 0 | 1116.0 | 2159.3 |
| lock | 100 | 2 | 10 / 10 | 0 | 0 | 0 | 1247.8 | 2254.2 |
| lock | 100 | 3 | 10 / 10 | 0 | 0 | 0 | 1181.1 | 2195.6 |
| atomic | 10 | 1 | 10 / 10 | 0 | 0 | 0 | 844.9 | 1237.9 |
| atomic | 10 | 2 | 10 / 10 | 0 | 0 | 0 | 842.1 | 1222.3 |
| atomic | 10 | 3 | 10 / 10 | 0 | 0 | 0 | 810.6 | 1202.6 |
| atomic | 50 | 1 | 10 / 10 | 0 | 0 | 0 | 562.9 | 1181.3 |
| atomic | 50 | 2 | 10 / 10 | 0 | 0 | 0 | 556.8 | 1023.2 |
| atomic | 50 | 3 | 10 / 10 | 0 | 0 | 0 | 641.3 | 1205.6 |
| atomic | 100 | 1 | 10 / 10 | 0 | 0 | 0 | 1176.3 | 2204.8 |
| atomic | 100 | 2 | 10 / 10 | 0 | 0 | 0 | 1187.9 | 2163.8 |
| atomic | 100 | 3 | 10 / 10 | 0 | 0 | 0 | 1171.4 | 2179.4 |

## Notes

- Naive gave out too many portions in every run at 50 and 100 claims (up to 24 reservations for 10 portions). At 10 claims it did not oversell, but the portion count was wrong afterwards (3 to 6 portions still showing as left).
- Lock and atomic never gave out more than 10 portions in any run.
- In naive, 10 claims, run 1, k6 logged 2 requests as failed ("unexpected EOF"). The server still created 10 reservations. Every other run had no failed requests.
- Latency was similar for all three strategies at each level. The times are from one laptop, so they compare the strategies with each other, not with a real server.

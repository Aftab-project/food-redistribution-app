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

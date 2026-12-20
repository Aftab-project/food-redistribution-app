// Experiment (issue #3): 100 users claim the same listing at the same time.
//
// Run with:
//   k6 run -e BASE_URL=http://food-distribution.test -e LISTING=1 -e VUS=100 evaluation/k6/claim-burst.js

// The k6 tools I need: sending requests, checking replies, and counting.
import http from 'k6/http';
import { check } from 'k6';
import { Counter } from 'k6/metrics';

// Where the app is running, and which listing to claim. These can be changed with -e.
const BASE_URL = __ENV.BASE_URL || 'http://food-distribution.test';
const LISTING = __ENV.LISTING || '1';

// Two counters: claims that worked, and claims that were refused.
const reserved = new Counter('claims_reserved');
const refused = new Counter('claims_refused');

// How the test runs.
export const options = {
    scenarios: {
        burst: {
            // VUS virtual users (default 100), one claim each, all starting together.
            executor: 'per-vu-iterations',
            vus: Number(__ENV.VUS || 100), // set with -e VUS=10
            iterations: 1,
        },
    },
};

// What each virtual user does: send one claim.
export default function () {
    const res = http.post(
        `${BASE_URL}/experiment/claims/${LISTING}`,
        JSON.stringify({ user_id: __VU }), // each virtual user is a different user
        { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } },
    );

    // 201 = reserved, 409 = no portions left. Anything else is an error.
    check(res, { 'reserved or refused': (r) => r.status === 201 || r.status === 409 });

    // Add to the right counter.
    if (res.status === 201) reserved.add(1);
    if (res.status === 409) refused.add(1);
}

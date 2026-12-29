<?php

// Issue #7: settings for search and ranking (the Matching module).
return [

    // The search radius choices on the search page, in kilometres.
    'radius_options' => [1, 2, 5, 10],

    // How results are put in order:
    //   "weighted" mixes distance and time until expiry (the normal mode).
    //   "distance" sorts by distance only. I use this for the comparison in RQ2.
    'ranking' => env('MATCHING_RANKING', 'weighted'),

    // The two weights for "weighted" mode. Each listing gets a score:
    //   score = distance weight x (distance / radius) + expiry weight x (hours left / most hours left in the results)
    // Both parts are between 0 and 1, and a lower score comes first.
    // So a higher distance weight favours food that's close, and a higher expiry weight
    // favours food that runs out soon (so less goes to waste). They start equal (0.5 each)
    // and aren't tuned yet.
    'weights' => [
        'distance' => (float) env('MATCHING_WEIGHT_DISTANCE', 0.5),
        'expiry' => (float) env('MATCHING_WEIGHT_EXPIRY', 0.5),
    ],

    // The most results shown on one search, so the page and map stay quick.
    'max_results' => 50,

    // How many listings show on each page when browsing without a postcode.
    // 24 fills the grid evenly in 1, 2 or 3 columns.
    'browse_per_page' => 24,

    // The map only shows an approximate area, never the exact pickup point.
    // I round the coordinates to 2 decimal places (about 1 km by 700 m in London)
    // and draw a circle of 750 m around the rounded point, which always covers the real spot.
    'area_decimals' => 2,
    'area_radius_metres' => 750,

];

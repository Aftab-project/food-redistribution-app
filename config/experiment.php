<?php

// Settings for the PostGIS radius search experiment (issue #2).
return [

    // How many fake listings ExperimentListingSeeder creates.
    'listings' => (int) env('EXPERIMENT_LISTINGS', 50000),

];

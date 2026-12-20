<?php

// Settings for reservations (issue #3).
// The claim method can be changed with CLAIM_STRATEGY in the .env file.
return [

    // How a claim takes a portion from a listing:
    //   'atomic' - one UPDATE that only takes a portion if one is left (default)
    //   'lock'   - SELECT ... FOR UPDATE inside a transaction, then update
    //   'naive'  - read, then write; can give out too many portions (experiment only, never use for real)
    'claim_strategy' => env('CLAIM_STRATEGY', 'atomic'),

];

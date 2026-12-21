<?php

namespace App\Modules\Requests\Enums;

// Issue #11: a request is open (shown on the board and matched against new listings)
// or closed (by the person who asked, or by the scheduler after its end date).
enum FoodRequestStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
}

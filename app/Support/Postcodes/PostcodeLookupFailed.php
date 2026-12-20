<?php

namespace App\Support\Postcodes;

use RuntimeException;

// Issue #6: this is the error PostcodeLookup gives when it can't find a postcode.
// The message is written for users, so it can be shown straight on the form.
class PostcodeLookupFailed extends RuntimeException
{
    // The postcode doesn't exist (postcodes.io said "not found").
    public static function notFound(): self
    {
        return new self('We couldn\'t find that postcode. Check it and try again.');
    }

    // postcodes.io is down, slow, or sent back an error.
    public static function serviceDown(): self
    {
        return new self('We couldn\'t check your postcode just now. Please try again in a few minutes.');
    }
}

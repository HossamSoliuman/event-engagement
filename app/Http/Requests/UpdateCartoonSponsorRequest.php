<?php

namespace App\Http\Requests;

/**
 * Editing a sponsor: the same fields as adding one, with the logo optional.
 */
class UpdateCartoonSponsorRequest extends StoreCartoonSponsorRequest
{
    protected function logoRequirement(): string
    {
        return 'nullable';
    }
}

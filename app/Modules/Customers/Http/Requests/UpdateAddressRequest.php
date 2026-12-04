<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

/**
 * Editing a saved address. Same fields and same rules as saving one - an edit
 * that could skip a rule would be a way around it.
 *
 * Ownership is not checked here: the Action looks the address up scoped to the
 * caller and raises a not-found for anyone else's, so the answer is 404 rather
 * than a 403 that would confirm the row exists.
 */
class UpdateAddressRequest extends StoreAddressRequest
{
    //
}

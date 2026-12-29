<?php

namespace Amplify\Frontend\Listeners;

use Amplify\Frontend\Events\ContactLoggedOut;
use Amplify\System\Backend\Models\Contact;

/**
 * Clears the persisted active customer selection when the contact's
 * frontend session (normal logout or impersonation exit) is terminated.
 */
class ClearActiveCustomerListener
{
    public function handle(ContactLoggedOut $event): void
    {
        if (! config('amplify.basic.enable_multi_customer_manage', false)) {
            return;
        }

        $contact = $event->contact;

        if ($contact->active_customer_id !== null) {
            $contact->active_customer_id = null;

            $contact->save();
        }
    }
}

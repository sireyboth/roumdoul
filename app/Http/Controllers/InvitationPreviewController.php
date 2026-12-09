<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Invitation;
use Illuminate\Support\Facades\Auth;

/**
 * Lets the owner see their invitation exactly as recipients will (real saved field values,
 * real plan gating) without needing a recipient link — and without marking any recipient
 * as viewed, which opening one of their real links would do.
 */
class InvitationPreviewController extends Controller
{
    public function __invoke(Invitation $invitation)
    {
        abort_unless($invitation->customer_id === Auth::guard('customer')->id(), 403);
        abort_unless($invitation->isPaid(), 403);
        // its design file was removed from the site (e.g. the old Christmas template)
        abort_unless(view()->exists($invitation->template->view), 404);

        return view('invitations.show', [
            'view' => $invitation->template->view,
            // Placeholder for "this guest's name". The page itself is forced to Khmer
            // (guest.locale), so read the owner's own site language from the session.
            'recipientName' => $this->guestName(),
            'recipient' => null,
            'fields' => $invitation->field_values ?? [],
            'invitation' => $invitation,
        ]);
    }

    /** The editor's «Preview» for one guest passes ?to=Name; otherwise the placeholder. */
    private function guestName(): string
    {
        $to = trim(substr((string) request()->query('to', ''), 0, 80));

        return $to !== '' ? $to : __('Honored guest', locale: session(SetLocale::SESSION_KEY, SetLocale::DEFAULT));
    }
}

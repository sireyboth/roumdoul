<?php

namespace App\Support\Invitations;

use App\Models\Invitation;
use App\Models\InvitationRecipient;
use Illuminate\Support\Facades\DB;

/** Adding a guest link to an invitation (used by the dashboard's Guests tab and the editor's Share step). */
class InvitationGuests
{
    /** Null when the plan's guest limit is reached. */
    public static function add(Invitation $invitation, string $name): ?InvitationRecipient
    {
        // Locks the invitation row for the duration of the check+create, so two rapid/concurrent submits
        // (double-click, or someone deliberately spamming the request) can't both pass the count check
        // before either has actually inserted a row.
        return DB::transaction(function () use ($invitation, $name) {
            $locked = Invitation::whereKey($invitation->id)->lockForUpdate()->first();

            if ($locked->recipients()->count() >= $locked->max_recipients) {
                return null;
            }

            return $locked->recipients()->create(['recipient_name' => $name]);
        });
    }
}

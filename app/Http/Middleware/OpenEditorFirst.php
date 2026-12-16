<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opening a paid invitation from the dashboard lands straight in the step-by-step editor. The old workspace
 * (overview, guests, responses, add-ons, guide) is still reached with `?tab=…` — the editor's top bar links there.
 */
class OpenEditorFirst
{
    public function handle(Request $request, Closure $next): Response
    {
        $invitation = $request->route('invitation');

        if ($invitation instanceof Invitation
            && ! $request->has('tab')
            && $invitation->customer_id === Auth::guard('customer')->id()
            && $invitation->isPaid()) {
            return redirect()->route('dashboard.invitations.editor', $invitation);
        }

        return $next($request);
    }
}

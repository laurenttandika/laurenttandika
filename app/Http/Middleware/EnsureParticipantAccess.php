<?php

namespace App\Http\Middleware;

use App\Services\ParticipantAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires the shared participant password to have been entered recently.
 */
class EnsureParticipantAccess
{
    public function __construct(private ParticipantAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->access->isGranted($request->session())) {
            $this->access->revoke($request->session());

            if ($request->isMethod('GET')) {
                $request->session()->put('participant.intended', $request->fullUrl());
            }

            return redirect()->route('participant.access')
                ->with('status', 'Tafadhali weka nenosiri la usajili ili kuendelea.');
        }

        return $next($request);
    }
}

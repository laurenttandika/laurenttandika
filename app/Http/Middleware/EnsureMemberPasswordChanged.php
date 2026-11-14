<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Members still using the default password (first name in capitals) must
 * choose their own before they can use anything else.
 */
class EnsureMemberPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->user('member');

        if ($member instanceof Member && $member->must_change_password) {
            return redirect()->route('member.password.edit')
                ->with('status', 'Weka nenosiri lako jipya ili kuendelea.');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Services\ContributionStatistics;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicContributionController extends Controller
{
    public function __invoke(Request $request, Settings $settings, ContributionStatistics $statistics): View
    {
        if (! $settings->publicContributionsVisible()) {
            return view('contributions.unavailable');
        }

        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);

        $participants = Participant::query()
            ->publiclyListed()
            ->select(['participants.id', 'participants.full_name'])
            ->withContributionTotals()
            ->search($search)
            ->orderBy('full_name')
            ->paginate(50)
            ->withQueryString();

        $allCount = Participant::query()->count();
        $publicCount = Participant::query()->publiclyListed()->count();
        $hiddenCount = $allCount - $publicCount;

        $includesHidden = $hiddenCount === 0 || $hiddenCount >= config('uwaka.public_stats_min_hidden');

        return view('contributions.index', [
            'participants' => $participants,
            'search' => $search,
            'totals' => $statistics->totals($includesHidden ? null : Participant::query()->publiclyListed()),
            'statisticsScope' => $includesHidden ? 'all' : 'public',
            'hiddenCount' => $hiddenCount,
            'contributionAmount' => $settings->contributionAmount(),
        ]);
    }
}

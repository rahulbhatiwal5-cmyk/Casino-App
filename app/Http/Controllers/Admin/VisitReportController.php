<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageVisit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

class VisitReportController extends Controller
{
    private const PER_PAGE = 50;

    private const REPORT_HOURS = 24;

    /** Counts one visit; distinct visitors; distinct signed-in players; distinct guests. */
    private const COUNT_COLUMNS = "COUNT(*) as visits, COUNT(DISTINCT visitor_key) as visitors, COUNT(DISTINCT CASE WHEN visitor_key LIKE 'user:%' THEN visitor_key END) as players, COUNT(DISTINCT CASE WHEN visitor_key LIKE 'guest:%' THEN visitor_key END) as guests";

    /**
     * Who opened which player-facing page in the last 24 hours: totals, a row per page, a row per
     * hour and every single visit. `page_name` narrows everything but the per-page table to one page.
     */
    public function __invoke(Request $request): View
    {
        $since = CarbonImmutable::now()->subHours(self::REPORT_HOURS);
        $selectedPage = array_key_exists((string) $request->query('page_name'), PageVisit::PAGES) ? $request->query('page_name') : null;

        $inReport = fn (): Builder => PageVisit::query()
            ->where('visited_at', '>=', $since)
            ->when($selectedPage, fn (Builder $query) => $query->where('page', $selectedPage));

        $totals = $inReport()->toBase()->selectRaw(self::COUNT_COLUMNS)->first();

        return view('admin.visits', [
            'pages' => PageVisit::PAGES,
            'selectedPage' => $selectedPage,
            'since' => $since,
            'totals' => [
                'visits' => (int) $totals->visits,
                'visitors' => (int) $totals->visitors,
                'players' => (int) $totals->players,
                'guests' => (int) $totals->guests,
            ],
            'pageRows' => $this->pageRows($since),
            'hourRows' => $this->hourRows($inReport(), $since),
            'visits' => $inReport()
                ->with('user:id,name,country_code,mobile')
                ->latest('visited_at')
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
        ]);
    }

    /**
     * One row per page visited since $since, busiest first.
     *
     * @return Collection<int, array{page: string, label: string, visits: int, visitors: int, players: int, guests: int, last_visited_at: CarbonImmutable}>
     */
    private function pageRows(CarbonImmutable $since): Collection
    {
        return PageVisit::query()
            ->toBase()
            ->where('visited_at', '>=', $since)
            ->selectRaw('page, '.self::COUNT_COLUMNS.', MAX(visited_at) as last_visited_at')
            ->groupBy('page')
            ->orderByDesc('visits')
            ->get()
            ->map(fn (object $row): array => [
                'page' => $row->page,
                'label' => PageVisit::PAGES[$row->page] ?? $row->page,
                'visits' => (int) $row->visits,
                'visitors' => (int) $row->visitors,
                'players' => (int) $row->players,
                'guests' => (int) $row->guests,
                'last_visited_at' => Date::parse($row->last_visited_at)->toImmutable(),
            ]);
    }

    /**
     * One row per hour of the report, newest first, including hours nobody visited.
     *
     * Grouped here rather than in SQL so it works the same on MySQL and SQLite.
     *
     * @param  Builder<PageVisit>  $visits
     * @return list<array{hour: CarbonImmutable, visits: int, visitors: int}>
     */
    private function hourRows(Builder $visits, CarbonImmutable $since): array
    {
        $visitsByHour = $visits->toBase()
            ->get(['visited_at', 'visitor_key'])
            ->groupBy(fn (object $visit): string => Date::parse($visit->visited_at)->format('Y-m-d H'));

        $rows = [];

        for ($hour = CarbonImmutable::now()->startOfHour(); $hour->greaterThan($since->subHour()); $hour = $hour->subHour()) {
            $visitsThisHour = $visitsByHour->get($hour->format('Y-m-d H'), collect());

            $rows[] = [
                'hour' => $hour,
                'visits' => $visitsThisHour->count(),
                'visitors' => $visitsThisHour->unique('visitor_key')->count(),
            ];
        }

        return $rows;
    }
}

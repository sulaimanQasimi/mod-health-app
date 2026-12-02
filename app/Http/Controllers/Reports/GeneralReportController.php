<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\GeneralReportRequest;
use App\Models\Branch;
use App\Models\Department;
use App\Services\Reports\General\GeneralReportService;
use Illuminate\Contracts\View\View;

class GeneralReportController extends Controller
{
    public function __construct(private readonly GeneralReportService $reports)
    {
    }

    /**
     * Show the general report. Data is computed on the server, so the page
     * arrives fully rendered (no client side loading).
     */
    public function index(GeneralReportRequest $request): View
    {
        $branchId = $request->branchId();
        $isSearch = $request->isSearch();
        $selectedWidgets = $request->selectedWidgets();

        $results = $isSearch
            ? $this->reports->build($request->filters(), $selectedWidgets, $request->shouldRefresh())
            : [];

        return view('pages.reports.general.index', [
            'isSearch' => $isSearch,
            'results' => $results,
            'selectedWidgets' => $selectedWidgets,
            'checkedWidgets' => (array) old('widgets', $selectedWidgets),
            'widgetCatalog' => config('general_report.widgets', []),
            'headerFields' => array_keys(config('general_report.header.lines', [])),
            'totalLabel' => localize('global.total'),
            'unknownLabel' => localize('general_report.unknown'),
            'rowLabelKeys' => collect(array_keys($results))
                ->mapWithKeys(fn (string $widget) => [$widget => $this->reports->rowLabelKey($widget)])
                ->all(),
            'branches' => $this->branches($request),
            'departments' => Department::query()
                ->when($branchId, fn ($query, $id) => $query->where('branch_id', $id))
                ->orderBy('name')
                ->get(['id', 'name']),
            'lockedBranch' => (bool) $request->user()?->branch_id,
            'filters' => [
                'branch_id' => $branchId ?? '',
                'department_id' => $request->input('department_id', ''),
                'date_from' => $request->input('date_from', ''),
                'date_to' => $request->input('date_to', ''),
            ],
            'branchName' => $branchId ? Branch::query()->whereKey($branchId)->value('name') : null,
            'title' => (string) $request->input('title', ''),
            'showHeader' => $request->showHeader(),
            'headerLines' => $request->headerLines(),
            'headerLogos' => [
                'left' => config('general_report.header.left_logo'),
                'right' => config('general_report.header.right_logo'),
            ],
        ]);
    }

    /**
     * Branches the current user may report on.
     */
    private function branches(GeneralReportRequest $request)
    {
        $userBranch = $request->user()?->branch_id;

        return Branch::query()
            ->when($userBranch, fn ($query, $id) => $query->where('id', $id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}

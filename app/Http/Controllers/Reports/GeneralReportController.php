<?php

namespace App\Http\Controllers\Reports;

use App\Exports\GeneralReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\GeneralReportExportRequest;
use App\Http\Requests\Reports\GeneralReportRequest;
use App\Models\Branch;
use App\Models\Department;
use App\Services\Reports\General\GeneralReportPdf;
use App\Services\Reports\General\GeneralReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Maatwebsite\Excel\Facades\Excel;

class GeneralReportController extends Controller
{
    public function __construct(
        private readonly GeneralReportService $reports,
        private readonly GeneralReportPdf $pdf,
    ) {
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
            'unknownLabel' => localize('global.general_report_not_recorded'),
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
     * Download the report (all selected sections, or one) as PDF or Excel.
     * Uses the same filters as the page and what the user trimmed on screen.
     */
    public function export(GeneralReportExportRequest $request, string $format): RedirectResponse|Response|BinaryFileResponse
    {
        if (! $request->isSearch()) {
            return redirect()->route('reports.general.index');
        }

        $sections = $this->sections($request);
        $title = (string) $request->input('title', '');
        $totalLabel = localize('global.total');
        $unknownLabel = localize('global.general_report_not_recorded');

        $name = 'general-report'
            .($request->filled('widget') ? '-'.$request->input('widget') : '')
            .'-'.now()->format('Ymd-His');

        if ($format === 'excel') {
            return Excel::download(
                new GeneralReportExport($sections, $title, $totalLabel, $unknownLabel, localize('global.general_report_no_data')),
                $name.'.xlsx',
            );
        }

        $content = $this->pdf->render([
            'sections' => $sections,
            'title' => $title,
            'totalLabel' => $totalLabel,
            'unknownLabel' => $unknownLabel,
            'showHeader' => $request->showHeader(),
            'headerLines' => $request->headerLines(),
            'headerLogos' => [
                'left' => $this->logoPath(config('general_report.header.left_logo_pdf')),
                'right' => $this->logoPath(config('general_report.header.right_logo_pdf')),
            ],
        ]);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"',
        ]);
    }

    /**
     * Sections to export, in display order, with the on-screen trimming applied.
     *
     * @return list<array{key: string, label: string, row_label: string, table: array}>
     */
    private function sections(GeneralReportExportRequest $request): array
    {
        $catalog = config('general_report.widgets', []);
        $sections = [];

        foreach ($this->reports->build($request->filters(), $request->exportWidgets()) as $widget => $table) {
            $sections[] = [
                'key' => $widget,
                'label' => localize($catalog[$widget]['label']),
                'row_label' => localize($this->reports->rowLabelKey($widget)),
                'table' => $this->reports->trim($table, $request->trimFor($widget)),
            ];
        }

        return $sections;
    }

    /**
     * Absolute path of a header logo, or null when the file is missing.
     */
    private function logoPath(?string $relative): ?string
    {
        if (! $relative) {
            return null;
        }

        $path = public_path($relative);

        return is_file($path) ? $path : null;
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

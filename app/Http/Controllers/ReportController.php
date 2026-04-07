<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\AcademicPeriod;
use App\Models\Department;
use App\Models\DocumentCategory;
use App\Models\GeneratedReport;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(): Response
    {
        $reports = GeneratedReport::with('generator')
            ->latest()
            ->paginate(15);

        return Inertia::render('Reports/Index', [
            'reports' => $reports->through(fn (GeneratedReport $r) => [
                'id'            => $r->id,
                'title'         => $r->title,
                'type'          => $r->type,
                'type_label'    => $this->typeLabel($r->type),
                'generated_by'  => $r->generator?->name ?? '—',
                'created_at'    => $r->created_at->format('M d, Y g:i A'),
                'download_excel_url' => route('reports.download', ['report' => $r->id, 'format' => 'excel']),
                'download_pdf_url'   => route('reports.download', ['report' => $r->id, 'format' => 'pdf']),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Reports/Generate', [
            'academicPeriods' => AcademicPeriod::orderByDesc('school_year')
                ->orderBy('semester')
                ->get()
                ->map(fn (AcademicPeriod $p) => [
                    'id'    => $p->id,
                    'label' => $p->full_label,
                ]),
            'departments' => Department::orderBy('code')->get(['id', 'name', 'code']),
            'categories'  => DocumentCategory::orderBy('name')->get(['id', 'name']),
            'reportTypes' => [
                ['value' => 'document_summary',      'label' => 'Document Summary'],
                ['value' => 'submission_compliance', 'label' => 'Submission Compliance'],
                ['value' => 'department_report',     'label' => 'Department Report'],
                ['value' => 'faculty_checklist',     'label' => 'Faculty Submission Checklist'],
            ],
        ]);
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $filters = array_filter($request->validated('filters') ?? [], fn ($v) => $v !== null && $v !== '');

        $report = $this->reportService->generate(
            $request->validated('type'),
            $filters,
            $request->user(),
        );

        return redirect()
            ->route('reports.show', $report)
            ->with('success', 'Report generated successfully.');
    }

    public function show(GeneratedReport $report): Response
    {
        $report->load('generator');

        return Inertia::render('Reports/Show', [
            'report' => [
                'id'                 => $report->id,
                'title'              => $report->title,
                'type'               => $report->type,
                'type_label'         => $this->typeLabel($report->type),
                'parameters'         => $report->parameters,
                'generated_by'       => $report->generator?->name ?? '—',
                'created_at'         => $report->created_at->format('M d, Y g:i A'),
                'download_excel_url' => route('reports.download', ['report' => $report->id, 'format' => 'excel']),
                'download_pdf_url'   => route('reports.download', ['report' => $report->id, 'format' => 'pdf']),
            ],
        ]);
    }

    public function destroy(GeneratedReport $report): RedirectResponse
    {
        if (Storage::exists($report->file_path)) {
            Storage::delete($report->file_path);
        }

        $pdfPath = $report->parameters['pdf_path'] ?? null;
        if ($pdfPath && Storage::exists($pdfPath)) {
            Storage::delete($pdfPath);
        }

        $report->delete();

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report deleted successfully.');
    }

    public function download(GeneratedReport $report, Request $request): BinaryFileResponse
    {
        $format = $request->query('format', 'excel');

        if ($format === 'pdf') {
            $path = $report->parameters['pdf_path'] ?? null;
            abort_if(! $path || ! Storage::exists($path), 404, 'PDF file not found.');
            return response()->download(Storage::path($path), Str::slug($report->title) . '.pdf');
        }

        abort_if(! Storage::exists($report->file_path), 404, 'Excel file not found.');
        return response()->download(Storage::path($report->file_path), Str::slug($report->title) . '.xlsx');
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'document_summary'      => 'Document Summary',
            'submission_compliance' => 'Submission Compliance',
            'department_report'     => 'Department Report',
            'faculty_checklist'     => 'Faculty Submission Checklist',
            default                 => ucfirst(str_replace('_', ' ', $type)),
        };
    }
}

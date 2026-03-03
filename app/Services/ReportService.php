<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Exports\DocumentReportExport;
use App\Models\AcademicPeriod;
use App\Models\Document;
use App\Models\GeneratedReport;
use App\Models\Program;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ReportService
{
    /**
     * Generate both an Excel and a PDF file, persist the record, and return it.
     */
    public function generate(string $type, array $filters, User $user): GeneratedReport
    {
        $data = match ($type) {
            'document_summary'      => $this->documentSummary($filters),
            'submission_compliance' => $this->submissionCompliance($filters),
            'department_report'     => $this->departmentReport($filters),
        };

        // Build stable file stem (no extension)
        $stem     = 'reports/' . now()->format('Y/m') . '/' . Str::uuid();
        $xlsxPath = $stem . '.xlsx';
        $pdfPath  = $stem . '.pdf';

        // Excel — Maatwebsite stores relative to the default disk (local)
        Excel::store(new DocumentReportExport($data, $type), $xlsxPath);

        // PDF — DomPDF via a Blade view
        $pdf = Pdf::loadView("reports.{$type}", $data)->setPaper('a4', 'landscape');
        Storage::put($pdfPath, $pdf->output());

        $report = GeneratedReport::create([
            'title'        => $this->buildTitle($type, $filters),
            'type'         => $type,
            'generated_by' => $user->id,
            'parameters'   => array_merge($filters, ['pdf_path' => $pdfPath]),
            'file_path'    => $xlsxPath,
        ]);

        activity('report')
            ->causedBy($user)
            ->performedOn($report)
            ->withProperties(['type' => $type, 'filters' => $filters])
            ->log('generated');

        return $report;
    }

    // ── Report data builders ──────────────────────────────────────────────────

    private function documentSummary(array $filters): array
    {
        $query = Document::query();

        if (!empty($filters['academic_period_id'])) {
            $query->where('academic_period_id', $filters['academic_period_id']);
        }
        if (!empty($filters['program_id'])) {
            $query->where('program_id', $filters['program_id']);
        }
        if (!empty($filters['document_category_id'])) {
            $query->where('category_id', $filters['document_category_id']);
        }

        $documents = $query->with(['category', 'program'])->get();

        $byStatus = collect(DocumentStatus::cases())
            ->map(fn ($s) => [
                'status' => $s->label(),
                'count'  => $documents->filter(fn ($d) => $d->status === $s)->count(),
            ])
            ->filter(fn ($r) => $r['count'] > 0)
            ->values();

        $byCategory = $documents
            ->groupBy('category_id')
            ->map(fn ($g) => [
                'name'  => $g->first()->category?->name ?? 'Uncategorized',
                'count' => $g->count(),
            ])
            ->values();

        $byProgram = $documents
            ->groupBy('program_id')
            ->map(function ($g) {
                $prog = $g->first()->program;
                return [
                    'name'  => $prog ? "{$prog->code} — {$prog->name}" : 'Unknown',
                    'count' => $g->count(),
                ];
            })
            ->values();

        return [
            'report_title' => 'Document Summary Report',
            'period_label' => $this->periodLabel($filters),
            'generated_at' => now()->format('F d, Y g:i A'),
            'total'        => $documents->count(),
            'by_status'    => $byStatus,
            'by_category'  => $byCategory,
            'by_program'   => $byProgram,
        ];
    }

    private function submissionCompliance(array $filters): array
    {
        $periodId      = $filters['academic_period_id'] ?? null;
        $programFilter = $filters['program_id'] ?? null;

        $programQuery = Program::query();
        if ($programFilter) {
            $programQuery->where('id', $programFilter);
        }
        $programs = $programQuery
            ->with(['users' => fn ($q) => $q->where('role', 'faculty')->where('is_active', true)])
            ->get();

        $docQuery = Document::query();
        if ($periodId) {
            $docQuery->where('academic_period_id', $periodId);
        }
        if ($programFilter) {
            $docQuery->where('program_id', $programFilter);
        }
        if (!empty($filters['document_category_id'])) {
            $docQuery->where('category_id', $filters['document_category_id']);
        }
        $docsByUploader = $docQuery->get()->groupBy('uploaded_by');

        $totalFaculty   = 0;
        $totalCompliant = 0;

        $rows = $programs->map(function (Program $program) use ($docsByUploader, &$totalFaculty, &$totalCompliant) {
            $progCompliant = 0;

            $facultyRows = $program->users->map(function (User $f) use ($docsByUploader, &$progCompliant) {
                $submitted = $docsByUploader->get($f->id, collect())->count();
                $compliant = $submitted > 0;
                if ($compliant) {
                    $progCompliant++;
                }
                return [
                    'name'      => $f->name,
                    'submitted' => $submitted,
                    'compliant' => $compliant,
                ];
            })->sortByDesc('submitted')->values();

            $count          = $program->users->count();
            $totalFaculty  += $count;
            $totalCompliant += $progCompliant;

            return [
                'name'              => $program->name,
                'code'              => $program->code,
                'total_faculty'     => $count,
                'faculty_submitted' => $progCompliant,
                'compliance_pct'    => $count > 0 ? round($progCompliant / $count * 100, 1) : 0,
                'faculty'           => $facultyRows,
            ];
        });

        return [
            'report_title'           => 'Submission Compliance Report',
            'period_label'           => $this->periodLabel($filters),
            'generated_at'           => now()->format('F d, Y g:i A'),
            'departments'            => $rows,   // key kept as 'departments' for Blade view compatibility
            'total_faculty'          => $totalFaculty,
            'total_compliant'        => $totalCompliant,
            'overall_compliance_pct' => $totalFaculty > 0 ? round($totalCompliant / $totalFaculty * 100, 1) : 0,
        ];
    }

    private function departmentReport(array $filters): array
    {
        $programFilter = $filters['program_id'] ?? null;
        $periodId      = $filters['academic_period_id'] ?? null;

        $programQuery = Program::query();
        if ($programFilter) {
            $programQuery->where('id', $programFilter);
        }
        $programs = $programQuery->get();

        $rows = $programs->map(function (Program $program) use ($filters, $periodId) {
            $docQuery = Document::where('program_id', $program->id);
            if ($periodId) {
                $docQuery->where('academic_period_id', $periodId);
            }
            if (!empty($filters['document_category_id'])) {
                $docQuery->where('category_id', $filters['document_category_id']);
            }
            $docs = $docQuery->with('category')->get();

            $byStatus = collect(DocumentStatus::cases())
                ->map(fn ($s) => [
                    'status' => $s->label(),
                    'count'  => $docs->filter(fn ($d) => $d->status === $s)->count(),
                ])
                ->filter(fn ($r) => $r['count'] > 0)
                ->values();

            $byCategory = $docs
                ->groupBy('category_id')
                ->map(fn ($g) => [
                    'name'  => $g->first()->category?->name ?? 'Uncategorized',
                    'count' => $g->count(),
                ])
                ->values();

            return [
                'name'        => $program->name,
                'code'        => $program->code,
                'total'       => $docs->count(),
                'by_status'   => $byStatus,
                'by_category' => $byCategory,
            ];
        });

        return [
            'report_title' => 'Program Report',
            'period_label' => $this->periodLabel($filters),
            'generated_at' => now()->format('F d, Y g:i A'),
            'departments'  => $rows,  // key kept for Blade view compatibility
        ];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function periodLabel(array $filters): string
    {
        if (!empty($filters['academic_period_id'])) {
            return AcademicPeriod::find($filters['academic_period_id'])?->full_label ?? 'All Periods';
        }
        return 'All Periods';
    }

    private function buildTitle(string $type, array $filters): string
    {
        $base = match ($type) {
            'document_summary'      => 'Document Summary',
            'submission_compliance' => 'Submission Compliance',
            'department_report'     => 'Program Report',
        };

        if (!empty($filters['academic_period_id'])) {
            $period = AcademicPeriod::find($filters['academic_period_id']);
            if ($period) {
                $base .= " — {$period->full_label}";
            }
        }

        return $base;
    }
}

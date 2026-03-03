<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentVersion;
use App\Models\DocumentWorkflow;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DocumentSeeder extends Seeder
{
    private User $dean;
    private $categories;
    private AcademicPeriod $activePeriod;
    private AcademicPeriod $prevPeriod;

    public function run(): void
    {
        $this->dean        = User::where('email', 'dean@slcb.edu.ph')->first();
        $this->categories  = DocumentCategory::all()->keyBy('slug');
        $this->activePeriod = AcademicPeriod::where('is_active', true)->first();
        $this->prevPeriod   = AcademicPeriod::where('is_active', false)
            ->orderByDesc('id')
            ->first();

        $facultyUsers = User::where('role', UserRole::Faculty->value)
            ->with('program.department')
            ->get();

        foreach ($facultyUsers as $faculty) {
            if (! $faculty->program) {
                continue;
            }

            $chair = User::where('role', UserRole::ProgramChair->value)
                ->where('program_id', $faculty->program_id)
                ->first();

            $this->seedForFaculty($faculty, $chair);
        }
    }

    // ── Per-faculty document spread ────────────────────────────────────────────

    private function seedForFaculty(User $faculty, ?User $chair): void
    {
        $program = $faculty->program;
        $code    = $program->code;

        // Draft — not yet submitted
        $this->make($faculty, $chair, DocumentStatus::Draft, [
            'title'       => "Draft: Grade Report — {$code} 1st Sem AY 2025-2026",
            'category'    => 'grade_report',
            'description' => 'Pending completion of grades before submission to the program chair.',
            'period'      => $this->activePeriod,
        ]);

        // Submitted — waiting for chair review
        $this->make($faculty, $chair, DocumentStatus::Submitted, [
            'title'    => "CHED Compliance Report — {$code} AY 2025-2026",
            'category' => 'ched_compliance',
            'period'   => $this->activePeriod,
        ]);

        // Returned by Chair — needs revision
        $this->make($faculty, $chair, DocumentStatus::ReturnedByChair, [
            'title'    => "{$code} Faculty Load — 1st Semester 2025-2026",
            'category' => 'faculty_load',
            'period'   => $this->activePeriod,
        ]);

        // Approved by Chair — ready to transmit
        $this->make($faculty, $chair, DocumentStatus::ApprovedByChair, [
            'title'    => "Syllabus — {$code} Core Subjects 1st Sem 2025-2026",
            'category' => 'syllabus',
            'period'   => $this->activePeriod,
        ]);

        // Transmitted — waiting for dean
        $this->make($faculty, $chair, DocumentStatus::Transmitted, [
            'title'    => "Accomplishment Report — {$code} 1st Sem 2025-2026",
            'category' => 'accomplishment_report',
            'period'   => $this->activePeriod,
        ]);

        // Returned by Dean — needs revision
        $this->make($faculty, $chair, DocumentStatus::ReturnedByDean, [
            'title'    => "{$code} Advisory — AY 2025-2026",
            'category' => 'advisory',
            'period'   => $this->activePeriod,
        ]);

        // Accepted — finalized from previous semester
        $this->make($faculty, $chair, DocumentStatus::Accepted, [
            'title'    => "Grade Report — {$code} 2nd Sem AY 2024-2025",
            'category' => 'grade_report',
            'period'   => $this->prevPeriod,
        ]);

        // A second accepted document from previous period for richer archive
        $this->make($faculty, $chair, DocumentStatus::Accepted, [
            'title'    => "Faculty Load — {$code} 2nd Sem AY 2024-2025",
            'category' => 'faculty_load',
            'period'   => $this->prevPeriod,
        ]);
    }

    // ── Document creation ──────────────────────────────────────────────────────

    private function make(User $faculty, ?User $chair, DocumentStatus $status, array $opts): void
    {
        $program  = $faculty->program;
        $category = $this->categories->get($opts['category']) ?? $this->categories->first();
        $period   = $opts['period'] ?? $this->activePeriod;

        $slug     = Str::slug($opts['title']);
        $fileName = $slug . '.pdf';
        $filePath = "documents/{$program->id}/{$period->school_year}/{$fileName}";

        $currentHandler = $this->resolveHandler($status, $faculty, $chair);

        $doc = Document::create([
            'title'              => $opts['title'],
            'description'        => $opts['description'] ?? null,
            'category_id'        => $category->id,
            'program_id'         => $program->id,
            'academic_period_id' => $period->id,
            'file_path'          => $filePath,
            'file_name'          => $fileName,
            'file_size'          => rand(150_000, 4_500_000),
            'file_type'          => 'application/pdf',
            'uploaded_by'        => $faculty->id,
            'status'             => $status,
            'current_handler_id' => $currentHandler,
        ]);

        DocumentVersion::create([
            'document_id'    => $doc->id,
            'version_number' => 1,
            'file_path'      => $filePath,
            'file_name'      => $fileName,
            'uploaded_by'    => $faculty->id,
        ]);

        $this->buildWorkflow($doc, $faculty, $chair, $status);
    }

    private function resolveHandler(DocumentStatus $status, User $faculty, ?User $chair): ?int
    {
        return match ($status) {
            DocumentStatus::Draft           => null,
            DocumentStatus::Submitted       => $chair?->id,
            DocumentStatus::ReturnedByChair => $faculty->id,
            DocumentStatus::ApprovedByChair => $chair?->id,
            DocumentStatus::Transmitted     => $this->dean->id,
            DocumentStatus::ReturnedByDean  => $chair?->id,
            DocumentStatus::Accepted        => null,
        };
    }

    // ── Workflow history construction ──────────────────────────────────────────

    private function buildWorkflow(Document $doc, User $faculty, ?User $chair, DocumentStatus $status): void
    {
        if ($status === DocumentStatus::Draft) {
            return;
        }

        $t = now()->subDays(rand(20, 40));

        // Step 1 — Faculty submits
        DocumentWorkflow::create([
            'document_id' => $doc->id,
            'from_status' => null,
            'to_status'   => DocumentStatus::Submitted,
            'action'      => 'submitted',
            'acted_by'    => $faculty->id,
            'remarks'     => null,
            'created_at'  => $t,
        ]);

        if ($status === DocumentStatus::Submitted) {
            return;
        }

        $t = (clone $t)->addHours(rand(6, 48));

        // Step 2 — Chair reviews (approve or return)
        if ($status === DocumentStatus::ReturnedByChair) {
            DocumentWorkflow::create([
                'document_id' => $doc->id,
                'from_status' => DocumentStatus::Submitted,
                'to_status'   => DocumentStatus::ReturnedByChair,
                'action'      => 'returned',
                'acted_by'    => $chair?->id ?? $this->dean->id,
                'remarks'     => 'Please review and correct the highlighted sections before resubmitting.',
                'created_at'  => $t,
            ]);
            return;
        }

        // Chair approves
        DocumentWorkflow::create([
            'document_id' => $doc->id,
            'from_status' => DocumentStatus::Submitted,
            'to_status'   => DocumentStatus::ApprovedByChair,
            'action'      => 'approved',
            'acted_by'    => $chair?->id ?? $this->dean->id,
            'remarks'     => null,
            'created_at'  => $t,
        ]);

        if ($status === DocumentStatus::ApprovedByChair) {
            return;
        }

        $t = (clone $t)->addHours(rand(4, 24));

        // Step 3 — Chair transmits to dean
        DocumentWorkflow::create([
            'document_id' => $doc->id,
            'from_status' => DocumentStatus::ApprovedByChair,
            'to_status'   => DocumentStatus::Transmitted,
            'action'      => 'transmitted',
            'acted_by'    => $chair?->id ?? $this->dean->id,
            'remarks'     => null,
            'created_at'  => $t,
        ]);

        if ($status === DocumentStatus::Transmitted) {
            return;
        }

        $t = (clone $t)->addHours(rand(8, 72));

        // Step 4 — Dean accepts or returns
        if ($status === DocumentStatus::ReturnedByDean) {
            DocumentWorkflow::create([
                'document_id' => $doc->id,
                'from_status' => DocumentStatus::Transmitted,
                'to_status'   => DocumentStatus::ReturnedByDean,
                'action'      => 'returned',
                'acted_by'    => $this->dean->id,
                'remarks'     => 'Incomplete supporting documents. Please attach the required annexes and resubmit through your program chair.',
                'created_at'  => $t,
            ]);
            return;
        }

        // Dean accepts
        DocumentWorkflow::create([
            'document_id' => $doc->id,
            'from_status' => DocumentStatus::Transmitted,
            'to_status'   => DocumentStatus::Accepted,
            'action'      => 'accepted',
            'acted_by'    => $this->dean->id,
            'remarks'     => null,
            'created_at'  => $t,
        ]);
    }
}

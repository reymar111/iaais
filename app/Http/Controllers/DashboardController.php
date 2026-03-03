<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentWorkflow;
use App\Models\Program;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    /**
     * Admin dashboard (ACTIS/Admin only).
     */
    public function admin(): Response
    {
        $total    = User::count();
        $active   = User::where('is_active', true)->count();
        $inactive = User::where('is_active', false)->count();

        $byRole = collect(UserRole::cases())->mapWithKeys(
            fn ($role) => [$role->value => User::where('role', $role)->count()]
        );

        $recentActivity = Activity::with(['causer', 'subject'])
            ->where('log_name', 'user')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn (Activity $a) => [
                'id'           => $a->id,
                'description'  => $a->description,
                'causer_name'  => $a->causer?->name ?? 'System',
                'subject_name' => $a->subject instanceof User ? $a->subject->name : 'Unknown',
                'subject_id'   => $a->subject_id,
                'created_at'   => $a->created_at->diffForHumans(),
            ]);

        $activePeriod = AcademicPeriod::where('is_active', true)->first();

        return Inertia::render('Admin/Dashboard', [
            'userStats' => [
                'total'    => $total,
                'active'   => $active,
                'inactive' => $inactive,
                'by_role'  => $byRole,
            ],
            'refStats' => [
                'departments'    => Department::count(),
                'programs'       => Program::count(),
                'active_period'  => $activePeriod?->full_label ?? 'None',
            ],
            'recentActivity' => $recentActivity,
        ]);
    }

    /**
     * Academic dashboard — delegates to role-specific builder.
     */
    public function index(): Response
    {
        /** @var User $user */
        $user = auth()->user();

        return match ($user->role) {
            UserRole::Dean         => $this->deanDashboard($user),
            UserRole::ProgramChair => $this->chairDashboard($user),
            UserRole::Faculty      => $this->facultyDashboard($user),
            default                => abort(403),
        };
    }

    // ── Private dashboard builders ─────────────────────────────────────────────

    private function deanDashboard(User $user): Response
    {
        $activePeriod = AcademicPeriod::where('is_active', true)->first();

        // Document counts
        $totalDocs    = Document::count();
        $semesterDocs = $activePeriod
            ? Document::where('academic_period_id', $activePeriod->id)->count()
            : 0;

        $transmitted    = Document::where('status', DocumentStatus::Transmitted)->count();
        $accepted       = Document::where('status', DocumentStatus::Accepted)->count();
        $returnedByDean = Document::where('status', DocumentStatus::ReturnedByDean)->count();

        // Submission compliance: unique faculty who submitted at least one doc this period
        $totalFaculty     = User::where('role', UserRole::Faculty)->count();
        $facultyUserIds   = User::where('role', UserRole::Faculty)->pluck('id');
        $submittedFaculty = $activePeriod
            ? Document::where('academic_period_id', $activePeriod->id)
                ->whereNotIn('status', [DocumentStatus::Draft->value])
                ->whereIn('uploaded_by', $facultyUserIds)
                ->distinct()
                ->count('uploaded_by')
            : 0;
        $compliancePct = $totalFaculty > 0
            ? (int) round(($submittedFaculty / $totalFaculty) * 100)
            : 0;

        // Recent workflow activity (last 15)
        $recentActivity = DocumentWorkflow::with(['actor', 'document'])
            ->latest()
            ->take(15)
            ->get()
            ->map(fn (DocumentWorkflow $w) => [
                'id'             => $w->id,
                'actor'          => $w->actor?->name ?? '—',
                'action'         => $w->action,
                'document_title' => $w->document?->title ?? '—',
                'document_id'    => $w->document_id,
                'to_status'      => $w->to_status?->label(),
                'remarks'        => $w->remarks,
                'created_at'     => $w->created_at->diffForHumans(),
            ]);

        // Bar charts: doc counts per program & per department for the active semester
        $semesterCounts = $activePeriod
            ? Document::where('academic_period_id', $activePeriod->id)
                ->groupBy('program_id')
                ->selectRaw('program_id, count(*) as cnt')
                ->pluck('cnt', 'program_id')
            : collect();

        $byProgram = Program::orderBy('code')->get()->map(fn (Program $p) => [
            'name'  => $p->code,
            'label' => $p->name,
            'count' => (int) ($semesterCounts->get($p->id, 0)),
        ]);

        // Aggregate program counts up to their parent department
        $byDepartment = Department::with('programs')->orderBy('code')->get()->map(fn (Department $d) => [
            'name'  => $d->code,
            'label' => $d->name,
            'count' => $d->programs->sum(fn (Program $p) => (int) ($semesterCounts->get($p->id, 0))),
        ]);

        return Inertia::render('Dashboard/DeanDashboard', [
            'stats' => [
                'total_docs'        => $totalDocs,
                'semester_docs'     => $semesterDocs,
                'transmitted'       => $transmitted,
                'accepted'          => $accepted,
                'returned_by_dean'  => $returnedByDean,
                'compliance_pct'    => $compliancePct,
                'total_faculty'     => $totalFaculty,
                'submitted_faculty' => $submittedFaculty,
            ],
            'recentActivity' => $recentActivity,
            'byDepartment'   => $byDepartment,
            'byProgram'      => $byProgram,
            'activePeriod'   => $activePeriod?->full_label ?? 'No active period',
        ]);
    }

    private function chairDashboard(User $user): Response
    {
        $activePeriod = AcademicPeriod::where('is_active', true)->first();
        $programId    = $user->program_id;

        $pendingReview   = Document::where('program_id', $programId)
            ->where('status', DocumentStatus::Submitted)
            ->count();
        $transmitted     = Document::where('program_id', $programId)
            ->where('status', DocumentStatus::Transmitted)
            ->count();
        $approvedByChair = Document::where('program_id', $programId)
            ->where('status', DocumentStatus::ApprovedByChair)
            ->count();

        $semesterTotal     = 0;
        $semesterSubmitted = 0;
        $semesterAccepted  = 0;

        if ($activePeriod && $programId) {
            $semesterTotal = Document::where('program_id', $programId)
                ->where('academic_period_id', $activePeriod->id)
                ->count();
            $semesterSubmitted = Document::where('program_id', $programId)
                ->where('academic_period_id', $activePeriod->id)
                ->whereNotIn('status', [DocumentStatus::Draft->value])
                ->count();
            $semesterAccepted = Document::where('program_id', $programId)
                ->where('academic_period_id', $activePeriod->id)
                ->where('status', DocumentStatus::Accepted)
                ->count();
        }

        return Inertia::render('Dashboard/ChairDashboard', [
            'stats' => [
                'pending_review'     => $pendingReview,
                'transmitted'        => $transmitted,
                'approved_by_chair'  => $approvedByChair,
                'semester_total'     => $semesterTotal,
                'semester_submitted' => $semesterSubmitted,
                'semester_accepted'  => $semesterAccepted,
            ],
            'activePeriod' => $activePeriod?->full_label ?? 'No active period',
            'program'      => $user->program?->name ?? '—',
        ]);
    }

    private function facultyDashboard(User $user): Response
    {
        $activePeriod = AcademicPeriod::where('is_active', true)->first();
        $myDocs       = Document::where('uploaded_by', $user->id)->latest()->get();

        $totalSubmissions = $myDocs->count();
        $semesterDocs     = $activePeriod
            ? $myDocs->where('academic_period_id', $activePeriod->id)->count()
            : 0;

        $byStatus = collect(DocumentStatus::cases())
            ->map(fn (DocumentStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'color' => $s->color(),
                'count' => $myDocs->filter(fn ($d) => $d->status === $s)->count(),
            ])
            ->filter(fn ($v) => $v['count'] > 0)
            ->values();

        $recentDocs = $myDocs->take(5)->map(fn (Document $d) => [
            'id'            => $d->id,
            'title'         => $d->title,
            'status'        => $d->status->value,
            'status_label'  => $d->status->label(),
            'status_color'  => $d->status->color(),
            'updated_at'    => $d->updated_at->diffForHumans(),
            'action_needed' => match ($d->status) {
                DocumentStatus::Draft           => 'Ready to submit',
                DocumentStatus::ReturnedByChair,
                DocumentStatus::ReturnedByDean  => 'Revision needed — resubmit',
                default                         => null,
            },
        ]);

        return Inertia::render('Dashboard/FacultyDashboard', [
            'stats' => [
                'total'         => $totalSubmissions,
                'this_semester' => (int) $semesterDocs,
            ],
            'byStatus'     => $byStatus,
            'recentDocs'   => $recentDocs,
            'activePeriod' => $activePeriod?->full_label ?? 'No active period',
        ]);
    }
}

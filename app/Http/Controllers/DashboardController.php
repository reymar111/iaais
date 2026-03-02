<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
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
        // User counts
        $total    = User::count();
        $active   = User::where('is_active', true)->count();
        $inactive = User::where('is_active', false)->count();

        $byRole = collect(UserRole::cases())->mapWithKeys(
            fn ($role) => [$role->value => User::where('role', $role)->count()]
        );

        // Last 10 user-related activity entries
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

        return Inertia::render('Admin/Dashboard', [
            'userStats' => [
                'total'    => $total,
                'active'   => $active,
                'inactive' => $inactive,
                'by_role'  => $byRole,
            ],
            'recentActivity' => $recentActivity,
        ]);
    }

    /**
     * Academic dashboard — renders different page based on the user's role.
     */
    public function index(): Response
    {
        $user = auth()->user();

        return match ($user->role) {
            UserRole::Dean         => Inertia::render('Dashboard/DeanDashboard'),
            UserRole::ProgramChair => Inertia::render('Dashboard/ChairDashboard'),
            UserRole::Faculty      => Inertia::render('Dashboard/FacultyDashboard'),
            default                => abort(403),
        };
    }
}

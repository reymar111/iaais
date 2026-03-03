<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::with('program.department')
            ->when(request('search'), fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            }))
            ->when(request('role'), fn ($q, $r) => $q->where('role', $r))
            ->when(request('program_id'), fn ($q, $p) => $q->where('program_id', $p))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users'    => $users,
            'programs' => Program::with('department')->orderBy('name')->get(['id', 'name', 'code', 'department_id']),
            'roles'    => collect(UserRole::cases())->map(fn ($r) => [
                'value' => $r->value,
                'label' => $r->label(),
            ]),
            'filters' => request()->only(['search', 'role', 'program_id']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Users/Create', [
            'programs' => Program::with('department')->orderBy('name')->get(['id', 'name', 'code', 'department_id']),
            'roles'    => collect(UserRole::cases())->map(fn ($r) => [
                'value' => $r->value,
                'label' => $r->label(),
            ]),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (in_array($data['role'], [UserRole::Admin->value, UserRole::Dean->value], true)) {
            $data['program_id'] = null;
        }

        $user = User::create($data);
        $user->syncRoles($data['role']);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->withProperties(['role' => $data['role']])
            ->log('User account created');

        return redirect()->route('admin.users.index')
            ->with('success', "User \"{$user->name}\" has been created.");
    }

    public function show(User $user): Response
    {
        return Inertia::render('Admin/Users/Show', [
            'user' => $user->load('program.department'),
        ]);
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Admin/Users/Edit', [
            'user'     => $user->load('program.department'),
            'programs' => Program::with('department')->orderBy('name')->get(['id', 'name', 'code', 'department_id']),
            'roles'    => collect(UserRole::cases())->map(fn ($r) => [
                'value' => $r->value,
                'label' => $r->label(),
            ]),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (in_array($data['role'], [UserRole::Admin->value, UserRole::Dean->value], true)) {
            $data['program_id'] = null;
        }

        $user->update($data);
        $user->syncRoles($data['role']);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->log('User account updated');

        return redirect()->route('admin.users.index')
            ->with('success', "User \"{$user->name}\" has been updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        // Soft-delete via is_active flag — never hard delete
        $user->update(['is_active' => false]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->log('User account deactivated');

        return back()->with('success', "User \"{$user->name}\" has been deactivated.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $tempPassword = Str::random(12);

        // The 'password' cast handles hashing automatically
        $user->update(['password' => $tempPassword]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->log('User password reset');

        return back()->with('success', "Password for \"{$user->name}\" has been reset. Temporary password: {$tempPassword}");
    }
}

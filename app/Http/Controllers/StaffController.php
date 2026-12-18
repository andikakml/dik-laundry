<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Http\Requests\Staff\UpdateStaffRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, ['admin', 'staff'], true), fn ($query) => $query->where('role', $role))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('staff.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'roles' => UserRole::cases(),
        ]);
    }

    public function create(): View
    {
        return view('staff.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->activityLogService->log(
            action: 'staff.created',
            description: "Menambahkan akun {$user->role->label()}: {$user->name} ({$user->email}).",
            subject: $user,
        );

        return redirect()->route('staff.index')
            ->with('success', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $staff): View
    {
        return view('staff.edit', [
            'staff' => $staff,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateStaffRequest $request, User $staff): RedirectResponse
    {
        $validated = $request->validated();
        $isSelf = $request->user()->is($staff);

        if ($isSelf && ! $request->boolean('is_active')) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if ($isSelf && $validated['role'] !== UserRole::Admin->value) {
            return back()
                ->withInput()
                ->withErrors(['role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.']);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $staff->update($payload);

        $this->activityLogService->log(
            action: 'staff.updated',
            description: "Memperbarui akun {$staff->name} ({$staff->role->label()}).",
            subject: $staff,
        );

        return redirect()->route('staff.index')
            ->with('success', "Data akun {$staff->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $staff): RedirectResponse
    {
        if ($request->user()->is($staff)) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $staff->update([
            'is_active' => ! $staff->is_active,
        ]);

        $statusLabel = $staff->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->activityLogService->log(
            action: 'staff.toggled',
            description: "Akun {$staff->name} {$statusLabel}.",
            subject: $staff,
        );

        return back()->with('success', "Akun {$staff->name} berhasil {$statusLabel}.");
    }
}

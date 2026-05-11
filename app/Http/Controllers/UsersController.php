<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsersController extends Controller
{
    public function __construct(private readonly AuditServiceInterface $audit) {}

    // -------------------------------------------------------------------------
    // Listing
    // -------------------------------------------------------------------------

    public function index(Request $request): View|JsonResponse
    {
        $users = User::query()
            ->with('roles')
            ->orderBy('name')
            ->paginate(25);

        if ($request->expectsJson()) {
            return response()->json($users);
        }

        $roles = Role::query()->orderBy('name')->get();

        return view('users.index', compact('users', 'roles'));
    }

    // -------------------------------------------------------------------------
    // Create
    // -------------------------------------------------------------------------

    public function create(): View
    {
        $roles = Role::query()->orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'    => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', 'string', 'exists:roles,slug'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = User::query()->create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'password'  => Hash::make($data['password']),
            'is_active' => $data['is_active'] ?? true,
        ]);

        $role = Role::query()->where('slug', $data['role'])->firstOrFail();
        $user->roles()->sync([$role->id]);

        $this->audit->log(
            action:     'user.created',
            entityType: User::class,
            entityId:   $user->id,
            meta:       ['name' => $user->name, 'email' => $user->email, 'role' => $data['role']],
            actorId:    $request->user()?->id,
        );

        if ($request->expectsJson()) {
            return response()->json($user->load('roles'), 201);
        }

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} created successfully.");
    }

    // -------------------------------------------------------------------------
    // Edit / Update
    // -------------------------------------------------------------------------

    public function edit(User $user): View
    {
        $user->load('roles');
        $roles = Role::query()->orderBy('name')->get();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone'     => ['nullable', 'string', 'max:40'],
            'password'  => ['nullable', 'string', 'min:8', 'confirmed'],
            'role'      => ['required', 'string', 'exists:roles,slug'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user->name      = $data['name'];
        $user->email     = $data['email'];
        $user->phone     = $data['phone'] ?? null;
        $user->is_active = $data['is_active'] ?? $user->is_active;

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        $role = Role::query()->where('slug', $data['role'])->firstOrFail();
        $user->roles()->sync([$role->id]);

        $this->audit->log(
            action:     'user.updated',
            entityType: User::class,
            entityId:   $user->id,
            meta:       ['name' => $user->name, 'email' => $user->email, 'role' => $data['role']],
            actorId:    $request->user()?->id,
        );

        if ($request->expectsJson()) {
            return response()->json($user->load('roles'));
        }

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} updated.");
    }

    // -------------------------------------------------------------------------
    // Toggle active status
    // -------------------------------------------------------------------------

    public function toggleActive(User $user, Request $request): RedirectResponse|JsonResponse
    {
        // Prevent admin from deactivating themselves.
        if ($user->id === $request->user()?->id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
            }

            return redirect()->back()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $action = $user->is_active ? 'user.activated' : 'user.deactivated';

        $this->audit->log(
            action:     $action,
            entityType: User::class,
            entityId:   $user->id,
            meta:       ['name' => $user->name, 'is_active' => $user->is_active],
            actorId:    $request->user()?->id,
        );

        if ($request->expectsJson()) {
            return response()->json($user);
        }

        $status = $user->is_active ? 'activated' : 'deactivated';

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} {$status}.");
    }

    // -------------------------------------------------------------------------
    // Audit trail browsing (E — admin only)
    // -------------------------------------------------------------------------

    public function auditTrail(Request $request): View|JsonResponse
    {
        $query = \App\Models\AuditLog::query()
            ->with('actor')
            ->latest();

        if ($request->filled('action')) {
            $query->where('action', 'like', '%' . $request->string('action') . '%');
        }

        if ($request->filled('actor')) {
            $query->whereHas('actor', fn ($q) => $q->where('name', 'like', '%' . $request->string('actor') . '%'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to'));
        }

        $logs = $query->paginate(50);

        if ($request->expectsJson()) {
            return response()->json($logs);
        }

        return view('users.audit', compact('logs'));
    }
}

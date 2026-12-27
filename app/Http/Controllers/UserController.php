<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\UserRequest;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $query = User::query()->with('role');
        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }
        if ($roleId = $request->query('role')) {
            $query->where('role_id', (int) $roleId);
        }
        if (($status = $request->query('status')) === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return view('users.index', [
            'users' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'roles' => Role::query()->orderBy('id')->get(),
            'filters' => ['q' => $search ?? '', 'role' => (string) $request->query('role', ''), 'status' => (string) $request->query('status', '')],
        ]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User(['is_active' => true]), 'roles' => Role::query()->orderBy('id')->get(), 'customers' => Customer::query()->whereDoesntHave('user')->orderBy('name')->get()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role_id' => $data['role_id'],
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'password' => $data['password'],
            'customer_id' => $data['customer_id'] ?? null,
        ]);
        $this->logger->log('user.created', 'Pengguna '.$user->email.' dibuat dengan peran '.$user->role?->slug.'.', $user);

        return redirect()->route('users.index')->with('success', 'Pengguna '.$user->name.' berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return view('users.form', ['user' => $user, 'roles' => Role::query()->orderBy('id')->get(), 'customers' => Customer::query()->where(fn ($query) => $query->whereDoesntHave('user')->orWhereKey($user->customer_id))->orderBy('name')->get()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $newRoleId = (int) $data['role_id'];
        $newActive = (bool) ($data['is_active'] ?? false);

        if ($user->id === $request->user()->id) {
            if (! $newActive) {
                throw new BusinessRuleException('Anda tidak dapat menonaktifkan akun sendiri.');
            }
            if ($user->isOwner() && $newRoleId !== $user->role_id) {
                throw new BusinessRuleException('Anda tidak dapat mengubah peran akun sendiri.');
            }
        }
        if ($user->isOwner() && $user->is_active && ($newRoleId !== $user->role_id || ! $newActive)) {
            $otherOwners = User::query()->where('role_id', $user->role_id)->where('id', '!=', $user->id)->where('is_active', true)->exists();
            if (! $otherOwners) {
                throw new BusinessRuleException('Sistem harus memiliki minimal satu owner aktif.');
            }
        }

        DB::transaction(function () use ($user, $data, $newRoleId, $newActive) {
            $attributes = [
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'role_id' => $newRoleId,
                'customer_id' => $data['customer_id'] ?? null,
                'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
                'is_active' => $newActive,
            ];
            if (filled($data['password'] ?? null)) {
                $attributes['password'] = $data['password'];
            }
            $user->update($attributes);
            $this->logger->log('user.updated', 'Data pengguna '.$user->email.' diperbarui.', $user, ['role_id' => $newRoleId, 'is_active' => $newActive]);
        });

        return redirect()->route('users.index')->with('success', 'Data pengguna '.$user->name.' berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            throw new BusinessRuleException('Anda tidak dapat menonaktifkan akun sendiri.');
        }
        if ($user->isOwner() && $user->is_active) {
            $otherOwners = User::query()->where('role_id', $user->role_id)->where('id', '!=', $user->id)->where('is_active', true)->exists();
            if (! $otherOwners) {
                throw new BusinessRuleException('Sistem harus memiliki minimal satu owner aktif.');
            }
        }
        $user->update(['is_active' => ! $user->is_active]);
        $this->logger->log(
            $user->is_active ? 'user.activated' : 'user.deactivated',
            'Pengguna '.$user->email.' '.($user->is_active ? 'diaktifkan' : 'dinonaktifkan').'.',
            $user
        );

        return back()->with('success', 'Status pengguna '.$user->name.' diperbarui.');
    }
}

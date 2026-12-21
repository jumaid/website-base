<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\UserStoreRequest;
use App\Http\Requests\Management\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $role = $request->string('role')->toString();

        $users = User::query()
            ->with('roles:id,name')
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"))
            ->when($role !== '', fn ($query) => $query->role($role))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_backend_user' => $user->is_backend_user,
                'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('name')->values(),
                'created_at' => $user->created_at?->toIso8601String(),
            ]);

        return Inertia::render('management/Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
            'roles' => Role::query()->orderBy('name')->pluck('name')->values(),
        ]);
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_backend_user' => $data['is_backend_user'],
            'is_active' => $data['is_active'],
        ]);

        $user->syncRoles($data['roles']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('management.users.show', $user);
    }

    public function show(User $user): Response
    {
        $user->load('roles:id,name');

        return Inertia::render('management/Users/Show', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_backend_user' => $user->is_backend_user,
                'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('name')->values(),
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
            ],
            'roles' => Role::query()->orderBy('name')->pluck('name')->values(),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'is_backend_user' => $data['is_backend_user'],
            'is_active' => $data['is_active'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);
        $user->syncRoles($data['roles']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return redirect()->back(302, [], route('management.users.index'));
    }

    public function destroy(User $user, Request $request): RedirectResponse
    {
        if ($request->user()?->is($user)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('You cannot delete your own account.')]);

            return back();
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return to_route('management.users.index');
    }

    public function toggleActivation(User $user): RedirectResponse
    {
        if ($user->is_active) {
            $user->deactivate();
        } else {
            $user->activate();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User activation status updated.')]);

        return back();
    }

    public function revokeSessions(User $user, Request $request): RedirectResponse
    {
        $revokedCount = $user->revokeSessions($request->session()->getId());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => trans_choice('{1} :count session revoked.|[2,*] :count sessions revoked.', $revokedCount, ['count' => $revokedCount]),
        ]);

        return back();
    }
}

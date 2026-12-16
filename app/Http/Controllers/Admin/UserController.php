<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * List accounts, with optional name, email, role, and status filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim(mb_substr($request->string('search')->toString(), 0, 100));
        $role = UserRole::tryFrom($request->string('role')->toString());
        $status = UserStatus::tryFrom($request->string('status')->toString());

        $accounts = User::query()
            ->withCount('createdExpenses')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function (Builder $query) use ($like): void {
                    $query->where('name', 'like', $like)->orWhere('email', 'like', $like);
                });
            })
            ->when($role instanceof UserRole, function (Builder $query) use ($role): void {
                $query->where('role', $role);
            })
            ->when($status instanceof UserStatus, function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'accounts' => $accounts,
            'search' => $search,
            'role' => $role?->value ?? '',
            'status' => $status?->value ?? '',
            'roles' => UserRole::cases(),
            'statuses' => UserStatus::cases(),
        ]);
    }

    /**
     * Show the form for creating an account.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'account' => new User,
        ]);
    }

    /**
     * Store a newly created account.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        User::query()->create($request->safe()->only(['name', 'email', 'password', 'role', 'status']));

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Account created.');
    }

    /**
     * Show the form for editing an account.
     */
    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', [
            'account' => $user,
        ]);
    }

    /**
     * Update the given account.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $attributes = $request->safe()->only(['name', 'email', 'role', 'status']);

        if ($request->safe()->has('password')) {
            $attributes['password'] = $request->validated('password');
        }

        $user->update($attributes);

        if (! $user->isActive()) {
            $this->forgetSessions($user);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Account updated.');
    }

    /**
     * Delete an unused account, or deactivate one that recorded expenses.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if ($request->user()?->is($user)) {
            return $this->warn('You cannot delete the account you are signed in with.');
        }

        if ($user->isOnlyActiveSuperAdmin()) {
            return $this->warn($user->name.' is the last active super admin, so the account was kept.');
        }

        if ($user->createdExpenses()->withTrashed()->exists()) {
            $user->update(['status' => UserStatus::Inactive]);
            $this->forgetSessions($user);

            return $this->warn($user->name.' has recorded expenses, so the account was marked inactive instead of deleted.');
        }

        $name = $user->name;
        $this->forgetSessions($user);
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', $name.' deleted.');
    }

    private function warn(string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.users.index')
            ->with('status', $message)
            ->with('status_level', 'warning');
    }

    private function forgetSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::with('role')->orderByDesc('is_active')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $user = new User;
        $user->is_active = true;

        return $this->form($user);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->save(new User, $request);

        return redirect()->route('users.index')->with('status', "User {$user->name} added.");
    }

    public function edit(User $user): View
    {
        return $this->form($user);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->save($user, $request);

        return redirect()->route('users.index')->with('status', "User {$user->name} updated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', "You can't delete your own account.");
        }
        if ($user->stockIns()->exists() || $user->stockOuts()->exists()) {
            return back()->with('error', "{$user->name} has recorded stock movements, so the account is kept for history. Deactivate it instead.");
        }

        $user->delete();

        return redirect()->route('users.index')->with('status', "User {$user->name} deleted.");
    }

    /** role_id and is_active are not fillable, so they are set explicitly here. */
    private function save(User $user, UserRequest $request): User
    {
        $user->fill($request->safe()->only(['name', 'email']));
        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }
        $user->role()->associate($request->validated('role_id'));
        $user->is_active = $request->boolean('is_active');
        $user->save();

        return $user;
    }

    private function form(User $user): View
    {
        return view('users.form', [
            'user' => $user,
            'roles' => Role::orderBy('id')->get(),
            'isSelf' => $user->exists && $user->is(auth()->user()),
        ]);
    }
}

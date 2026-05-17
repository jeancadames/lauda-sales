<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderByRaw("FIELD(role, 'owner','admin','seller','clerk','cashier')")
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role?->value,
                'role_label' => $u->role?->label(),
                'is_active' => $u->is_active,
                'is_owner' => $u->isOwner(),
                'is_me' => $u->id === $request->user()->id,
            ]);

        return Inertia::render('settings/Users/Index', [
            'users' => $users,
            'roles' => array_map(
                fn (UserRole $r) => ['value' => $r->value, 'label' => $r->label(), 'description' => $r->description()],
                UserRole::selectable(),
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(array_column(UserRole::selectable(), 'value'))],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        // Regla: un usuario no puede pertenecer a más de una empresa.
        $emailExists = User::withoutGlobalScopes()
            ->where('email', $validated['email'])
            ->exists();

        if ($emailExists) {
            return back()->withErrors([
                'email' => 'Este correo ya está registrado en otra empresa.',
            ])->withInput();
        }

        User::create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Usuario creado.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users')
                    ->where('tenant_id', $request->user()->tenant_id)
                    ->ignore($user->id),
            ],
            'role' => [
                'required',
                Rule::in(
                    $user->isOwner()
                        ? ['owner']
                        : array_column(UserRole::selectable(), 'value')
                ),
            ],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', Password::defaults(), 'confirmed'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return back()->with('success', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return back()->with('success', 'Usuario eliminado.');
    }

    /**
     * Helper - emula authorize() del trait AuthorizesRequests.
     *
     * @param  string  $ability
     * @param  mixed   $arguments
     */
    protected function authorize(string $ability, $arguments): void
    {
        if (! \Illuminate\Support\Facades\Gate::allows($ability, $arguments)) {
            abort(403);
        }
    }
}

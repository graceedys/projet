<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\Chamber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserWebController extends Controller
{
    protected function viewData(Request $request, array $data = []): array
    {
        return array_merge($data, [
            'profileRole' => $request->input('as_role', 'president'),
            'roles' => class_exists(Role::class) ? Role::orderBy('name')->get() : collect(),
            'chambers' => Chamber::orderBy('name')->get(),
        ]);
    }

    public function index(Request $request)
    {
        return view('references.users.index', $this->viewData($request, [
            'rows' => User::orderBy('first_name')->orderBy('last_name')->paginate(15)->withQueryString(),
            'pageTitle' => 'Utilisateurs',
        ]));
    }

    public function create(Request $request)
    {
        return view('references.users.create', $this->viewData($request, [
            'pageTitle' => 'Nouvel utilisateur',
        ]));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role_id' => ['nullable', 'integer'],
            'chamber_id' => ['nullable', 'integer'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        User::create($validated);

        return redirect()->route('references.users.index', $request->query())
            ->with('success', 'Utilisateur créé avec succès.');
    }

    public function edit(Request $request, User $user)
    {
        return view('references.users.edit', $this->viewData($request, [
            'pageTitle' => 'Modifier utilisateur',
            'row' => $user,
        ]));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'role_id' => ['nullable', 'integer'],
            'chamber_id' => ['nullable', 'integer'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('references.users.index', $request->query())
            ->with('success', 'Utilisateur modifié avec succès.');
    }

    public function destroy(Request $request, User $user)
    {
        $user->delete();

        return redirect()->route('references.users.index', $request->query())
            ->with('success', 'Utilisateur supprimé avec succès.');
    }
}
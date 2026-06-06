<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Person;
use Illuminate\Http\Request;

class PersonWebController extends Controller
{
    protected function viewData(Request $request, array $data = []): array
    {
        return array_merge($data, [
            'profileRole' => $request->input('as_role', 'president'),
        ]);
    }

    public function index(Request $request)
    {
        return view('references.persons.index', $this->viewData($request, [
            'rows' => Person::orderBy('organization_name')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->paginate(15)
                ->withQueryString(),
        ]));
    }

    public function create(Request $request)
    {
        return view('references.persons.create', $this->viewData($request));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'person_type' => ['required', 'string', 'max:30'],
            'reference_category' => ['nullable', 'string', 'max:30'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'other_names' => ['nullable', 'string', 'max:255'],
            'organization_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        Person::create($validated);

        return redirect()
            ->route('references.persons.index', $request->query())
            ->with('success', 'Personne créée avec succès.');
    }

    public function edit(Request $request, Person $person)
    {
        return view('references.persons.edit', $this->viewData($request, [
            'row' => $person,
        ]));
    }

    public function update(Request $request, Person $person)
    {
        $validated = $request->validate([
            'person_type' => ['required', 'string', 'max:30'],
            'reference_category' => ['nullable', 'string', 'max:30'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'other_names' => ['nullable', 'string', 'max:255'],
            'organization_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $person->update($validated);

        return redirect()
            ->route('references.persons.index', $request->query())
            ->with('success', 'Personne modifiée avec succès.');
    }

    public function destroy(Request $request, Person $person)
    {
        $person->delete();

        return redirect()
            ->route('references.persons.index', $request->query())
            ->with('success', 'Personne supprimée avec succès.');
    }
}
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use Illuminate\Http\Request;

class ChamberWebController extends Controller
{
    protected function layoutData(Request $request, array $data = []): array
    {
        return array_merge($data, [
            'profileRole' => $request->input('as_role', 'president'),
        ]);
    }

    public function index(Request $request)
    {
        return view('references.chambers.index', $this->layoutData($request, [
            'rows' => Chamber::orderBy('name')->paginate(15)->withQueryString(),
            'pageTitle' => 'Référentiel des chambres',
        ]));
    }

    public function create(Request $request)
    {
        return view('references.chambers.create', $this->layoutData($request, [
            'pageTitle' => 'Nouvelle chambre',
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $data['code'] = \Illuminate\Support\Str::slug($data['name'], '_');
        $data['is_active'] = true;

        Chamber::create($data);

        return redirect()
            ->route('references.chambers.index', $request->query())
            ->with('success', 'Chambre créée avec succès.');
    }

    public function edit(Request $request, Chamber $chamber)
    {
        return view('references.chambers.edit', $this->layoutData($request, [
            'row' => $chamber,
            'pageTitle' => 'Modifier la chambre',
        ]));
    }

    public function update(Request $request, Chamber $chamber)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $data['code'] = \Illuminate\Support\Str::slug($data['name'], '_');
        $data['is_active'] = true;

        $chamber->update($data);

        return redirect()
            ->route('references.chambers.index', $request->query())
            ->with('success', 'Chambre mise à jour.');
    }

    public function destroy(Request $request, Chamber $chamber)
    {
        $chamber->delete();

        return redirect()
            ->route('references.chambers.index', $request->query())
            ->with('success', 'Chambre supprimée.');
    }
}
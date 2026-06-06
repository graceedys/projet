<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LegalMatter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LegalMatterWebController extends Controller
{
    protected function layoutData(Request $request, array $data = []): array
    {
        return array_merge($data, [
            'profileRole' => $request->input('as_role', 'president'),
        ]);
    }

    public function index(Request $request)
    {
        return view('references.legal-matters.index', $this->layoutData($request, [
            'rows' => LegalMatter::orderBy('name')->paginate(15)->withQueryString(),
            'pageTitle' => 'Référentiel des matières',
        ]));
    }

    public function create(Request $request)
    {
        return view('references.legal-matters.create', $this->layoutData($request, [
            'pageTitle' => 'Nouvelle matière',
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:legal_matters,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $data['code'] = $data['code'] ?: Str::slug($data['name'], '_');
        $data['is_active'] = true;

        LegalMatter::create($data);

        return redirect()
            ->route('references.legal-matters.index', $request->query())
            ->with('success', 'Matière créée avec succès.');
    }

    public function edit(Request $request, LegalMatter $legal_matter)
    {
        return view('references.legal-matters.edit', $this->layoutData($request, [
            'row' => $legal_matter,
            'pageTitle' => 'Modifier la matière',
        ]));
    }

    public function update(Request $request, LegalMatter $legal_matter)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:legal_matters,code,' . $legal_matter->id],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $data['code'] = $data['code'] ?? Str::slug($data['name'], '_');
        $data['is_active'] = true;

        $legal_matter->update($data);

        return redirect()
            ->route('references.legal-matters.index', $request->query())
            ->with('success', 'Matière mise à jour.');
    }

    public function destroy(Request $request, LegalMatter $legal_matter)
    {
        $legal_matter->delete();

        return redirect()
            ->route('references.legal-matters.index', $request->query())
            ->with('success', 'Matière supprimée.');
    }
}
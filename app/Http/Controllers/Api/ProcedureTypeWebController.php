<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProcedureType;
use Illuminate\Http\Request;

class ProcedureTypeWebController extends Controller
{
    protected function viewData(Request $request, array $data = []): array
    {
        return array_merge($data, [
            'profileRole' => $request->input('as_role', 'president'),
        ]);
    }

    public function index(Request $request)
    {
        return view('references.procedure-types.index', $this->viewData($request, [
            'rows' => ProcedureType::orderBy('name')->paginate(15)->withQueryString(),
            'pageTitle' => 'Types de procédure',
        ]));
    }

    public function create(Request $request)
    {
        return view('references.procedure-types.create', $this->viewData($request, [
            'pageTitle' => 'Nouveau type de procédure',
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



    public function edit(Request $request, ProcedureType $procedure_type)
    {
        return view('references.procedure-types.edit', $this->viewData($request, [
            'pageTitle' => 'Modifier type de procédure',
            'row' => $procedure_type,
        ]));
    }

    public function update(Request $request, LegalMatter $legal_matter)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:legal_matters,code,' . $legal_matter->id],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $data['code'] = $data['code'] ?: Str::slug($data['name'], '_');
        $data['is_active'] = true;

        $legal_matter->update($data);

        return redirect()
            ->route('references.legal-matters.index', $request->query())
            ->with('success', 'Matière mise à jour.');
    }

    public function destroy(Request $request, ProcedureType $procedure_type)
    {
        $procedure_type->delete();

        return redirect()->route('references.procedure-types.index', $request->query())
            ->with('success', 'Type de procédure supprimé avec succès.');
    }
}
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkflowTransition;
use Illuminate\Http\Request;

class AuditTrailController extends Controller
{
    public function index(Request $request)
    {
        $query = WorkflowTransition::with([
            'courtCase',
            'performedByUser',
        ]);

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('court_case_id')) {
            $query->where('court_case_id', $request->court_case_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('changed_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('changed_at', '<=', $request->date_to);
        }

        $rows = $query
            ->latest('changed_at')
            ->paginate(30)
            ->withQueryString();

        return view('audit.index', [
            'pageTitle' => 'Journal d’activité',
            'rows' => $rows,
        ]);
    }
}
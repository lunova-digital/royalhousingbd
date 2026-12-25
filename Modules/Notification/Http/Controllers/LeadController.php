<?php

namespace Modules\Notification\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Notification\Models\Lead;

/** The admin's contact messages, under /api/admin/leads. */
class LeadController
{
    public function index(Request $request): JsonResponse
    {
        $query = Lead::query()->orderByDesc('id');
        if ($request->query('filter') === 'new') {
            $query->where('status', 'new');
        }
        $page = $query->paginate(max(1, min(100, (int) $request->query('per_page', 50))));

        return response()->json(['leads' => $page->items(), 'total' => $page->total(), 'new' => Lead::query()->where('status', 'new')->count()]);
    }

    public function update(Request $request, Lead $lead): JsonResponse
    {
        $lead->update($request->validate(['status' => ['required', Rule::in(Lead::STATUSES)]]));

        return response()->json(['lead' => $lead, 'new' => Lead::query()->where('status', 'new')->count()]);
    }

    public function destroy(Lead $lead): JsonResponse
    {
        $lead->delete();

        return response()->json(['new' => Lead::query()->where('status', 'new')->count()]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Models\Lead;
use App\Models\Portal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controller;

class LeadController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:Read Lead')->only(['index', 'show']);
        $this->middleware('permission:Create Lead')->only(['create', 'store']);
        $this->middleware('permission:Edit Lead')->only(['edit', 'update']);
        $this->middleware('permission:Delete Lead')->only(['destroy', 'bulkDestroy']);
    }

    public function create()
    {
        $portals  = Portal::active()->orderBy('name')->pluck('name');
        $profiles = FreelancerProfile::active()->orderBy('name')->pluck('name');

        return view('leads.create', compact('portals', 'profiles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'job_title'       => ['required', 'string', 'max:255'],
            'job_description' => ['nullable', 'string'],
            'client_name'     => ['required', 'string', 'max:255'],
            'portal'          => ['required', 'string', 'max:100'],
            'profile'         => ['required', 'string', 'max:100'],
            'type'            => ['required', Rule::in(Lead::allowedTypes())],
            'budget'          => ['nullable', 'numeric', 'min:0'],
            'priority'        => ['nullable', Rule::in(['low', 'medium', 'high'])],
        ]);

        Lead::create([
            ...$data,
            'status'     => 'lead',
            'created_by' => optional($request->user())->id,
        ]);

        // Adjust this route name if your kanban route is different
        return redirect()->route('kanban.index')->with('success', 'Lead created.');
    }

    public function show(Lead $lead)
    {
        $lead->load(['techManager:id,name', 'statusChanges.changer:id,name', 'leadCreatedBy:id,name']);

        $leadstatuschanges = $lead->statusChanges()
            ->with(['changer:id,name', 'lead:id'])
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'ok'   => true,
            'lead' => [
                'id'                => $lead->id,
                'job_title'         => $lead->job_title,
                'job_description'   => $lead->job_description,
                'client_name'       => $lead->client_name,
                'portal'            => $lead->portal,
                'profile'           => $lead->profile,
                'type'              => $lead->type,
                'status'            => $lead->status,
                'budget'   => $lead->budget,
                'priority' => $lead->priority,
                'tech_manager_id'   => $lead->tech_manager_id,
                'tech_manager_name' => optional($lead->techManager)->name,
                'status_changes'    => $leadstatuschanges->map(function ($c) {
                    return [
                        'from_status' => $c->from_status,
                        'to_status'   => $c->to_status,
                        'remark'      => $c->remark,
                        'changed_by'  => [
                            'id'   => $c->changer->id ?? null,
                            'name' => $c->changer->name ?? null,
                        ],
                        'created_at'  => $c->created_at,
                    ];
                })->values(),
                'created_by' => [
                    'id'   => optional($lead->leadCreatedBy)->id,
                    'name' => optional($lead->leadCreatedBy)->name,
                ],
            ],
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'job_title'       => ['required', 'string', 'max:255'],
            'job_description' => ['nullable', 'string'],
            'client_name'     => ['required', 'string', 'max:255'],
            'portal'          => ['required', 'string', 'max:100'],
            'profile'         => ['required', 'string', 'max:100'],
            'type'            => ['required', Rule::in(Lead::allowedTypes())],
            'tech_manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'budget'          => ['nullable', 'numeric', 'min:0'],
            'priority'        => ['nullable', Rule::in(['low', 'medium', 'high'])],
        ]);

        $lead->update($data);
        $lead->load('techManager:id,name');

        return response()->json([
            'ok'   => true,
            'lead' => [
                'id'                => $lead->id,
                'job_title'         => $lead->job_title,
                'job_description'   => $lead->job_description,
                'client_name'       => $lead->client_name,
                'portal'            => $lead->portal,
                'profile'           => $lead->profile,
                'type'              => $lead->type,
                'budget'            => $lead->budget,
                'priority'          => $lead->priority,
                'status'            => $lead->status,
                'tech_manager_id'   => $lead->tech_manager_id,
                'tech_manager_name' => optional($lead->techManager)->name,
            ],
            'message' => 'Lead updated',
        ]);
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();
        return response()->json(['ok' => true]);
    }

    public function bulkDestroy(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['ok' => false, 'message' => 'No leads selected.'], 422);
        }

        Lead::whereIn('id', $ids)->delete();
        return response()->json(['ok' => true, 'deleted' => $ids]);
    }
}

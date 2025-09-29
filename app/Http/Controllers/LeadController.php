<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Models\Lead;
use App\Models\Portal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controller;

class LeadController extends controller
{
    
    public function __construct()
    {
        $this->middleware('permission:Read Lead')->only(['index','show']);
        $this->middleware('permission:Create Lead')->only(['create','store']);
        $this->middleware('permission:Edit Lead')->only(['edit','update']);
        $this->middleware('permission:Delete Lead')->only(['destroy']);
    }

    public function create()
    {
        $portals = Portal::active()->orderBy('name')->pluck('name');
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
            'profile'          => ['required', 'string', 'max:100'],
            'type'            => ['required', Rule::in(Lead::allowedTypes())], // <-- radio
        ]);

        Lead::create([
            ...$data,
            'status'     => 'lead',
            'created_by' => optional($request->user())->id,
        ]);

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
            'ok' => true,
            'lead' => [
                'id' => $lead->id,
                'job_title' => $lead->job_title,
                'job_description' => $lead->job_description,
                'client_name' => $lead->client_name,
                'portal' => $lead->portal,
                'profile' => $lead->profile,
                'type' => $lead->type,
                'status' => $lead->status,
                'tech_manager_id' => $lead->tech_manager_id,
                'tech_manager_name' => optional($lead->techManager)->name,
                'status_changes' => $leadstatuschanges->map(function ($statusChange) {
                    return [
                        'from_status' => $statusChange->from_status,
                        'to_status' => $statusChange->to_status,
                        'remark' => $statusChange->remark,  // Accessing remark from LeadStatusChange
                        'changed_by' => [
                            'id' => $statusChange->changer->id,
                            'name' => $statusChange->changer->name,
                        ],
                        'created_at' => $statusChange->created_at,
                    ];
                }),
                'created_by' => [
                    'id' => optional($lead->leadCreatedBy)->id,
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
            'profile'          => ['required', 'string', 'max:100'],
            'type'            => ['required', Rule::in(Lead::allowedTypes())],
            'tech_manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $lead->update($data);

        if ($request->wantsJson()) {
            $lead->load('techManager:id,name');
            return response()->json([
                'ok' => true,
                'lead' => [
                    'id' => $lead->id,
                    'job_title' => $lead->job_title,
                    'job_description' => $lead->job_description,
                    'client_name' => $lead->client_name,
                    'portal' => $lead->portal,
                    'profile' => $lead->profile,
                    'type' => $lead->type,
                    'status' => $lead->status,
                    'tech_manager_id' => $lead->tech_manager_id,
                    'tech_manager_name' => optional($lead->techManager)->name,
                ],
                'message' => 'Lead updated',
            ]);
        }

        return back()->with('success', 'Lead updated');
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\LeadStatusChange;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Portal;
use App\Models\FreelancerProfile;
use Illuminate\Routing\Controller;

class LeadKanbanController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:Read Kanban')->only(['index']);
        $this->middleware('permission:Edit kanban')->only(['move']);
    }

    public function index(Request $request)
    {
        $columns = [];
        $labels  = LeadStatus::labels();

        $leads = Lead::with('techManager', 'leadCreatedBy:id,name')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('status');

        foreach (LeadStatus::columns() as $status) {
            $columns[$status->value] = [
                'label' => $labels[$status->value],
                'items' => $leads->get($status->value, collect())->values(),
            ];
        }

        $techManagers = User::role('manager')
            ->orderBy('name')
            ->get(['id', 'name']);

        $portalOptions = Portal::query()
            ->where('status', 1)
            ->orderBy('name')
            ->get(['name']);

        $profileOptions = FreelancerProfile::query()
            ->where('status', 1)
            ->orderBy('name')
            ->get(['name']);

        return view('kanban', compact('columns', 'techManagers', 'labels', 'portalOptions', 'profileOptions'));
    }

    public function move(Request $request, Lead $lead)
    {
        $allowedStatuses = array_map(fn ($s) => $s->value, LeadStatus::cases());
        $to = (string) $request->input('to_status');   // we need this for conditional rules

        // Base rules
        $rules = [
            'to_status'       => ['required', Rule::in($allowedStatuses)],
            'remark'          => ['nullable', 'string', 'max:2000'],
            'tech_manager_id' => [
                // REQUIRED only when moving to REQUIREMENT_GOT and the lead doesn't already have a manager
                Rule::requiredIf(fn () => $to === LeadStatus::REQUIREMENT_GOT->value && empty($lead->tech_manager_id)),
                'nullable', 'integer',
                'exists:users,id',
                // If provided, it must be a user who has the "manager" role
                function ($attribute, $value, $fail) {
                    if ($value === null) return;
                    $user = User::find($value);
                    if (! $user || ! $user->hasRole('manager')) {
                        $fail('The selected tech manager is invalid or does not have the manager role.');
                    }
                },
            ],
        ];

        // Remark is required only for NOT_CONVERTED
        if ($to === LeadStatus::NOT_CONVERTED->value) {
            $rules['remark'][ ] = 'required';
        }

        $validated = $request->validate($rules);

        $from = $lead->status;

        DB::transaction(function () use ($lead, $from, $to, $request) {
            // Set/overwrite manager if provided (required above for requirement_got when empty)
            if ($request->filled('tech_manager_id')) {
                $lead->tech_manager_id = (int) $request->input('tech_manager_id');
            }

            // Update status
            $lead->status = $to;
            $lead->updated_by = optional($request->user())->id;
            $lead->save();

            // Log status change
            LeadStatusChange::create([
                'lead_id'     => $lead->id,
                'from_status' => $from,
                'to_status'   => $to,
                'changed_by'  => optional($request->user())->id,
                'remark'      => $request->input('remark'),
            ]);
        });

        return response()->json([
            'ok'   => true,
            'lead' => $lead->fresh()->load('techManager:id,name'),
            'new_status' => $to,
        ]);
    }
}

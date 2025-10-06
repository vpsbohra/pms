<x-app-layout>
  <x-slot name="header">
    <h2 class="text-xl font-semibold">Leads</h2>
  </x-slot>

  <div class="col-12 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <div class="p-0">
          <x-flash />

          {{-- Top bar --}}
          <div class="mb-4 flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2">
              {{-- Filters --}}
              <select id="portalFilter" class="rounded border custom-px-3 py-2 text-sm">
                <option value="">All Portals</option>
                @foreach($portalOptions as $portal)
                <option value="{{ strtolower($portal->name) }}">{{ ucfirst($portal->name) }}</option>
                @endforeach
              </select>

              <select id="profileFilter" class="rounded border custom-px-3 py-2 text-sm">
                <option value="">All Profiles</option>
                @foreach($profileOptions as $profile)
                <option value="{{ strtolower($profile->name) }}">{{ ucfirst($profile->name) }}</option>
                @endforeach
              </select>

              <select id="typeFilter" class="rounded border custom-px-3 py-2 text-sm">
                <option value="">All Types</option>
                <option value="invite">Invite</option>
                <option value="bid">Bid</option>
              </select>
            </div>

            <div class="flex items-center gap-2">
              {{-- View Toggle --}}
              <div class="inline-flex rounded-lg border overflow-hidden">
                <button type="button" id="btnViewKanban" class="px-3 py-2 text-sm bg-blue-600 text-white">Kanban</button>
                <button type="button" id="btnViewList" class="px-3 py-2 text-sm bg-white">List</button>
              </div>

              @can('Create Lead')
              <a href="{{ route('leads.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white">New Lead</a>
              @endcan
            </div>
          </div>
          {{-- /Top bar --}}

          {{-- Kanban View --}}
          <div id="kanbanView">
            <x-panel>
              <div class="kanban-scroll overflow-x-auto">
                <div class="flex flex-nowrap gap-5 py-3 pr-2 snap-x snap-mandatory">
                  @foreach($columns as $status => $data)
                  <section class="w-[275px] shrink-0 snap-start rounded-2xl border border-slate-200 bg-white/90 shadow-sm">
                    <header class="sticky top-0 z-10 bg-white/90 backdrop-blur rounded-t-2xl px-3 py-2 flex items-center justify-between border-b">
                      <h3 class="font-semibold text-slate-800 truncate pr-2">{{ $data['label'] }}</h3>
                      <span class="inline-flex items-center justify-center text-xs font-medium text-slate-700 bg-slate-100 rounded-full h-6 min-w-[24px] px-2 count">
                        {{ count($data['items']) }}
                      </span>
                    </header>

                    <div class="column px-3 py-3 min-h-[220px] space-y-3 overflow-auto"
                      data-status="{{ $status }}"
                      id="col-{{ $status }}"
                      style="max-height: calc(100vh - 360px);">
                      @forelse($data['items'] as $lead)
                      <article class="kanban-card bg-white rounded-xl border border-slate-200 p-3 shadow-sm w-220 hover:shadow-md cursor-move"
                        data-id="{{ $lead->id }}"
                        data-has-tech="{{ $lead->tech_manager_id ? '1' : '0' }}"
                        data-portal="{{ strtolower($lead->portal) }}"
                        data-profile="{{ strtolower($lead->profile ?? '') }}"
                        data-type="{{ strtolower($lead->type ?? '') }}">
                        <div class="flex items-start justify-between gap-2">
                          <div class="text-sm font-semibold leading-tight text-slate-800">{{ $lead->job_title }}</div>
                          <span class="text-[10px] text-slate-400">#{{ $lead->id }}</span>
                        </div>

                        <div class="mt-1 text-xs text-slate-600 meta-line">
                          {{ $lead->client_name }} • {{ ucfirst($lead->portal) }}@if($lead->profile) • {{ ucfirst($lead->profile) }}@endif
                        </div>

                        <div class="mt-2 text-[11px] type-wrap">
                          @if($lead->type)
                          <span class="inline-block rounded-full border border-slate-300 px-2 py-[2px] mr-1">{{ $lead->type }}</span>
                          @endif
                        </div>

                        @if($lead->tech_manager_id)
                        <div class="mt-2 text-xs text-emerald-700">
                          Tech: {{ optional($lead->techManager)->name }}
                        </div>
                        @endif
                      </article>
                      @empty
                      <div class="text-center text-xs text-slate-400 py-6 select-none border border-dashed border-slate-200 rounded-lg">
                        Drop leads here
                      </div>
                      @endforelse
                    </div>
                  </section>
                  @endforeach
                </div>
              </div>
            </x-panel>
          </div>
          {{-- /Kanban View --}}

          {{-- List View --}}
          <div id="listView" class="hidden">
            <x-panel>
              <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                  @can('Delete Lead')
                  <button type="button" id="btnBulkDelete"
                    class="rounded bg-red-600 px-3 py-2 text-white disabled:opacity-50"
                    disabled>
                    Delete Selected
                  </button>

                  @endcan
                </div>
                <div class="text-sm text-slate-500">
                  {{ method_exists($allLeads, 'total') ? 'Total: '.$allLeads->total() : 'Total: '.count($allLeads) }}
                </div>
              </div>

              <div class="overflow-x-auto rounded-lg border">
                <table class="min-w-[900px] w-full text-sm">
                  <thead class="bg-slate-50 border-b">
                    <tr>
                      <th class="p-2 w-10 text-center">
                        <input type="checkbox" id="chkAllRows" class="accent-blue-600">
                      </th>
                      <th class="p-2 text-left">ID</th>
                      <th class="p-2 text-left">Job Title</th>
                      <th class="p-2 text-left">Client</th>
                      <th class="p-2 text-left">Portal</th>
                      <th class="p-2 text-left">Profile</th>
                      <th class="p-2 text-left">Type</th>
                      <th class="p-2 text-left">Tech</th>
                      <th class="p-2 text-left">Status</th>
                      <th class="p-2 text-left">Created</th>
                      <th class="p-2 text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody id="leadTableBody">
                    @forelse($allLeads as $lead)
                    <tr class="border-b"
                      data-id="{{ $lead->id }}"
                      data-portal="{{ strtolower($lead->portal) }}"
                      data-profile="{{ strtolower($lead->profile ?? '') }}"
                      data-type="{{ strtolower($lead->type ?? '') }}">
                      <td class="p-2 text-center">
                        <input type="checkbox" class="rowChk accent-blue-600">
                      </td>
                      <td class="p-2">#{{ $lead->id }}</td>
                      <td class="p-2">{{ $lead->job_title }}</td>
                      <td class="p-2">{{ $lead->client_name }}</td>
                      <td class="p-2">{{ ucfirst($lead->portal) }}</td>
                      <td class="p-2">{{ $lead->profile ? ucfirst($lead->profile) : '—' }}</td>
                      <td class="p-2">{{ $lead->type ?: '—' }}</td>
                      <td class="p-2">{{ optional($lead->techManager)->name ?: '—' }}</td>
                      <td class="p-2">{{ $columns[$lead->status]['label'] ?? ucfirst(str_replace('_',' ',$lead->status)) }}</td>
                      <td class="p-2">{{ optional($lead->created_at)->format('Y-m-d') }}</td>
                      <td class="p-2 text-right">
                        <div class="inline-flex gap-2">
                          <button type="button" class="btnRowOpen rounded border px-2 py-1" title="Open / Edit">Open</button>
                          @can('Delete Lead')
                          <button type="button" class="btnRowDelete rounded bg-red-600 text-white px-2 py-1" title="Delete">Delete</button>
                          @endcan
                        </div>
                      </td>
                    </tr>
                    @empty
                    <tr>
                      <td colspan="11" class="p-4 text-center text-slate-400">No leads found.</td>
                    </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>

              @if(method_exists($allLeads, 'links'))
              <div class="mt-3">{{ $allLeads->withQueryString()->links() }}</div>
              @endif
            </x-panel>
          </div>
          {{-- /List View --}}

        </div>
      </div>
    </div>
  </div>

  {{-- Assign Tech Manager Modal --}}
  <dialog id="assignTechModal" class="rounded-xl p-0 w-[380px]">
    <form method="dialog" class="p-4">
      <h4 class="text-base font-semibold mb-3">Assign Tech Manager</h4>
      <input type="hidden" id="assignLeadId">
      <label class="block text-sm mb-1">Choose manager</label>
      <select id="assignTechSelect" class="w-full rounded border px-3 py-2 mb-4">
        <option value="">-- Select Tech Manager --</option>
        @foreach($techManagers as $tm)
        <option value="{{ $tm->id }}">{{ $tm->name }}</option>
        @endforeach
      </select>
      <div class="flex justify-end gap-2">
        <button type="button" class="rounded border px-3 py-1" data-close-assign>Cancel</button>
        <button type="submit" class="rounded bg-blue-600 px-3 py-1 text-white" id="assignConfirmBtn">Assign</button>
      </div>
    </form>
  </dialog>

  {{-- Not Converted Remark Modal --}}
  <dialog id="remarkModal" class="rounded-xl p-0 w-[520px]">
    <form method="dialog" class="p-4">
      <h4 class="text-base font-semibold mb-3">Reason for Not Converted</h4>
      <input type="hidden" id="remarkLeadId">
      <label class="block text-sm mb-1">Remark</label>
      <textarea id="remarkText" rows="4" class="w-full rounded border px-3 py-2 mb-4" placeholder="Add a clear reason/remark..."></textarea>
      <div class="flex justify-end gap-2">
        <button type="button" class="rounded border px-3 py-1" data-close-remark>Cancel</button>
        <button type="submit" class="rounded bg-red-600 px-3 py-1 text-white" id="remarkConfirmBtn">Save</button>
      </div>
    </form>
  </dialog>

  {{-- View/Edit Lead Modal --}}
  <dialog id="leadEditModal" class="rounded-xl p-0 w-[900px] max-w-[95vw]">
    <form id="leadEditForm" class="p-4" method="dialog">
      <div class="flex items-center justify-between mb-3">
        <h4 class="text-base font-semibold">Lead details</h4>
        <span id="edit_current_status" class="text-xs font-medium rounded-full bg-slate-100 text-slate-700 px-2 py-0.5"></span>
      </div>
      <input type="hidden" id="editLeadId">

      <div class="grid md:grid-cols-3 gap-6">
        <div class="md:col-span-2 space-y-4">
          <div>
            <label class="block text-sm mb-1">Job Title</label>
            <input id="edit_job_title" class="w-full rounded border px-3 py-2">
          </div>
          <div>
            <label class="block text-sm mb-1">Client Name</label>
            <input id="edit_client_name" class="w-full rounded border px-3 py-2" readonly disabled>
          </div>
          <div>
            <label class="block text-sm mb-1">Job Description</label>
            <textarea id="edit_job_description" rows="6" class="w-full rounded border px-3 py-2"></textarea>
          </div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm mb-1">Portal</label>
              <select id="edit_portal" name="portal" class="w-full rounded border px-3 py-2" disabled>
                <option value="">-- Select Portal --</option>
                @foreach($portalOptions as $portal)
                <option value="{{ strtolower($portal->name) }}">{{ ucfirst($portal->name) }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="block text-sm mb-1">Profile</label>
              <select id="edit_profile" name="profile" class="w-full rounded border px-3 py-2" disabled>
                <option value="">-- Select Profile --</option>
                @foreach($profileOptions as $profile)
                <option value="{{ strtolower($profile->name) }}">{{ ucfirst($profile->name) }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm mb-2">Type</label>
              <label class="inline-flex items-center mr-6">
                <input type="radio" name="edit_type" value="invite" class="mr-2" disabled> Invite
              </label>
              <label class="inline-flex items-center">
                <input type="radio" name="edit_type" value="bid" class="mr-2" disabled> Bid
              </label>
            </div>
            <div>
              <label class="block text-sm mb-1">Tech Manager (optional)</label>
              <select id="edit_tech_manager_id" class="w-full rounded border px-3 py-2">
                <option value="">-- Select Tech Manager --</option>
                @foreach($techManagers as $tm)
                <option value="{{ $tm->id }}">{{ $tm->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm mb-1">Budget</label>
              <input id="edit_budget" type="number" class="w-full rounded border px-3 py-2">
            </div>

            <div>
              <label class="block text-sm mb-1">Priority</label>
              <select id="edit_priority" class="w-full rounded border px-3 py-2">
                <option value="">-- Select Priority --</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
              </select>
            </div>
          </div>
        </div>

        <aside class="md:col-span-1">
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 h-full">
            <h5 class="text-sm font-semibold mb-2">Status activity</h5>
            <p class="text-xs text-slate-500">Created By: <span id="iscreatedby"></span></p>
            <hr class="my-3 border-t border-slate-200">
            <div id="statusActivity" class="space-y-3 max-h-[460px] overflow-auto pr-1"></div>
          </div>
        </aside>
      </div>

      <div class="flex justify-end gap-2 mt-4">
        <button type="button" class="rounded border px-3 py-1" data-close-edit>Close</button>
        <button type="submit" class="rounded bg-blue-600 px-3 py-1 text-white" id="editSaveBtn">Save</button>
      </div>
    </form>
  </dialog>


</x-app-layout>
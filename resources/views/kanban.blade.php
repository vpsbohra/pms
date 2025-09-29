<x-app-layout>
  <x-slot name="header">
    <h2 class="text-xl font-semibold">Leads – Kanban</h2>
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
            @can('Create Lead')
            <div class="flex items-center gap-2">
              <a href="{{ route('leads.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white">New Lead</a>
            </div>
            @endcan
          </div>

          <x-panel>
            {{-- Board --}}
            <div class="kanban-scroll overflow-x-auto">
              <div class="flex flex-nowrap gap-5 py-3 pr-2 snap-x snap-mandatory">
                @foreach($columns as $status => $data)
                  <section class="w-[275px] shrink-0 snap-start rounded-2xl border border-slate-200 bg-white/90 shadow-sm">
                    {{-- Sticky column header --}}
                    <header class="sticky top-0 z-10 bg-white/90 backdrop-blur rounded-t-2xl px-3 py-2 flex items-center justify-between border-b">
                      <h3 class="font-semibold text-slate-800 truncate pr-2">{{ $data['label'] }}</h3>
                      <span class="inline-flex items-center justify-center text-xs font-medium text-slate-700 bg-slate-100 rounded-full h-6 min-w-[24px] px-2 count">
                        {{ count($data['items']) }}
                      </span>
                    </header>

                    <div
                      class="column px-3 py-3 min-h-[220px] space-y-3 overflow-auto"
                      data-status="{{ $status }}"
                      id="col-{{ $status }}"
                      style="max-height: calc(100vh - 360px);">
                      @forelse($data['items'] as $lead)
                        <article
                          class="kanban-card bg-white rounded-xl border border-slate-200 p-3 shadow-sm w-220 hover:shadow-md cursor-move"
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

  {{-- View/Edit Lead Modal (status activity on the RIGHT) --}}
  <dialog id="leadEditModal" class="rounded-xl p-0 w-[900px] max-w-[95vw]">
    <form id="leadEditForm" class="p-4" method="dialog">
      <div class="flex items-center justify-between mb-3">
        <h4 class="text-base font-semibold">Lead details</h4>
        <span id="edit_current_status" class="text-xs font-medium rounded-full bg-slate-100 text-slate-700 px-2 py-0.5"></span>
      </div>
      <input type="hidden" id="editLeadId">

      <div class="grid md:grid-cols-3 gap-6">
        {{-- LEFT: form (2 cols) --}}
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
            <div>
              <label class="block text-sm mb-2">Type</label>
              <label class="inline-flex items-center mr-6">
                <input type="radio" name="edit_type" value="invite" class="mr-2" disabled> Invite
              </label>
              <label class="inline-flex items-center">
                <input type="radio" name="edit_type" value="bid" class="mr-2" disabled> Bid
              </label>
            </div>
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

        {{-- RIGHT: status activity (1 col) --}}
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

  {{-- CSRF --}}
  <meta name="csrf-token" content="{{ csrf_token() }}">

  {{-- SortableJS --}}
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

  <script>
    // === constants ===
    const REQUIREMENT_GOT = 'requirement_got';
    const NOT_CONVERTED   = 'not_converted';
    const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Map status keys → labels (from PHP $columns)  **FIXED**
    const STATUS_LABELS = @json(
      collect($columns)->mapWithKeys(function($data, $key) {
        return [$key => $data['label']];
      })->toArray()
    );

    // === selectors ===
    const CARD_SELECTOR   = '.kanban-card';
    const COLUMN_SELECTOR = '.column';
    const COUNT_SELECTOR  = '.count';

    // === helpers ===
    function openDialog(d){ if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open','open'); }
    function closeDialog(d){ if (typeof d.close === 'function') d.close(); else d.removeAttribute('open'); }
    function capitalize(s=''){ return s.charAt(0).toUpperCase()+s.slice(1); }
    function prettifyKey(k=''){ return k.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase()); }
    function escapeHtml(s=''){ return s.replace(/[&<>"'`=\/]/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'}[ch]||ch)); }
    function formatDateTime(iso){ try{const d=new Date(iso);return d.toLocaleString();}catch{return iso||'';} }

    function renderStatusActivity(list){
      const wrap=document.getElementById('statusActivity');
      if(!wrap) return;
      if(!Array.isArray(list)||list.length===0){ wrap.innerHTML='<div class="text-xs text-slate-400">No activity yet.</div>'; return; }
      const html=[...list].sort((a,b)=>new Date(b.created_at)-new Date(a.created_at)).map(item=>{
        const from=STATUS_LABELS?.[item.from_status]||prettifyKey(item.from_status);
        const to  =STATUS_LABELS?.[item.to_status]  ||prettifyKey(item.to_status);
        const by=escapeHtml(item.changed_by?.name||'—');
        const when=formatDateTime(item.created_at);
        const remark=(item.remark||'').trim();
        return `
          <div class="flex items-start gap-3">
            <div class="mt-1 h-2 w-2 rounded-full bg-slate-400"></div>
            <div class="text-xs">
              <div><span class="font-medium">${from}</span> → <span class="font-medium">${to}</span></div>
              <div class="text-slate-500">${when} • by ${by}</div>
              ${remark?`<div class="mt-1 text-slate-700">Remark: ${escapeHtml(remark)}</div>`:''}
            </div>
          </div>
          <hr class="my-2 border-t border-slate-200">
        `;
      }).join('');
      wrap.innerHTML=html;
    }

    // === Modals ===
    const assignModal    = document.getElementById('assignTechModal');
    const assignLeadIdEl = document.getElementById('assignLeadId');
    const assignSelect   = document.getElementById('assignTechSelect');
    const remarkModal    = document.getElementById('remarkModal');
    const remarkLeadIdEl = document.getElementById('remarkLeadId');
    const remarkText     = document.getElementById('remarkText');

    // pending move state
    let pendingMove=null; // { card, fromCol, toCol, targetStatus }

    // init Sortables
    document.querySelectorAll(COLUMN_SELECTOR).forEach((col)=>{
      new Sortable(col,{
        group:'leads',
        animation:160,
        ghostClass:'bg-yellow-50',
        onAdd:function(evt){
          const card=evt.item;
          const targetStatus=evt.to.getAttribute('data-status');
          const hadTech=card.getAttribute('data-has-tech')==='1';

          // Assign manager on REQUIREMENT_GOT
          if(targetStatus===REQUIREMENT_GOT && !hadTech){
            pendingMove={card,fromCol:evt.from,toCol:evt.to,targetStatus};
            assignSelect.value='';
            assignLeadIdEl.value=card.getAttribute('data-id');
            openDialog(assignModal);
            return;
          }

          // Require remark on NOT_CONVERTED
          if(targetStatus===NOT_CONVERTED){
            pendingMove={card,fromCol:evt.from,toCol:evt.to,targetStatus};
            remarkText.value='';
            remarkLeadIdEl.value=card.getAttribute('data-id');
            openDialog(remarkModal);
            return;
          }

          doMove(card,targetStatus,{});
        }
      });
    });

    // dialog actions
    document.querySelector('[data-close-assign]')?.addEventListener('click',()=>{ rollbackPending(); closeDialog(assignModal); });
    document.getElementById('assignConfirmBtn')?.addEventListener('click',(e)=>{
      e.preventDefault();
      if(!pendingMove) return closeDialog(assignModal);
      const tmId=assignSelect.value;
      if(!tmId) return;
      closeDialog(assignModal);
      doMove(pendingMove.card,pendingMove.targetStatus,{ tech_manager_id: tmId });
    });

    document.querySelector('[data-close-remark]')?.addEventListener('click',()=>{ rollbackPending(); closeDialog(remarkModal); });
    document.getElementById('remarkConfirmBtn')?.addEventListener('click',(e)=>{
      e.preventDefault();
      if(!pendingMove) return closeDialog(remarkModal);
      const txt=(remarkText.value||'').trim();
      if(!txt) return;
      closeDialog(remarkModal);
      doMove(pendingMove.card,pendingMove.targetStatus,{ remark: txt });
    });

    function rollbackPending(){
      if(!pendingMove) return;
      pendingMove.fromCol.appendChild(pendingMove.card);
      pendingMove=null;
      updateCounts();
    }

    async function doMove(card,toStatus,extraPayload){
      const leadId=card.getAttribute('data-id');
      const payload=Object.assign({ to_status: toStatus },extraPayload);

      try{
        const res=await fetch(`{{ url('/leads') }}/${leadId}/move`,{
          method:'PATCH',
          headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
          body:JSON.stringify(payload)
        });

        if(!res.ok){
          const data=await res.json().catch(()=>({}));
          alert('Move failed: '+(data.message||res.statusText));
          rollbackPending();
          return;
        }

        if(toStatus===REQUIREMENT_GOT && card.getAttribute('data-has-tech')!=='1' && extraPayload.tech_manager_id){
          card.setAttribute('data-has-tech','1');
        }

        updateCounts();
        pendingMove=null;
      }catch(e){
        alert('Network error while moving lead.');
        rollbackPending();
      }
    }

    function updateCounts(){
      document.querySelectorAll(COLUMN_SELECTOR).forEach((col)=>{
        const container=col.closest('section, .rounded-xl, .rounded-2xl')||col.parentElement;
        const countEl=container?.querySelector(COUNT_SELECTOR);
        const cards=Array.from(col.querySelectorAll(CARD_SELECTOR));
        const visible=cards.filter(el=>el.style.display!=='none').length;
        const anyHidden=cards.some(el=>el.style.display==='none');
        const toShow=anyHidden?visible:cards.length;
        if(countEl) countEl.textContent=toShow;
      });
    }

    // filtering
    const portalFilter  = document.getElementById('portalFilter');
    const profileFilter = document.getElementById('profileFilter');
    const typeFilter    = document.getElementById('typeFilter');

    function applyFilters(){
      const portal  =(portalFilter?.value  ||'').trim();
      const profile =(profileFilter?.value ||'').trim();
      const type    =(typeFilter?.value    ||'').trim();

      document.querySelectorAll(CARD_SELECTOR).forEach((el)=>{
        const cPortal  =(el.getAttribute('data-portal')  ||'').trim();
        const cProfile =(el.getAttribute('data-profile') ||'').trim();
        const cType    =(el.getAttribute('data-type')    ||'').trim();

        const matchPortal  = !portal  || cPortal  === portal;
        const matchProfile = !profile || cProfile === profile;
        const matchType    = !type    || cType    === type;

        el.style.display = (matchPortal && matchProfile && matchType) ? '' : 'none';
      });

      updateCounts();
    }
    portalFilter?.addEventListener('change',applyFilters);
    profileFilter?.addEventListener('change',applyFilters);
    typeFilter?.addEventListener('change',applyFilters);
    applyFilters(); // initial

    // ---------- Edit modal wiring ----------
    const editModal = document.getElementById('leadEditModal');
    const editForm  = document.getElementById('leadEditForm');

    const f_id      = document.getElementById('editLeadId');
    const f_title   = document.getElementById('edit_job_title');
    const f_desc    = document.getElementById('edit_job_description');
    const f_client  = document.getElementById('edit_client_name');
    const f_portal  = document.getElementById('edit_portal');
    const f_profile = document.getElementById('edit_profile');
    const f_tm      = document.getElementById('edit_tech_manager_id');
    const f_type_radios = () => [...editForm.querySelectorAll('input[name="edit_type"]')];

    document.querySelector('[data-close-edit]')?.addEventListener('click',()=>closeDialog(editModal));

    // open modal on card click
    document.addEventListener('click', async (e)=>{
      const card=e.target.closest('.kanban-card');
      if(!card) return;

      const id=card.getAttribute('data-id');
      try{
        const res=await fetch(`{{ url('/leads') }}/${id}`,{ headers:{'Accept':'application/json'} });
        if(!res.ok) throw new Error('Failed to load lead');
        const data=await res.json();
        const lead=data.lead;

        // prefill
        f_id.value=lead.id;
        f_title.value=lead.job_title||'';
        f_desc.value=lead.job_description||'';
        f_client.value=lead.client_name||'';
        f_portal.value=(lead.portal||'').toLowerCase();
        f_profile.value=(lead.profile||'').toLowerCase();
        f_tm.value=lead.tech_manager_id||'';
        f_type_radios().forEach(r=>r.checked=(r.value===(lead.type||'')));

        // current status badge & created by
        const badge=document.getElementById('edit_current_status');
        if(badge) badge.textContent=STATUS_LABELS?.[lead.status]||prettifyKey(lead.status);
        document.getElementById('iscreatedby').textContent=lead.created_by?.name||'—';

        // activity timeline
        renderStatusActivity(lead.status_changes||[]);

        openDialog(editModal);
      }catch(err){
        alert('Could not open lead. '+err.message);
      }
    });

    // save (PUT)
    editForm.addEventListener('submit', async (e)=>{
      e.preventDefault();

      const id=f_id.value;
      const type=(f_type_radios().find(r=>r.checked)||{}).value||'';

      const payload={
        job_title:       f_title.value.trim(),
        job_description: f_desc.value.trim(),
        client_name:     f_client.value.trim(),
        portal:          f_portal.value.trim(),
        profile:         f_profile.value.trim(),
        type:            type,
        tech_manager_id: f_tm.value || null,
      };

      try{
        const res=await fetch(`{{ url('/leads') }}/${id}`,{
          method:'PUT',
          headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
          body:JSON.stringify(payload),
        });
        const data=await res.json();
        if(!res.ok || !data.ok) throw new Error(data.message || 'Update failed');

        // update card DOM inline
        const card=document.querySelector(`.kanban-card[data-id="${id}"]`);
        if(card){
          const titleEl=card.querySelector('.text-sm.font-semibold');
          if(titleEl) titleEl.textContent=data.lead.job_title;

          const metaEl=card.querySelector('.meta-line');
          if(metaEl) metaEl.textContent = `${data.lead.client_name} • ${capitalize(data.lead.portal)}${data.lead.profile ? ' • ' + capitalize(data.lead.profile) : ''}`;

          const typeWrap=card.querySelector('.type-wrap');
          if(typeWrap) typeWrap.innerHTML = data.lead.type
            ? `<span class="inline-block rounded-full border border-slate-300 px-2 py-[2px] mr-1">${data.lead.type}</span>`
            : '';

          // datasets for filters (lowercased)
          card.setAttribute('data-portal',(data.lead.portal||'').toLowerCase());
          card.setAttribute('data-profile',(data.lead.profile||'').toLowerCase());
          card.setAttribute('data-type',(data.lead.type||'').toLowerCase());

          // tech manager label
          const techEl=card.querySelector('.text-xs.text-emerald-700');
          if(data.lead.tech_manager_name){
            if(techEl) techEl.textContent=`Tech: ${data.lead.tech_manager_name}`;
            else{
              const div=document.createElement('div');
              div.className='mt-2 text-xs text-emerald-700';
              div.textContent=`Tech: ${data.lead.tech_manager_name}`;
              card.appendChild(div);
            }
          }else if(techEl){
            techEl.remove();
          }
        }

        applyFilters();
        closeDialog(editModal);
      }catch(err){
        alert(err.message || 'Update error');
      }
    });
  </script>
</x-app-layout>

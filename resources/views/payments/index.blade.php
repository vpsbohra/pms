<x-app-layout>
  <x-slot name="header">
    <h2 class="text-xl font-semibold">Payments</h2>
  </x-slot>

  <meta name="csrf-token" content="{{ csrf_token() }}">

  {{-- Hard styles so it works even without Tailwind --}}


  <div class="row g-3 payments-page">

    {{-- LEFT 6: Converted leads list (scrollable) --}}
    <div class="col-6 grid-margin stretch-card">
      <div class="card">
        <div class="card-body p-2">
          <input id="leadSearch" type="text" class="form-control form-control-sm" placeholder="Search leads…">
        </div>
        <div class="pane-body">
          <div id="leadList" class="list-group list-group-flush scroll-y grow-1">
            @forelse($leads as $lead)
              <button type="button"
                      class="list-group-item list-group-item-action lead-item"
                      data-id="{{ $lead->id }}">
                <div class="d-flex justify-content-between">
                  <div class="fw-semibold small text-truncate">{{ $lead->job_title }}</div>
                  <small class="text-quiet ms-2">#{{ $lead->id }}</small>
                </div>
                <div class="small text-faint mt-1">
                  {{ $lead->client_name }}
                  @if($lead->portal) • {{ ucfirst($lead->portal) }} @endif
                  @if($lead->profile) • {{ ucfirst($lead->profile) }} @endif
                </div>
                @if($lead->tech_manager_id)
                  <div class="small mt-1" style="color:#059669">Tech: {{ optional($lead->techManager)->name }}</div>
                @endif
              </button>
            @empty
              <div class="pane-section text-muted small">No converted leads yet.</div>
            @endforelse
          </div>
        </div>
      </div>
    </div>

    {{-- RIGHT 6: Lead details + payments (header fixed, table scrolls) --}}
    <div class="col-6 grid-margin stretch-card">
      <div class="card">
        <div class="card-body p-6">
          <div id="leadHeader" class="small text-muted">Select a converted lead to view or manage payments.</div>
          <div class="d-flex justify-content-between align-items-center mt-2">
            <div class="small">Total Paid: <strong id="pay_total">0.00</strong></div>
            <div>
                @can('Create Payment')
              <button type="button" id="btnAddPayment" class="btn btn-success btn-xs" disabled>
                + Add Payment
              </button>
                @endcan
            </div>
          </div>
        </div>

        <div class="pane-body">
          <div class="scroll-y grow-1">
            <table class="table table-sm mb-0">
              <thead>
                <tr class="text-faint">
                  <th scope="col">Date</th>
                  <th scope="col">Method</th>
                  <th scope="col" class="text-end">Amount</th>
                  <th scope="col">Status</th>
                  <th scope="col" style="width:90px;">Action</th>
                </tr>
              </thead>
              <tbody id="paymentsTbody" class="align-middle">
                <tr><td colspan="5" class="py-3 text-muted small">No payments to show.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  </div>

  {{-- Add/Edit Payment Modal --}}
  <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form id="paymentForm" class="modal-content">
        <div class="modal-header py-2">
          <h6 class="modal-title"><span id="payModalTitle">Add</span> Payment</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="pay_id">
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label form-label-sm">Amount</label>
              <input id="pay_amount" type="number" step="0.01" min="0.01" class="form-control form-control-sm">
            </div>
            <div class="col-6">
              <label class="form-label form-label-sm">Date</label>
              <input id="pay_date" type="date" class="form-control form-control-sm">
            </div>
            <div class="col-6">
              <label class="form-label form-label-sm">Method</label>
              <input id="pay_method" class="form-control form-control-sm" placeholder="Bank / PayPal / Upwork / Stripe">
            </div>
            <div class="col-6">
              <label class="form-label form-label-sm">Status</label>
              <select id="pay_status" class="form-select form-select-sm">
                <option value="completed">Completed</option>
                <option value="pending">Pending</option>
                <option value="failed">Failed</option>
                <option value="refunded">Refunded</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label form-label-sm">Reference (optional)</label>
              <input id="pay_reference" class="form-control form-control-sm" placeholder="Txn / Invoice no.">
            </div>
            <div class="col-12">
              <label class="form-label form-label-sm">Notes (optional)</label>
              <textarea id="pay_notes" rows="3" class="form-control form-control-sm"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary btn-sm" id="paySaveBtn">Save</button>
        </div>
      </form>
    </div>
  </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  {{-- JS (Bootstrap + vanilla) --}}
  <script>
    const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const leadList      = document.getElementById('leadList');
    const leadSearch    = document.getElementById('leadSearch');
    const leadHeader    = document.getElementById('leadHeader');
    const paymentsTbody = document.getElementById('paymentsTbody');
    const payTotalEl    = document.getElementById('pay_total');
    const btnAddPayment = document.getElementById('btnAddPayment');

    const payModalEl    = document.getElementById('paymentModal');
    const payModal      = new bootstrap.Modal(payModalEl);
    const paymentForm   = document.getElementById('paymentForm');

    const payModalTitle = document.getElementById('payModalTitle');
    const pay_id        = document.getElementById('pay_id');
    const pay_amount    = document.getElementById('pay_amount');
    const pay_date      = document.getElementById('pay_date');
    const pay_method    = document.getElementById('pay_method');
    const pay_status    = document.getElementById('pay_status');
    const pay_reference = document.getElementById('pay_reference');
    const pay_notes     = document.getElementById('pay_notes');

    let selectedLeadId = null;
    let selectedLead   = null;

    function fmt(n){ return Number(n || 0).toFixed(2); }
    function cap(s){ return (s||'').charAt(0).toUpperCase() + (s||'').slice(1); }
    function escapeHtml(s=''){ return s.replace(/[&<>"'`=\/]/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'}[ch]||ch)); }

    // Search in left list
    leadSearch?.addEventListener('input', () => {
      const q = (leadSearch.value || '').toLowerCase();
      [...leadList.querySelectorAll('.lead-item')].forEach(li => {
        li.style.display = li.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });

    // Click a lead
    leadList?.addEventListener('click', async (e) => {
      const btn = e.target.closest('.lead-item');
      if(!btn) return;
      await selectLead(btn.getAttribute('data-id'));
    });

    async function selectLead(id){
      if(!id) return;

      // highlight
      [...leadList.querySelectorAll('.lead-item')].forEach(b => b.classList.remove('active'));
      leadList.querySelector(`.lead-item[data-id="${id}"]`)?.classList.add('active');
      selectedLeadId = id;

      try{
        // Lead details
        const resLead = await fetch(`{{ url('/leads') }}/${id}`, { headers:{ 'Accept':'application/json' }});
        const dataLead = await resLead.json();
        if(!resLead.ok) throw new Error(dataLead.message || 'Failed to load lead');
        selectedLead = dataLead.lead;

        renderLeadHeader(selectedLead);
        btnAddPayment.disabled = !(selectedLead && selectedLead.status === 'converted');

        await loadPayments();
      }catch(err){
        selectedLead = null;
        leadHeader.innerHTML = `<span class="text-danger small">${err.message}</span>`;
        paymentsTbody.innerHTML = `<tr><td colspan="5" class="py-3 text-muted small">—</td></tr>`;
        payTotalEl.textContent = '0.00';
        btnAddPayment.disabled = true;
      }

      // keep ?lead= in URL
      const u = new URL(window.location);
      u.searchParams.set('lead', id);
      window.history.replaceState({}, '', u);
    }

    function renderLeadHeader(lead){
      const profile = lead.profile ? ` • ${cap(lead.profile)}` : '';
      const tech    = lead.tech_manager_name ? `<div class="small" style="color:#059669">Tech: ${lead.tech_manager_name}</div>` : '';
      leadHeader.innerHTML = `
        <div class="d-flex justify-content-between">
          <div>
            <div class="fw-semibold">${escapeHtml(lead.job_title || '')}</div>
            <div class="small text-muted">${escapeHtml(lead.client_name || '')} • ${cap(lead.portal || '')}${profile}</div>
            ${tech}
          </div>
          <small class="text-quiet ms-2">#${lead.id}</small>
        </div>
      `;
    }

    function renderPayments(rows){
      if(!rows || rows.length === 0){
        paymentsTbody.innerHTML = `<tr><td colspan="5" class="py-3 text-muted small">No payments yet.</td></tr>`;
        return;
      }
      paymentsTbody.innerHTML = rows.map(p => `
        <tr p-2 data-payment-id="${p.id}">
          <td>${new Date(p.payment_date).toLocaleDateString('en-US')}</td>
          <td>${escapeHtml(p.payment_method ?? '')}</td>
          <td class="text-end">$${fmt(p.amount)}</td>
          <td>${p.status}</td>
          <td class="text-end">
          @can('Edit Payment')
          <button type="button" class="btn btn-info btn-xs" data-edit="${p.id}">Edit</button>
          @endcan
          @can('Delete Payment')
            <button type="button" class="btn btn-danger btn-xs" data-del="${p.id}">Delete</button>
          @endcan
            </td>
        </tr>
      `).join('');
    }

    async function loadPayments(){
      const res = await fetch(`{{ url('/leads') }}/${selectedLeadId}/payments`, { headers:{ 'Accept':'application/json' }});
      const data = await res.json();
      if(!data.ok) return;
      renderPayments(data.payments);
      payTotalEl.textContent = fmt(data.total);
      btnAddPayment.disabled = data.can_add === false; // honor API
    }

    // Add payment
    btnAddPayment.addEventListener('click', () => {
      if(!selectedLeadId) return;
      payModalTitle.textContent = 'Add';
      pay_id.value = '';
      pay_amount.value = '';
      pay_date.value = new Date().toISOString().slice(0,10);
      pay_method.value = '';
      pay_status.value = 'completed';
      pay_reference.value = '';
      pay_notes.value = '';
      payModal.show();
    });

    // Row actions (edit/delete)
    paymentsTbody.addEventListener('click', async (e) => {
      const tr = e.target.closest('tr[data-payment-id]');
      if(!tr) return;
      const id = tr.getAttribute('data-payment-id');

      if(e.target.matches('[data-edit]')){
        const t = tr.querySelectorAll('td');
        payModalTitle.textContent = 'Edit';
        pay_id.value     = id;
        pay_date.value   = (t[0].textContent||'').trim();
        pay_method.value = (t[1].textContent||'').trim();
        pay_amount.value = (t[2].textContent||'').trim();
        pay_status.value = (t[3].textContent||'').trim().toLowerCase();
        pay_reference.value = '';
        pay_notes.value = '';
        payModal.show();
      }

      if(e.target.matches('[data-del]')){
        if(!confirm('Delete this payment?')) return;
        const res = await fetch(`{{ url('/leads') }}/${selectedLeadId}/payments/${id}`, {
          method: 'DELETE',
          headers: { 'X-CSRF-TOKEN': CSRF, 'Accept':'application/json' }
        });
        const data = await res.json();
        if(!res.ok || !data.ok) return alert(data.message || 'Delete failed');
        await loadPayments();
      }
    });

    // Save payment (create/update)
    paymentForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if(!selectedLeadId) return;

      const id = pay_id.value;
      const payload = {
        amount:         parseFloat(pay_amount.value || '0'),
        payment_date:   pay_date.value,
        payment_method: (pay_method.value || '').trim(),
        status:         pay_status.value,
        reference:      (pay_reference.value || '').trim(),
        notes:          (pay_notes.value || '').trim(),
      };

      const url = id
        ? `{{ url('/leads') }}/${selectedLeadId}/payments/${id}`
        : `{{ url('/leads') }}/${selectedLeadId}/payments`;

      const res = await fetch(url, {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept':'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if(!res.ok || !data.ok){ alert(data.message || 'Save failed'); return; }

      payModal.hide();
      await loadPayments();
    });

    // Auto-select first (or ?lead=)
    (function initSelect(){
      const u = new URL(window.location);
      const q = u.searchParams.get('lead');
      if(q){ selectLead(q); return; }
      const first = document.querySelector('#leadList .lead-item');
      if(first){ selectLead(first.getAttribute('data-id')); }
    })();
  </script>
</x-app-layout>

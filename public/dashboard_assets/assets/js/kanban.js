
    // ===== Constants & labels =====
    const REQUIREMENT_GOT = 'requirement_got';
    const NOT_CONVERTED = 'not_converted';
    const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Example: Replace with actual JSON from backend or a global variable
    // const STATUS_LABELS = window.STATUS_LABELS || {};
    const STATUS_LABELS = {
      "new": "New",
      "requirement_got": "Requirement Got",
      "not_converted": "Not Converted",
      // Add other statuses as needed
    };

    // ===== Helpers =====
    function openDialog(d) {
      if (typeof d.showModal === 'function') d.showModal();
      else d.setAttribute('open', 'open');
    }

    function closeDialog(d) {
      if (typeof d.close === 'function') d.close();
      else d.removeAttribute('open');
    }

    function prettifyKey(k = '') {
      return (k || '').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    function escapeHtml(s = '') {
      return s.replace(/[&<>"'`=\/]/g, ch => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
        '/': '&#x2F;',
        '`': '&#x60;',
        '=': '&#x3D;'
      } [ch] || ch));
    }

    function formatDateTime(iso) {
      try {
        const d = new Date(iso);
        return d.toLocaleString();
      } catch {
        return iso || '';
      }
    }

    function renderStatusActivity(list) {
      const wrap = document.getElementById('statusActivity');
      if (!wrap) return;
      if (!Array.isArray(list) || list.length === 0) {
        wrap.innerHTML = '<div class="text-xs text-slate-400">No activity yet.</div>';
        return;
      }
      const html = [...list].sort((a, b) => new Date(b.created_at) - new Date(a.created_at)).map(item => {
        const from = STATUS_LABELS?.[item.from_status] || prettifyKey(item.from_status);
        const to = STATUS_LABELS?.[item.to_status] || prettifyKey(item.to_status);
        const by = escapeHtml(item.changed_by?.name || '—');
        const when = formatDateTime(item.created_at);
        const remark = (item.remark || '').trim();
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
      wrap.innerHTML = html;
    }

    // ===== Selectors =====
    const CARD_SELECTOR = '.kanban-card';
    const COLUMN_SELECTOR = '.column';
    const COUNT_SELECTOR = '.count';

    const portalFilter = document.getElementById('portalFilter');
    const profileFilter = document.getElementById('profileFilter');
    const typeFilter = document.getElementById('typeFilter');

    // ===== Modals =====
    const assignModal = document.getElementById('assignTechModal');
    const assignLeadIdEl = document.getElementById('assignLeadId');
    const assignSelect = document.getElementById('assignTechSelect');

    const remarkModal = document.getElementById('remarkModal');
    const remarkLeadIdEl = document.getElementById('remarkLeadId');
    const remarkText = document.getElementById('remarkText');

    const editModal = document.getElementById('leadEditModal');
    const editForm = document.getElementById('leadEditForm');

    const f_id = document.getElementById('editLeadId');
    const f_title = document.getElementById('edit_job_title');
    const f_desc = document.getElementById('edit_job_description');
    const f_client = document.getElementById('edit_client_name');
    const f_portal = document.getElementById('edit_portal');
    const f_profile = document.getElementById('edit_profile');
    const f_tm = document.getElementById('edit_tech_manager_id');

    // ===== Kanban: Sortable init =====
    let pendingMove = null; // { card, fromCol, toCol, targetStatus }

    document.querySelectorAll(COLUMN_SELECTOR).forEach((col) => {
      new Sortable(col, {
        group: 'leads',
        animation: 160,
        ghostClass: 'bg-yellow-50',
        onAdd: function(evt) {
          const card = evt.item;
          const targetStatus = evt.to.getAttribute('data-status');
          const hadTech = card.getAttribute('data-has-tech') === '1';

          if (targetStatus === REQUIREMENT_GOT && !hadTech) {
            pendingMove = {
              card,
              fromCol: evt.from,
              toCol: evt.to,
              targetStatus
            };
            assignSelect.value = '';
            assignLeadIdEl.value = card.getAttribute('data-id');
            openDialog(assignModal);
            return;
          }

          if (targetStatus === NOT_CONVERTED) {
            pendingMove = {
              card,
              fromCol: evt.from,
              toCol: evt.to,
              targetStatus
            };
            remarkText.value = '';
            remarkLeadIdEl.value = card.getAttribute('data-id');
            openDialog(remarkModal);
            return;
          }

          doMove(card, targetStatus, {});
        }
      });
    });

    function rollbackPending() {
      if (!pendingMove) return;
      pendingMove.fromCol.appendChild(pendingMove.card);
      pendingMove = null;
      updateCounts();
    }

    async function doMove(card, toStatus, extraPayload) {
      const leadId = card.getAttribute('data-id');
      const payload = Object.assign({
        to_status: toStatus
      }, extraPayload);

      try {
        const res = await fetch(`leads/${leadId}/move`, {
          method: 'PATCH',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json'
          },
          body: JSON.stringify(payload)
        });

        if (!res.ok) {
          const data = await res.json().catch(() => ({}));
          alert('Move failed: ' + (data.message || res.statusText));
          rollbackPending();
          return;
        }

        if (toStatus === REQUIREMENT_GOT && card.getAttribute('data-has-tech') !== '1' && extraPayload.tech_manager_id) {
          card.setAttribute('data-has-tech', '1');
        }

        updateCounts();
        pendingMove = null;
      } catch (e) {
        alert('Network error while moving lead.');
        rollbackPending();
      }
    }

    // Assign / Remark modal actions
    document.querySelector('[data-close-assign]')?.addEventListener('click', () => {
      rollbackPending();
      closeDialog(assignModal);
    });
    document.getElementById('assignConfirmBtn')?.addEventListener('click', (e) => {
      e.preventDefault();
      if (!pendingMove) return closeDialog(assignModal);
      const tmId = assignSelect.value;
      if (!tmId) return;
      closeDialog(assignModal);
      doMove(pendingMove.card, pendingMove.targetStatus, {
        tech_manager_id: tmId
      });
    });

    document.querySelector('[data-close-remark]')?.addEventListener('click', () => {
      rollbackPending();
      closeDialog(remarkModal);
    });
    document.getElementById('remarkConfirmBtn')?.addEventListener('click', (e) => {
      e.preventDefault();
      if (!pendingMove) return closeDialog(remarkModal);
      const txt = (remarkText.value || '').trim();
      if (!txt) return;
      closeDialog(remarkModal);
      doMove(pendingMove.card, pendingMove.targetStatus, {
        remark: txt
      });
    });

    // ===== Filtering (Kanban) =====
    function updateCounts() {
      document.querySelectorAll(COLUMN_SELECTOR).forEach((col) => {
        const container = col.closest('section, .rounded-xl, .rounded-2xl') || col.parentElement;
        const countEl = container?.querySelector(COUNT_SELECTOR);
        const cards = Array.from(col.querySelectorAll(CARD_SELECTOR));
        const visible = cards.filter(el => el.style.display !== 'none').length;
        const anyHidden = cards.some(el => el.style.display === 'none');
        const toShow = anyHidden ? visible : cards.length;
        if (countEl) countEl.textContent = toShow;
      });
    }

    function applyFilters() {
      const portal = (portalFilter?.value || '').trim();
      const profile = (profileFilter?.value || '').trim();
      const type = (typeFilter?.value || '').trim();

      document.querySelectorAll(CARD_SELECTOR).forEach((el) => {
        const cPortal = (el.getAttribute('data-portal') || '').trim();
        const cProfile = (el.getAttribute('data-profile') || '').trim();
        const cType = (el.getAttribute('data-type') || '').trim();

        const match = (!portal || cPortal === portal) &&
          (!profile || cProfile === profile) &&
          (!type || cType === type);

        el.style.display = match ? '' : 'none';
      });

      updateCounts();
    }

    portalFilter?.addEventListener('change', () => {
      applyFilters();
      applyTableFilters();
    });
    profileFilter?.addEventListener('change', () => {
      applyFilters();
      applyTableFilters();
    });
    typeFilter?.addEventListener('change', () => {
      applyFilters();
      applyTableFilters();
    });

    // ===== Kanban: open card → edit modal =====
    document.addEventListener('click', async (e) => {
      const card = e.target.closest('.kanban-card');
      if (!card) return;

      const id = card.getAttribute('data-id');
      try {
        const res = await fetch(`leads/${id}`, {
          headers: {
            'Accept': 'application/json'
          }
        });
        if (!res.ok) throw new Error('Failed to load lead');
        const data = await res.json();
        fillEditForm(data.lead);
        openDialog(editModal);
      } catch (err) {
        alert('Could not open lead. ' + err.message);
      }
    });

    function fillEditForm(lead) {
      f_id.value = lead.id;
      f_title.value = lead.job_title || '';
      f_desc.value = lead.job_description || '';
      f_client.value = lead.client_name || '';
      f_portal.value = (lead.portal || '').toLowerCase();
      f_profile.value = (lead.profile || '').toLowerCase();
      f_tm.value = lead.tech_manager_id || '';
      [...editForm.querySelectorAll('input[name="edit_type"]')].forEach(r => r.checked = (r.value === (lead.type || '')));

      const badge = document.getElementById('edit_current_status');
      if (badge) badge.textContent = STATUS_LABELS?.[lead.status] || prettifyKey(lead.status);
      document.getElementById('iscreatedby').textContent = lead.created_by?.name || '—';
      renderStatusActivity(lead.status_changes || []);
    }

    // Close modal button
    document.querySelector('[data-close-edit]')?.addEventListener('click', () => closeDialog(editModal));

    // Save edit
    editForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = f_id.value;
      const type = ([...editForm.querySelectorAll('input[name="edit_type"]')].find(r => r.checked) || {}).value || '';
      const payload = {
        job_title: f_title.value.trim(),
        job_description: f_desc.value.trim(),
        client_name: f_client.value.trim(),
        portal: f_portal.value.trim(),
        profile: f_profile.value.trim(),
        type: type,
        tech_manager_id: f_tm.value || null,
      };

      try {
        const res = await fetch(`{{ url('/leads') }}/${id}`, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json'
          },
          body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Update failed');

        // Update Kanban card
        const card = document.querySelector(`.kanban-card[data-id="${id}"]`);
        if (card) {
          card.querySelector('.text-sm.font-semibold')?.replaceChildren(document.createTextNode(data.lead.job_title));
          const meta = `${data.lead.client_name} • ${ (data.lead.portal||'').charAt(0).toUpperCase()+ (data.lead.portal||'').slice(1) }${ data.lead.profile ? ' • ' + (data.lead.profile.charAt(0).toUpperCase()+data.lead.profile.slice(1)) : '' }`;
          const metaEl = card.querySelector('.meta-line');
          if (metaEl) metaEl.textContent = meta;
          const typeWrap = card.querySelector('.type-wrap');
          if (typeWrap) typeWrap.innerHTML = data.lead.type ? `<span class="inline-block rounded-full border border-slate-300 px-2 py-[2px] mr-1">${data.lead.type}</span>` : '';
          card.setAttribute('data-portal', (data.lead.portal || '').toLowerCase());
          card.setAttribute('data-profile', (data.lead.profile || '').toLowerCase());
          card.setAttribute('data-type', (data.lead.type || '').toLowerCase());
          const techEl = card.querySelector('.text-xs.text-emerald-700');
          if (data.lead.tech_manager_name) {
            if (techEl) techEl.textContent = `Tech: ${data.lead.tech_manager_name}`;
            else {
              const div = document.createElement('div');
              div.className = 'mt-2 text-xs text-emerald-700';
              div.textContent = `Tech: ${data.lead.tech_manager_name}`;
              card.appendChild(div);
            }
          } else if (techEl) {
            techEl.remove();
          }
        }

        // Update List row
        const tr = document.querySelector(`#leadTableBody tr[data-id="${id}"]`);
        if (tr) {
          tr.querySelector('td:nth-child(3)').textContent = data.lead.job_title;
          tr.querySelector('td:nth-child(4)').textContent = data.lead.client_name;
          tr.setAttribute('data-portal', (data.lead.portal || '').toLowerCase());
          tr.setAttribute('data-profile', (data.lead.profile || '').toLowerCase());
          tr.setAttribute('data-type', (data.lead.type || '').toLowerCase());
        }

        applyFilters();
        applyTableFilters();
        closeDialog(editModal);
      } catch (err) {
        alert(err.message || 'Update error');
      }
    });

    // ===== View toggle & List helpers =====
    const btnViewKanban = document.getElementById('btnViewKanban');
    const btnViewList = document.getElementById('btnViewList');
    const kanbanView = document.getElementById('kanbanView');
    const listView = document.getElementById('listView');

    function setView(mode) { // 'kanban' | 'list'
      const isKanban = mode === 'kanban';
      kanbanView.classList.toggle('hidden', !isKanban);
      listView.classList.toggle('hidden', isKanban);
      btnViewKanban.classList.toggle('bg-blue-600', isKanban);
      btnViewKanban.classList.toggle('text-white', isKanban);
      btnViewKanban.classList.toggle('bg-white', !isKanban);
      btnViewList.classList.toggle('bg-blue-600', !isKanban);
      btnViewList.classList.toggle('text-white', !isKanban);
      btnViewList.classList.toggle('bg-white', isKanban);
      applyFilters();
      applyTableFilters();
    }
    btnViewKanban?.addEventListener('click', () => setView('kanban'));
    btnViewList?.addEventListener('click', () => setView('list'));

    function applyTableFilters() {
      const portal = (portalFilter?.value || '').trim();
      const profile = (profileFilter?.value || '').trim();
      const type = (typeFilter?.value || '').trim();

      document.querySelectorAll('#leadTableBody tr').forEach((tr) => {
        const cPortal = (tr.getAttribute('data-portal') || '').trim();
        const cProfile = (tr.getAttribute('data-profile') || '').trim();
        const cType = (tr.getAttribute('data-type') || '').trim();

        const show = (!portal || cPortal === portal) &&
          (!profile || cProfile === profile) &&
          (!type || cType === type);

        tr.style.display = show ? '' : 'none';
      });
    }

    // List: open row
    document.getElementById('leadTableBody')?.addEventListener('click', (e) => {
      if (e.target.classList.contains('btnRowOpen')) {
        const tr = e.target.closest('tr');
        const id = tr?.getAttribute('data-id');
        if (!id) return;
        (async () => {
          try {
            const res = await fetch(`{{ url('/leads') }}/${id}`, {
              headers: {
                'Accept': 'application/json'
              }
            });
            if (!res.ok) throw new Error('Failed to load lead');
            const data = await res.json();
            fillEditForm(data.lead);
            openDialog(editModal);
          } catch (err) {
            alert('Could not open lead. ' + err.message);
          }
        })();
      }
    });

    // List: single delete
    document.getElementById('leadTableBody')?.addEventListener('click', async (e) => {
      if (!e.target.classList.contains('btnRowDelete')) return;
      const tr = e.target.closest('tr');
      const id = tr?.getAttribute('data-id');
      if (!id) return;

      if (!confirm(`Delete lead #${id}? This cannot be undone.`)) return;

      try {
        const res = await fetch(`{{ url('/leads') }}/${id}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json'
          }
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) {
          throw new Error(data.message || 'Delete failed');
        }

        tr.remove();
        document.querySelector(`.kanban-card[data-id="${id}"]`)?.remove();
        updateCounts();
      } catch (err) {
        alert(err.message || 'Delete error');
      }
    });

    // List: bulk delete
    const chkAllRows = document.getElementById('chkAllRows');
    const btnBulkDelete = document.getElementById('btnBulkDelete');

    function getVisibleRowCheckboxes() {
      return Array.from(document.querySelectorAll('#leadTableBody tr'))
        .filter(tr => tr.style.display !== 'none')
        .map(tr => tr.querySelector('.rowChk'))
        .filter(Boolean);
    }

    function refreshBulkBtnState() {
      const anyChecked = getVisibleRowCheckboxes().some(chk => chk.checked);
      if (btnBulkDelete) btnBulkDelete.disabled = !anyChecked;
    }

    chkAllRows?.addEventListener('change', () => {
      getVisibleRowCheckboxes().forEach(chk => chk.checked = chkAllRows.checked);
      refreshBulkBtnState();
    });

    document.getElementById('leadTableBody')?.addEventListener('change', (e) => {
      if (e.target.classList.contains('rowChk')) refreshBulkBtnState();
    });

    let bulkBusy = false;

    async function handleBulkDelete() {
      if (bulkBusy) return; // re-entry guard (double clicks / double bindings)
      bulkBusy = true;

      try {
        const ids = getVisibleRowCheckboxes()
          .filter(chk => chk.checked)
          .map(chk => chk.closest('tr').getAttribute('data-id'))
          .filter(Boolean);

        if (ids.length === 0) return;

        // Show confirm ONCE
        if (!confirm(`Delete ${ids.length} selected lead(s)? This cannot be undone.`)) {
          return;
        }

        // Disable button while processing to avoid rapid double clicks
        if (btnBulkDelete) btnBulkDelete.disabled = true;

        const res = await fetch(`{{ route('leads.bulk-destroy') }}`, {
          method: 'DELETE',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json'
          },
          body: JSON.stringify({
            ids
          })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) throw new Error(data.message || 'Bulk delete failed');

        // Remove rows + kanban cards
        ids.forEach(id => {
          document.querySelector(`#leadTableBody tr[data-id="${id}"]`)?.remove();
          document.querySelector(`.kanban-card[data-id="${id}"]`)?.remove();
        });

        chkAllRows.checked = false;
        updateCounts();
      } catch (err) {
        alert(err.message || 'Bulk delete error');
      } finally {
        bulkBusy = false;
        refreshBulkBtnState(); // re-enable if any still selected
      }
    }

    btnBulkDelete?.removeEventListener?.('click', handleBulkDelete); // defensive (if hot-reloaded)
    btnBulkDelete?.addEventListener('click', handleBulkDelete);


    // ===== Init =====
    function init() {
      applyFilters();
      applyTableFilters();
      setView('kanban'); // default view
    }
    document.addEventListener('DOMContentLoaded', init);
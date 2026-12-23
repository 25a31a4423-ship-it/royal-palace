/* Page 2: Admin Dashboard */
document.addEventListener('DOMContentLoaded', () => {
  const servingTokenEl = document.getElementById('adminServingToken');
  const servingNameEl = document.getElementById('adminServingName');
  const waitingCountEl = document.getElementById('adminWaitingCount');
  const servedCountEl = document.getElementById('adminServedCount');
  const callNextBtn = document.getElementById('callNextBtn');
  const tableBody = document.getElementById('queueTableBody');
  const searchInput = document.getElementById('queueSearch');
  const filterBtns = document.querySelectorAll('.filter-btn');
  const lastSyncEl = document.getElementById('adminLastSync');
  const highlightToken = document.body.dataset.highlightToken || '';

  let activeFilter = 'All';
  let searchTimer = null;

  function statusBadgeHtml(status) {
    const cls = status === 'Serving'
      ? 'status-serving'
      : status === 'Completed'
        ? 'status-completed'
        : 'status-waiting';
    return `<span class="status-badge ${cls}"><span class="s-dot"></span>${RoyalPalace.escapeHtml(status)}</span>`;
  }

  function renderSnapshot(data) {
    if (!data || !data.ok) return;

    if (data.serving) {
      servingTokenEl.textContent = data.serving.token_number;
      servingNameEl.textContent = data.serving.customer_name;
    } else {
      servingTokenEl.textContent = '—';
      servingNameEl.textContent = 'No active guest';
    }

    waitingCountEl.textContent = `${data.counts.waiting} Customers`;
    servedCountEl.textContent = `${data.counts.completed} Customers`;

    if (lastSyncEl && data.server_time) {
      lastSyncEl.textContent = `Updated ${data.server_time}`;
    }

    const rows = Array.isArray(data.queue) ? data.queue : [];
    if (rows.length === 0) {
      tableBody.innerHTML = '<tr><td colspan="6" class="empty-state">No matching queue tokens found.</td></tr>';
      return;
    }

    tableBody.innerHTML = rows.map((row) => {
      const rowClasses = [];
      if (row.status === 'Serving') rowClasses.push('row-serving');
      if (highlightToken && row.token_number === highlightToken) rowClasses.push('row-highlight');

      const actionButtons = [];
      if (row.status !== 'Completed') {
        actionButtons.push(
          `<button type="button" class="btn btn-outline-blue btn-sm js-mark-status" data-id="${row.id}" data-status="Completed">Complete</button>`
        );
      }
      if (row.status === 'Waiting') {
        actionButtons.push(
          `<button type="button" class="btn btn-blue btn-sm js-mark-status" data-id="${row.id}" data-status="Serving">Serve</button>`
        );
      }
      actionButtons.push(
        `<a class="btn btn-green btn-sm" href="whatsapp.php?token=${encodeURIComponent(row.token_number)}" title="Send WhatsApp Alert">Alert</a>`
      );

      return `<tr class="${rowClasses.join(' ')}">
        <td><span class="token-chip">${RoyalPalace.escapeHtml(row.token_number)}</span></td>
        <td><strong>${RoyalPalace.escapeHtml(row.customer_name)}</strong><div class="service-tag">${RoyalPalace.escapeHtml(row.service)}</div></td>
        <td>${RoyalPalace.escapeHtml(row.timing)}</td>
        <td>${statusBadgeHtml(row.status)}</td>
        <td>${RoyalPalace.escapeHtml(row.mobile_number || '—')}</td>
        <td><div class="row-actions">${actionButtons.join('')}</div></td>
      </tr>`;
    }).join('');
  }

  async function fetchSnapshot() {
    const params = new URLSearchParams({ limit: '120' });
    if (activeFilter !== 'All') {
      params.set('status', activeFilter);
    }
    const q = searchInput ? searchInput.value.trim() : '';
    if (q !== '') {
      params.set('search', q);
    }
    try {
      const res = await fetch(`api/queue_status.php?${params.toString()}`, { cache: 'no-store' });
      const data = await res.json();
      renderSnapshot(data);
    } catch (_) {
      // Silent retry on next poll
    }
  }

  if (callNextBtn) {
    callNextBtn.addEventListener('click', async () => {
      const original = callNextBtn.innerHTML;
      callNextBtn.disabled = true;
      callNextBtn.textContent = 'Calling Next...';
      try {
        const data = await RoyalPalace.postJson('api/call_next.php', {});
        RoyalPalace.playChime();
        RoyalPalace.showToast(data.message || 'Called next customer.', 'success');
        if (activeFilter === 'All' && (!searchInput || searchInput.value.trim() === '')) {
          renderSnapshot(data);
        } else {
          await fetchSnapshot();
        }
      } catch (err) {
        RoyalPalace.showToast(err.message || 'Failed to call next customer.', 'error');
      } finally {
        callNextBtn.disabled = false;
        callNextBtn.innerHTML = original;
      }
    });
  }

  tableBody.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('.js-mark-status');
    if (!btn) return;
    const tokenId = Number(btn.dataset.id);
    const status = btn.dataset.status;
    btn.disabled = true;
    try {
      const data = await RoyalPalace.postJson('api/update_status.php', {
        token_id: tokenId,
        status,
      });
      RoyalPalace.showToast(data.message || 'Status updated.', 'success');
      if (activeFilter === 'All' && (!searchInput || searchInput.value.trim() === '')) {
        renderSnapshot(data);
      } else {
        await fetchSnapshot();
      }
    } catch (err) {
      RoyalPalace.showToast(err.message || 'Could not update status.', 'error');
      btn.disabled = false;
    }
  });

  filterBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      filterBtns.forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      activeFilter = btn.dataset.filter || 'All';
      fetchSnapshot();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(fetchSnapshot, 220);
    });
  }

  // Live auto-refresh every 5 seconds
  setInterval(fetchSnapshot, 5000);
});

/* Page 3: Token Display Board */
document.addEventListener('DOMContentLoaded', () => {
  const tokenEl = document.getElementById('boardTokenNumber');
  const nameEl = document.getElementById('boardCustomerName');
  const serviceEl = document.getElementById('boardService');
  const timingEl = document.getElementById('boardTiming');
  const waitingEl = document.getElementById('boardWaitingCount');
  const upNextList = document.getElementById('boardUpNextList');
  const nowCard = document.getElementById('nowServingCard');
  const clockTime = document.getElementById('boardClockTime');
  const clockDate = document.getElementById('boardClockDate');
  const soundToggle = document.getElementById('soundToggleBtn');
  const fullscreenBtn = document.getElementById('fullscreenBtn');

  let lastToken = tokenEl ? tokenEl.textContent.trim() : '';
  let soundEnabled = false;

  function updateClock() {
    const now = new Date();
    if (clockTime) {
      clockTime.textContent = now.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
      });
    }
    if (clockDate) {
      clockDate.textContent = now.toLocaleDateString('en-US', {
        weekday: 'long',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
      });
    }
  }

  function renderBoard(data) {
    if (!data || !data.ok) return;

    const currentToken = data.serving ? data.serving.token_number : '—';
    const currentName = data.serving ? data.serving.customer_name.toUpperCase() : 'PLEASE WAIT';
    const currentService = data.serving ? data.serving.service : 'Reception Desk';
    const currentTiming = data.serving ? data.serving.timing : '—';

    if (tokenEl) tokenEl.textContent = currentToken;
    if (nameEl) nameEl.textContent = currentName;
    if (serviceEl) serviceEl.textContent = currentService;
    if (timingEl) timingEl.textContent = currentTiming;
    if (waitingEl) waitingEl.textContent = `${data.counts.waiting} Waiting`;

    if (currentToken !== lastToken && currentToken !== '—') {
      lastToken = currentToken;
      if (nowCard) {
        nowCard.classList.remove('flash-change');
        void nowCard.offsetWidth;
        nowCard.classList.add('flash-change');
      }
      if (soundEnabled) {
        RoyalPalace.playChime();
      }
      RoyalPalace.showToast(`Now Serving: ${currentToken} – ${currentName}`, 'info');
    }

    if (upNextList) {
      const items = Array.isArray(data.up_next) ? data.up_next.slice(0, 4) : [];
      if (items.length === 0) {
        upNextList.innerHTML = '<li class="up-next-item"><span class="up-next-text">No customers in queue</span></li>';
      } else {
        upNextList.innerHTML = items.map((item, idx) => {
          const isServing = item.status === 'Serving';
          return `<li class="up-next-item ${isServing ? 'is-serving' : ''}">
            <div class="up-next-left">
              <span class="up-next-index">${idx + 1}</span>
              <span class="up-next-text">${RoyalPalace.escapeHtml(item.token_number)} &ndash; ${RoyalPalace.escapeHtml(item.customer_name)}</span>
            </div>
            <span class="up-next-badge">${isServing ? 'Serving' : 'Waiting'}</span>
          </li>`;
        }).join('');
      }
    }
  }

  async function pollBoard() {
    try {
      const res = await fetch('api/queue_status.php?limit=10', { cache: 'no-store' });
      const data = await res.json();
      renderBoard(data);
    } catch (_) {
      // retry next interval
    }
  }

  if (soundToggle) {
    soundToggle.addEventListener('click', () => {
      soundEnabled = !soundEnabled;
      soundToggle.textContent = soundEnabled ? 'Chime: ON' : 'Chime: OFF';
      if (soundEnabled) RoyalPalace.playChime();
    });
  }

  if (fullscreenBtn) {
    fullscreenBtn.addEventListener('click', () => {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.().catch(() => {});
      } else {
        document.exitFullscreen?.().catch(() => {});
      }
    });
  }

  updateClock();
  setInterval(updateClock, 1000);
  setInterval(pollBoard, 4000);
});

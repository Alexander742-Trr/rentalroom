(function () {
  if (window.location.pathname.toLowerCase().endsWith('/call.php')) return;

  let activeCallId = 0;
  let showing = false;
  const appBase = (function () {
    const p = window.location.pathname || '/';
    const i = p.toLowerCase().indexOf('/rentalroom/');
    return i >= 0 ? p.slice(0, i + '/rentalroom/'.length) : '/rentalroom/';
  })();
  const url = (path) => appBase.replace(/\/+$/, '/') + path.replace(/^\/+/, '');

  function ensureUi() {
    if (document.getElementById('globalIncomingCall')) return;

    const el = document.createElement('div');
    el.id = 'globalIncomingCall';
    el.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:10000;display:none;min-width:290px;background:#0f172a;color:#fff;border-radius:12px;box-shadow:0 10px 28px rgba(0,0,0,.35);overflow:hidden;';
    el.innerHTML = [
      '<div style="padding:10px 12px;background:#111827;font-size:12px;opacity:.9;">Incoming Call</div>',
      '<div style="padding:12px;">',
      '  <div id="gicName" style="font-weight:600;margin-bottom:4px;"></div>',
      '  <div id="gicType" style="font-size:12px;color:#cbd5e1;margin-bottom:10px;"></div>',
      '  <div style="display:flex;gap:8px;">',
      '    <button id="gicPick" type="button" style="flex:1;border:0;padding:8px;border-radius:8px;background:#16a34a;color:#fff;cursor:pointer;">Pick</button>',
      '    <button id="gicReject" type="button" style="flex:1;border:0;padding:8px;border-radius:8px;background:#dc2626;color:#fff;cursor:pointer;">Reject</button>',
      '  </div>',
      '</div>'
    ].join('');

    document.body.appendChild(el);

    document.getElementById('gicPick').addEventListener('click', async function () {
      if (!activeCallId) return;
      const payload = window.__incomingPayload || {};
      await callEvent('accept', activeCallId);
      await sendSignal(payload.caller_id, 'accept', { call_id: activeCallId });
      window.location.href = url('chat_system/call.php') + '?user_id=' + payload.caller_id + '&call_id=' + activeCallId + '&mode=' + (payload.call_type || 'audio');
    });

    document.getElementById('gicReject').addEventListener('click', async function () {
      if (!activeCallId) return;
      const payload = window.__incomingPayload || {};
      await callEvent('reject', activeCallId);
      await sendSignal(payload.caller_id, 'reject', { call_id: activeCallId });
      hideUi();
    });
  }

  function showUi(payload) {
    ensureUi();
    activeCallId = parseInt(payload.id, 10);
    window.__incomingPayload = payload;

    document.getElementById('gicName').textContent = payload.caller_name || 'Unknown';
    document.getElementById('gicType').textContent = (payload.call_type === 'video' ? 'Video call' : 'Audio call') + ' is ringing...';
    document.getElementById('globalIncomingCall').style.display = 'block';
    showing = true;
  }

  function hideUi() {
    const box = document.getElementById('globalIncomingCall');
    if (box) box.style.display = 'none';
    showing = false;
    activeCallId = 0;
    window.__incomingPayload = null;
  }

  async function callEvent(action, callId) {
    const fd = new FormData();
    fd.append('action', action);
    fd.append('call_id', String(callId));
    const r = await fetch(url('chat_system/call_event.php'), { method: 'POST', body: fd });
    return await r.json();
  }

  async function sendSignal(peerId, type, payload) {
    const fd = new FormData();
    fd.append('peer_id', String(peerId));
    fd.append('type', type);
    fd.append('payload', JSON.stringify(payload || {}));
    await fetch(url('chat_system/call_signal.php'), { method: 'POST', body: fd });
  }

  async function pollIncoming() {
    try {
      const res = await fetch(url('chat_system/call_incoming.php'), { cache: 'no-store' });
      const data = await res.json();
      if (!data.ok) return;

      if (data.incoming && data.incoming.id) {
        const id = parseInt(data.incoming.id, 10);
        if (!showing || activeCallId !== id) {
          showUi(data.incoming);
        }
      } else if (showing) {
        hideUi();
      }
    } catch {}
  }

  ensureUi();
  pollIncoming();
  setInterval(pollIncoming, 1200);
})();


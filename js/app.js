/* TapauNiaga front-end behaviour. The pages are rendered by PHP from the database;
   this file only adds the small interactive touches from the design. */
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const FLOW = ['pending', 'confirmed', 'preparing', 'ready', 'completed'];

const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const badge = s => `<span class="status ${esc(s)}">${esc(s[0].toUpperCase() + s.slice(1))}</span>`;
const stepper = s => {
  const i = FLOW.indexOf(s);
  if (i < 0) return '';
  return `<div class="steps" aria-hidden="true">${FLOW.map((_, k) => `<div class="${k < i ? 'done' : k === i ? 'now' : ''}"></div>`).join('')}</div>`;
};

/* MENU: stall chips filter the food cards (customer/menu.php) */
function initMenu() {
  const chips = $('#chips');
  if (!chips) return;
  chips.addEventListener('click', e => {
    const b = e.target.closest('.stall-chip');
    if (!b) return;
    $$('.stall-chip').forEach(x => x.classList.toggle('on', x === b));
    $$('#menuGrid [data-vendor]').forEach(card => {
      card.hidden = b.dataset.s !== 'All' && card.dataset.vendor !== b.dataset.s;
    });
  });
}

/* MY ORDERS: refresh each order's badge + progress bar every 8s (customer/orders.php) */
function initOrders() {
  const list = $('#orderList');
  if (!list || !$('[data-order]', list)) return;
  const timer = setInterval(async () => {
    try {
      const r = await fetch('get_orders.php', { headers: { Accept: 'application/json' } });
      if (r.status === 401) { clearInterval(timer); return; }
      if (!r.ok) return;
      for (const o of await r.json()) {
        const card = $(`[data-order="${Number(o.order_id)}"]`, list);
        if (!card || card.dataset.status === o.order_status) continue;
        card.dataset.status = o.order_status;
        $('.st', card).innerHTML = badge(o.order_status);
        $('.stp', card).innerHTML = stepper(o.order_status);
      }
    } catch (_) { /* offline for a moment: try again next tick */ }
  }, 8000);
}

/* VENDOR DASHBOARD (vendor/dashboard.php): auto-save switches, delete modal, status filter,
   order status changes via fetch(), and polling for new orders */
function initVendor() {
  const orders = $('#vOrders');
  if (!orders) return;

  // Switches (stall open, item available) save as soon as they are flipped
  $$('.auto-submit').forEach(sw => sw.addEventListener('change', () => sw.form.submit()));

  // "Reject" asks first
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-confirm]');
    if (b && !confirm(b.dataset.confirm)) e.preventDefault();
  });

  // Delete opens the confirmation modal with the right item filled in
  const modalEl = $('#delModal');
  if (modalEl) {
    const modal = new bootstrap.Modal(modalEl);
    $('#vMenu')?.addEventListener('click', e => {
      const d = e.target.closest('.del');
      if (!d) return;
      $('#delItem').value = d.dataset.item;
      $('#delName').textContent = '"' + d.dataset.name + '"';
      modal.show();
    });
  }

  // Status chips: show only the order cards with the chosen status
  let filter = 'all';
  const applyFilter = () => {
    const cards = $$('[data-status]', orders);
    cards.forEach(c => { c.hidden = filter !== 'all' && c.dataset.status !== filter; });
    const none = $('#noMatch');
    if (none) none.hidden = !cards.length || cards.some(c => !c.hidden);
  };
  $('#statusChips')?.addEventListener('click', e => {
    const b = e.target.closest('.stall-chip');
    if (!b) return;
    $$('#statusChips .stall-chip').forEach(x => x.classList.toggle('on', x === b));
    filter = b.dataset.s;
    applyFilter();
  });

  // Order buttons: send the new status with fetch() and update the card in place.
  // Flow: click -> POST update_order.php (order_id, order_status) -> UPDATE orders -> JSON -> DOM.
  // If anything unexpected comes back (e.g. session expired) the form is submitted normally.
  orders.addEventListener('submit', async e => {
    const form = e.target.closest('.order-form');
    if (!form) return;
    e.preventDefault();
    const btn = e.submitter;
    const body = new FormData(form);
    if (btn?.name) body.set(btn.name, btn.value);
    $$('button', form).forEach(b => { b.disabled = true; });

    let j;
    try {
      const r = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
      j = await r.json();
    } catch (_) {
      // Not JSON (logged out, server error page...): fall back to the normal POST + redirect
      if (btn?.name) form.insertAdjacentHTML('beforeend',
        `<input type="hidden" name="${esc(btn.name)}" value="${esc(btn.value)}">`);
      form.submit();
      return;
    }

    const col  = form.closest('[data-status]');
    const card = form.closest('[data-order]');
    if (!j.ok) {
      $$('button', form).forEach(b => { b.disabled = false; });
      showNote(j.message, 'err');
      return;
    }

    // Tiles and tab badge
    $('#statPending').textContent = j.pending;
    $('#statActive').textContent  = j.active;
    const tabBadge = $('#tabPending');
    tabBadge.textContent = j.pending;
    tabBadge.hidden = !j.pending;
    showNote(j.message, 'ok');

    if (!j.buttons.length) {
      // Completed or cancelled: the order leaves the "in progress" list
      col.remove();
      if (!$('[data-status]', orders)) {
        orders.insertAdjacentHTML('afterbegin',
          '<div class="col-12"><div class="panel text-muted">No orders in progress. New orders will show up here.</div></div>');
      }
    } else {
      col.dataset.status = j.status;
      $('.st', card).innerHTML  = badge(j.status);
      $('.stp', card).innerHTML = stepper(j.status);
      $$('button', form).forEach(b => b.remove());
      for (const b of j.buttons) {
        const cls = b.status === 'cancelled' ? 'btn-outline-danger' : (b.status === 'confirmed' ? 'btn-navy' : 'btn-tapau');
        const confirmMsg = b.status === 'cancelled'
          ? ` data-confirm="Reject order #${Number(j.order_id)}? The student will see it as cancelled."` : '';
        form.insertAdjacentHTML('beforeend',
          `<button class="btn ${cls}" name="order_status" value="${esc(b.status)}"${confirmMsg}>${esc(b.label)}</button>`);
      }
    }
    applyFilter();
  });

  // Short status message above the orders (replaces the flash message of a page reload)
  function showNote(msg, type) {
    let n = $('#ajaxNote');
    if (!n) {
      n = document.createElement('div');
      n.id = 'ajaxNote';
      n.setAttribute('role', 'status');
      orders.before(n);
    }
    n.className = 'flash ' + (type === 'err' ? 'err' : 'ok');
    n.textContent = msg;
  }

  // Keep the URL in step with the open tab, so a reload stays on it
  $$('[data-bs-toggle="pill"]').forEach(t => t.addEventListener('shown.bs.tab', () => {
    history.replaceState(null, '', t.dataset.bsTarget === '#tMenu' ? '?tab=menu' : 'dashboard.php');
  }));

  // Poll for new orders and show a banner instead of reloading under the vendor's hands
  const latest = Number(orders.dataset.latest);
  const timer = setInterval(async () => {
    try {
      const r = await fetch('get_orders.php', { headers: { Accept: 'application/json' } });
      if (r.status === 401) { clearInterval(timer); return; }
      if (!r.ok) return;
      const j = await r.json();
      if (j.latest_order_id > latest) {
        $('#newOrderBanner').classList.remove('d-none');
        document.title = '(' + j.pending + ') New order · TapauNiaga';
        clearInterval(timer);
      }
    } catch (_) { /* try again next tick */ }
  }, 15000);
}

document.addEventListener('DOMContentLoaded', () => {
  initMenu();
  initOrders();
  initVendor();
});

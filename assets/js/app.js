(() => {
  const DATA = window.NGC_DATA || {
    menu: [], deliveryFee: 8000, freeDeliveryMin: 75000,
    isOpen: true, whatsapp: '', storeName: 'Nasi Goreng Captain',
    tableFromQr: '', qrisImage: '', qrisNote: '', isVercel: false
  };
  const PORTION_EXTRA = { Reguler: 0, Jumbo: 6000 };
  const TOPPING_PRICES = {
    'Telur ceplok': 4000,
    'Telur dadar': 4000,
    'Ayam suwir': 6000,
    'Sosis': 5000,
    'Pete': 6000,
    'Keju parut': 5000,
  };
  const STATUS_LABEL = {
    menunggu: 'Menunggu konfirmasi',
    diproses: 'Diproses di dapur',
    siap: 'Siap diambil / diantar',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
  };

  const CART_KEY = 'ngc_cart_v1';
  let cart = [];
  let activeItem = null;
  let activeLightboxItem = null;
  let modalQty = 1;
  let appliedPromo = null;
  let deferredInstallPrompt = null;

  const rupiah = (n) => 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  try {
    const saved = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
    if (Array.isArray(saved)) cart = saved;
  } catch { cart = []; }

  const saveCart = () => {
    try { localStorage.setItem(CART_KEY, JSON.stringify(cart)); } catch {}
  };

  // Service Worker (PWA)
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      const swPath = DATA.isVercel ? '/sw.js' : 'sw.js';
      navigator.serviceWorker.register(swPath).catch(() => {});
    });
  }

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    const btn = document.getElementById('installAppBtn');
    if (btn) btn.hidden = false;
  });

  document.getElementById('installAppBtn')?.addEventListener('click', async () => {
    if (!deferredInstallPrompt) return;
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    const btn = document.getElementById('installAppBtn');
    if (btn) btn.hidden = true;
  });

  // Sticky Header Shadow
  const header = document.getElementById('siteHeader');
  const updateHeader = () => header?.classList.toggle('is-scrolled', window.scrollY > 24);
  updateHeader();
  window.addEventListener('scroll', updateHeader, { passive: true });

  // Mobile Solid Nav Drawer
  const menuToggleBtn = document.getElementById('menuToggleBtn');
  const navLinks = document.getElementById('navLinks');
  const closeNav = () => {
    navLinks?.classList.remove('is-open');
    menuToggleBtn?.setAttribute('aria-expanded', 'false');
  };
  menuToggleBtn?.addEventListener('click', () => {
    const open = navLinks?.classList.toggle('is-open');
    menuToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  navLinks?.querySelectorAll('a').forEach((a) => a.addEventListener('click', closeNav));

  // Search button in header jumps & focuses #menuSearch
  document.getElementById('searchNavBtn')?.addEventListener('click', () => {
    setTimeout(() => document.getElementById('menuSearch')?.focus(), 250);
  });

  // Back to top
  document.getElementById('backToTop')?.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // About Tabs (Visi / Misi / Latar Belakang)
  const aboutTabs = Array.from(document.querySelectorAll('#aboutTabs [role="tab"]'));
  aboutTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      aboutTabs.forEach((t) => {
        const active = t === tab;
        t.setAttribute('aria-selected', active ? 'true' : 'false');
        t.classList.toggle('is-active', active);
        t.tabIndex = active ? 0 : -1;
        const panel = document.getElementById(t.getAttribute('aria-controls') || '');
        if (panel) panel.hidden = !active;
      });
    });
  });

  // Category filter & search
  let activeCategory = 'Semua';
  const menuSearch = document.getElementById('menuSearch');
  const menuCount = document.getElementById('menuCount');
  const emptySearch = document.getElementById('emptySearch');

  const applyFilter = () => {
    const q = (menuSearch?.value || '').trim().toLowerCase();
    let visible = 0;
    document.querySelectorAll('#menuGrid .menu-item').forEach((el) => {
      const matchCat = activeCategory === 'Semua' || el.dataset.category === activeCategory;
      const matchQ = q === '' || (el.dataset.name || '').includes(q);
      const show = matchCat && matchQ;
      el.hidden = !show;
      if (show) visible++;
    });
    if (menuCount) menuCount.textContent = `${visible} menu ditampilkan`;
    if (emptySearch) emptySearch.hidden = visible > 0;
  };

  document.querySelectorAll('#categoryTabs .filter-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#categoryTabs .filter-btn').forEach((b) => {
        b.classList.remove('is-active');
        b.setAttribute('aria-pressed', 'false');
      });
      btn.classList.add('is-active');
      btn.setAttribute('aria-pressed', 'true');
      activeCategory = btn.dataset.category || 'Semua';
      applyFilter();
    });
  });
  menuSearch?.addEventListener('input', applyFilter);
  document.getElementById('clearMenuSearch')?.addEventListener('click', () => {
    if (menuSearch) menuSearch.value = '';
    activeCategory = 'Semua';
    document.querySelectorAll('#categoryTabs .filter-btn').forEach((b) => {
      const isAll = (b.dataset.category || '') === 'Semua';
      b.classList.toggle('is-active', isAll);
      b.setAttribute('aria-pressed', isAll ? 'true' : 'false');
    });
    applyFilter();
  });
  applyFilter();

  // Lightbox Modal (for food cards & gallery)
  const lightboxModal = document.getElementById('lightboxModal');
  const openLightbox = (dataObj) => {
    if (!lightboxModal) return;
    activeLightboxItem = dataObj.id ? DATA.menu.find((m) => m.id === Number(dataObj.id)) : null;
    const imgEl = document.getElementById('lightboxImg');
    imgEl.src = dataObj.image || 'assets/img/menu-fallback.svg';
    imgEl.alt = dataObj.title || '';
    imgEl.onerror = () => { imgEl.src = 'assets/img/menu-fallback.svg'; };
    document.getElementById('lightboxTitle').textContent = dataObj.title || '';
    document.getElementById('lightboxDesc').textContent = dataObj.desc || '';
    document.getElementById('lightboxPrice').textContent = dataObj.price ? rupiah(dataObj.price) : '';
    const ratingEl = document.getElementById('lightboxRating');
    if (ratingEl) ratingEl.textContent = dataObj.rating ? `★ ${dataObj.rating}` : '';
    const orderBtn = document.getElementById('lightboxOrderBtn');
    if (orderBtn) {
      const canOrder = activeLightboxItem && activeLightboxItem.is_available;
      orderBtn.hidden = !canOrder;
    }
    lightboxModal.hidden = false;
  };
  document.querySelectorAll('[data-open-lightbox]').forEach((el) => {
    el.addEventListener('click', () => {
      openLightbox({
        id: el.dataset.itemId || '',
        title: el.dataset.title || '',
        desc: el.dataset.desc || '',
        image: el.dataset.image || '',
        price: el.dataset.price || '',
        rating: el.dataset.rating || '',
      });
    });
  });
  document.getElementById('closeLightboxBtn')?.addEventListener('click', () => { lightboxModal.hidden = true; });
  lightboxModal?.addEventListener('click', (e) => { if (e.target === lightboxModal) lightboxModal.hidden = true; });
  document.getElementById('lightboxOrderBtn')?.addEventListener('click', () => {
    lightboxModal.hidden = true;
    if (activeLightboxItem) openItemModal(activeLightboxItem.id);
  });

  // Item Customization Modal
  const itemModal = document.getElementById('itemModal');
  const itemQtyVal = document.getElementById('itemQtyVal');

  const calcModalUnit = () => {
    if (!activeItem) return 0;
    const portion = document.querySelector('input[name="portion"]:checked')?.value || 'Reguler';
    let extra = PORTION_EXTRA[portion] || 0;
    document.querySelectorAll('#toppingOptions input:checked').forEach((cb) => {
      extra += TOPPING_PRICES[cb.value] || 0;
    });
    return activeItem.price + extra;
  };

  const refreshModalTotal = () => {
    const btn = document.getElementById('addToCartConfirm');
    if (!btn || !activeItem) return;
    btn.textContent = `Tambah ke keranjang (${rupiah(calcModalUnit() * modalQty)})`;
  };

  const openItemModal = (id) => {
    const found = DATA.menu.find((m) => m.id === id);
    if (!found || !found.is_available || !itemModal) return;
    activeItem = found;
    modalQty = 1;
    itemQtyVal.textContent = '1';
    document.getElementById('itemModalTitle').textContent = found.name;
    document.getElementById('itemModalBasePrice').textContent = rupiah(found.price);
    document.getElementById('itemModalDesc').textContent = found.description || '';
    const imgEl = document.getElementById('itemModalImg');
    imgEl.src = found.image || 'assets/img/menu-fallback.svg';
    imgEl.alt = found.name;
    imgEl.onerror = () => { imgEl.src = 'assets/img/menu-fallback.svg'; };
    const spiceDef = document.querySelector('input[name="spice"][value="Sedang"]');
    if (spiceDef) spiceDef.checked = true;
    const portDef = document.querySelector('input[name="portion"][value="Reguler"]');
    if (portDef) portDef.checked = true;
    document.querySelectorAll('#toppingOptions input').forEach((cb) => (cb.checked = false));
    document.getElementById('itemNoteInput').value = '';
    refreshModalTotal();
    itemModal.hidden = false;
  };

  document.querySelectorAll('[data-open-item]').forEach((btn) => {
    btn.addEventListener('click', () => openItemModal(Number(btn.dataset.openItem)));
  });
  document.getElementById('closeItemModal')?.addEventListener('click', () => { itemModal.hidden = true; });
  itemModal?.addEventListener('click', (e) => { if (e.target === itemModal) itemModal.hidden = true; });
  document.querySelectorAll('input[name="portion"], #toppingOptions input').forEach((el) => {
    el.addEventListener('change', refreshModalTotal);
  });
  document.getElementById('itemQtyMinus')?.addEventListener('click', () => {
    modalQty = Math.max(1, modalQty - 1);
    itemQtyVal.textContent = String(modalQty);
    refreshModalTotal();
  });
  document.getElementById('itemQtyPlus')?.addEventListener('click', () => {
    modalQty = Math.min(50, modalQty + 1);
    itemQtyVal.textContent = String(modalQty);
    refreshModalTotal();
  });

  document.getElementById('addToCartConfirm')?.addEventListener('click', () => {
    if (!activeItem) return;
    const spice = document.querySelector('input[name="spice"]:checked')?.value || 'Sedang';
    const portion = document.querySelector('input[name="portion"]:checked')?.value || 'Reguler';
    const toppings = Array.from(document.querySelectorAll('#toppingOptions input:checked')).map((cb) => cb.value).sort();
    const itemNote = (document.getElementById('itemNoteInput').value || '').trim();
    const unitPrice = calcModalUnit();
    const key = [activeItem.id, spice, portion, toppings.join(','), itemNote].join('|');

    const existing = cart.find((c) => c.key === key);
    if (existing) {
      existing.qty = Math.min(50, existing.qty + modalQty);
    } else {
      cart.push({
        key,
        id: activeItem.id,
        name: activeItem.name,
        qty: modalQty,
        spice,
        portion,
        toppings,
        item_note: itemNote,
        unit_price: unitPrice,
      });
    }
    saveCart();
    renderCart();
    itemModal.hidden = true;
  });

  // Cart Drawer & Checkout
  const cartDrawer = document.getElementById('cartDrawer');
  const openCart = () => {
    document.getElementById('orderSuccessBox').hidden = true;
    renderCart();
    cartDrawer.hidden = false;
  };
  document.getElementById('openCartBtn')?.addEventListener('click', openCart);
  document.getElementById('mobileOpenCartBtn')?.addEventListener('click', openCart);
  document.getElementById('closeCartDrawer')?.addEventListener('click', () => { cartDrawer.hidden = true; });
  cartDrawer?.addEventListener('click', (e) => { if (e.target === cartDrawer) cartDrawer.hidden = true; });

  const getServiceType = () => document.querySelector('input[name="service_type"]:checked')?.value || 'takeaway';

  const calcTotals = () => {
    const subtotal = cart.reduce((acc, it) => acc + it.unit_price * it.qty, 0);
    let discount = 0;
    if (appliedPromo && subtotal >= (appliedPromo.min_subtotal || 0)) {
      discount = appliedPromo.type === 'percent'
        ? Math.floor(subtotal * appliedPromo.amount / 100)
        : appliedPromo.amount;
      discount = Math.min(discount, subtotal);
    }
    const service = getServiceType();
    const deliveryFee = (service === 'delivery' && (DATA.freeDeliveryMin === 0 || subtotal < DATA.freeDeliveryMin))
      ? DATA.deliveryFee
      : 0;
    return { subtotal, discount, deliveryFee, total: Math.max(0, subtotal - discount + deliveryFee) };
  };

  const renderCart = () => {
    const totalQty = cart.reduce((acc, it) => acc + it.qty, 0);
    const { subtotal, discount, deliveryFee, total } = calcTotals();

    const countBadge = document.getElementById('cartCount');
    if (countBadge) countBadge.textContent = String(totalQty);
    const mobileBar = document.getElementById('mobileCartBar');
    if (mobileBar) {
      mobileBar.hidden = totalQty === 0;
      document.getElementById('mobileCartSummary').textContent = `${totalQty} item`;
      document.getElementById('mobileCartTotal').textContent = rupiah(total);
    }

    const listEl = document.getElementById('cartItemsList');
    const emptyEl = document.getElementById('emptyCartMsg');
    const checkoutSec = document.getElementById('checkoutSection');
    const successBox = document.getElementById('orderSuccessBox');

    if (totalQty === 0) {
      listEl.innerHTML = '';
      emptyEl.hidden = !successBox.hidden;
      checkoutSec.hidden = true;
      return;
    }

    emptyEl.hidden = true;
    checkoutSec.hidden = false;

    listEl.innerHTML = cart.map((it, idx) => {
      const meta = [it.portion, it.spice, ...(it.toppings || [])].filter(Boolean).join(', ');
      const note = it.item_note ? `<div class="cart-row-meta">Catatan: ${esc(it.item_note)}</div>` : '';
      return `
        <div class="cart-row">
          <div>
            <strong>${esc(it.name)}</strong>
            <div class="cart-row-meta">${esc(meta)}</div>
            ${note}
          </div>
          <div class="cart-row-right">
            <strong class="num">${rupiah(it.unit_price * it.qty)}</strong>
            <div class="cart-row-qty">
              <button type="button" data-cart-dec="${idx}" aria-label="Kurangi">−</button>
              <span class="num">${it.qty}</span>
              <button type="button" data-cart-inc="${idx}" aria-label="Tambah">+</button>
            </div>
          </div>
        </div>
      `;
    }).join('');

    listEl.querySelectorAll('[data-cart-dec]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const i = Number(btn.dataset.cartDec);
        cart[i].qty -= 1;
        if (cart[i].qty <= 0) cart.splice(i, 1);
        saveCart();
        renderCart();
      });
    });
    listEl.querySelectorAll('[data-cart-inc]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const i = Number(btn.dataset.cartInc);
        cart[i].qty = Math.min(50, cart[i].qty + 1);
        saveCart();
        renderCart();
      });
    });

    document.getElementById('sumSubtotal').textContent = rupiah(subtotal);
    const dRow = document.getElementById('sumDiscountRow');
    dRow.hidden = discount <= 0;
    document.getElementById('sumDiscount').textContent = '-' + rupiah(discount);
    const delRow = document.getElementById('sumDeliveryRow');
    delRow.hidden = getServiceType() !== 'delivery';
    document.getElementById('sumDelivery').textContent = deliveryFee === 0 ? 'Gratis' : rupiah(deliveryFee);
    document.getElementById('sumTotal').textContent = rupiah(total);
  };

  // Service Mode Fields
  const syncServiceFields = () => {
    const svc = getServiceType();
    document.getElementById('tableNoWrap').hidden = svc !== 'dinein';
    document.getElementById('pickupTimeWrap').hidden = svc !== 'takeaway';
    document.getElementById('deliveryAddrWrap').hidden = svc !== 'delivery';
    renderCart();
  };
  document.querySelectorAll('input[name="service_type"]').forEach((r) => r.addEventListener('change', syncServiceFields));
  if (DATA.tableFromQr) {
    const dineRadio = document.querySelector('input[name="service_type"][value="dinein"]');
    if (dineRadio) dineRadio.checked = true;
  }
  syncServiceFields();

  // Promo Checker
  document.getElementById('applyPromoBtn')?.addEventListener('click', async () => {
    const code = (document.getElementById('promoInput').value || '').trim().toUpperCase();
    const fb = document.getElementById('promoFeedback');
    const subtotal = cart.reduce((acc, it) => acc + it.unit_price * it.qty, 0);
    if (!code) return;
    fb.hidden = false;
    fb.classList.remove('is-ok');
    fb.textContent = 'Memeriksa kode promo...';
    try {
      const res = await fetch(`api/order.php?action=check_promo&code=${encodeURIComponent(code)}&subtotal=${subtotal}`);
      const json = await res.json();
      if (!json.ok) {
        appliedPromo = null;
        fb.textContent = json.message || 'Kode promo tidak berlaku.';
      } else {
        appliedPromo = {
          code: json.code,
          type: json.type,
          amount: json.amount,
          min_subtotal: Number(json.min_subtotal) || 0,
        };
        fb.classList.add('is-ok');
        fb.textContent = json.message;
      }
    } catch {
      fb.textContent = 'Gagal memeriksa kode promo.';
    }
    renderCart();
  });

  // Checkout Submission
  document.getElementById('checkoutForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const errEl = document.getElementById('checkoutError');
    const submitBtn = document.getElementById('submitOrderBtn');
    errEl.hidden = true;

    const payload = {
      customer_name: document.getElementById('custName').value.trim(),
      customer_phone: document.getElementById('custPhone').value.trim(),
      service_type: getServiceType(),
      table_no: document.getElementById('tableNo').value.trim(),
      pickup_time: document.getElementById('pickupTime').value.trim(),
      delivery_address: document.getElementById('deliveryAddr').value.trim(),
      payment_method: document.querySelector('input[name="payment_method"]:checked')?.value || 'qris',
      promo_code: appliedPromo ? appliedPromo.code : '',
      note: document.getElementById('orderNote').value.trim(),
      items: cart.map((c) => ({
        id: c.id,
        qty: c.qty,
        spice: c.spice,
        portion: c.portion,
        toppings: c.toppings,
        item_note: c.item_note,
      })),
    };

    submitBtn.disabled = true;
    submitBtn.textContent = 'Mengirim pesanan...';

    try {
      const res = await fetch('api/order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!json.ok) {
        errEl.textContent = json.message || 'Gagal membuat pesanan.';
        errEl.hidden = false;
        submitBtn.disabled = false;
        submitBtn.textContent = 'Buat pesanan';
        return;
      }

      const svcMap = { dinein: 'Makan di tempat', takeaway: 'Ambil sendiri', delivery: 'Pesan antar' };
      const lines = [
        `Halo ${DATA.storeName}, saya sudah membuat pesanan:`,
        `Kode: ${json.order_code}`,
        `Nama: ${payload.customer_name}`,
        `Layanan: ${svcMap[payload.service_type] || payload.service_type}`,
      ];
      if (payload.service_type === 'dinein') lines.push(`Meja: ${payload.table_no}`);
      if (payload.service_type === 'takeaway' && payload.pickup_time) lines.push(`Ambil: ${payload.pickup_time}`);
      if (payload.service_type === 'delivery') lines.push(`Alamat: ${payload.delivery_address}`);
      lines.push('', 'Pesanan:');
      (json.items || []).forEach((it) => {
        lines.push(`- ${it.qty}x ${it.name} (${it.portion}, ${it.spice}${it.toppings?.length ? ', ' + it.toppings.join(', ') : ''}) ${rupiah(it.line_total)}`);
      });
      lines.push('', `Total: ${rupiah(json.total)} (${payload.payment_method.toUpperCase()})`);
      const orderSummaryText = lines.join('\n');
      const hasWa = String(DATA.whatsapp || '').replace(/[^0-9]/g, '') !== '';
      const waUrl = hasWa ? `https://wa.me/${String(DATA.whatsapp).replace(/[^0-9]/g, '')}?text=${encodeURIComponent(orderSummaryText)}` : '';

      cart = [];
      appliedPromo = null;
      saveCart();
      renderCart();

      const qrisHtml = (payload.payment_method === 'qris' && DATA.qrisImage)
        ? `<img src="${esc(DATA.qrisImage)}" alt="Kode QRIS" style="max-width:220px;margin:12px auto;border-radius:6px;">`
        : '';

      const box = document.getElementById('orderSuccessBox');
      box.innerHTML = `
        <div class="success-box">
          <h3>Pesanan berhasil dibuat</h3>
          <div class="success-code num">${esc(json.order_code)}</div>
          <p class="muted" style="font-size:13.5px;">Simpan kode ini untuk memantau status masakan di bagian Lacak Pesanan.</p>
          ${payload.payment_method === 'qris' ? `<p class="muted" style="margin-top:8px;font-size:13.5px;">${esc(DATA.qrisNote)}</p>${qrisHtml}` : ''}
          <div class="total-line grand" style="margin-top:14px;"><strong>Total bayar</strong><strong class="num">${rupiah(json.total)}</strong></div>
          <div class="success-actions">
            ${hasWa ? `<a class="btn-primary full" href="${waUrl}" target="_blank" rel="noopener noreferrer">Kirim ke WhatsApp</a>` : ''}
            <button type="button" class="btn-outline" id="copyOrderBtn">Salin ringkasan pesanan</button>
            <button type="button" class="btn-outline" id="trackNewOrderBtn">Lacak pesanan ini</button>
          </div>
        </div>
      `;
      box.hidden = false;
      document.getElementById('emptyCartMsg').hidden = true;

      document.getElementById('copyOrderBtn')?.addEventListener('click', async (ev) => {
        try {
          await navigator.clipboard.writeText(orderSummaryText);
          ev.currentTarget.textContent = 'Ringkasan disalin!';
        } catch {
          ev.currentTarget.textContent = 'Gagal menyalin otomatis';
        }
      });

      document.getElementById('trackNewOrderBtn')?.addEventListener('click', () => {
        cartDrawer.hidden = true;
        document.getElementById('trackCodeInput').value = json.order_code;
        document.getElementById('lacak').scrollIntoView({ behavior: 'smooth' });
        document.getElementById('trackForm').dispatchEvent(new Event('submit', { cancelable: true }));
      });
    } catch {
      errEl.textContent = 'Terjadi gangguan koneksi saat mengirim pesanan.';
      errEl.hidden = false;
    } finally {
      submitBtn.disabled = !DATA.isOpen;
      submitBtn.textContent = DATA.isOpen ? 'Buat pesanan' : 'Toko sedang tutup';
    }
  });

  // Track Order Form
  document.getElementById('trackForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const code = document.getElementById('trackCodeInput').value.trim().toUpperCase();
    const resBox = document.getElementById('trackResult');
    if (!code) return;
    resBox.hidden = false;
    resBox.innerHTML = '<p class="muted" style="margin:0;">Memeriksa status pesanan...</p>';
    try {
      const res = await fetch(`api/order.php?action=track&code=${encodeURIComponent(code)}`);
      const json = await res.json();
      if (!json.ok) {
        resBox.innerHTML = `<p class="checkout-error">${esc(json.message || 'Pesanan tidak ditemukan.')}</p>`;
        return;
      }
      const o = json.order;
      const itemsHtml = (o.items || []).map((it) =>
        `<div class="total-line"><span>${it.qty}x ${esc(it.name)} (${esc(it.portion)}, ${esc(it.spice)})</span><span class="num">${rupiah(it.line_total)}</span></div>`
      ).join('');
      resBox.innerHTML = `
        <div class="track-status-head">
          <div>
            <strong class="num">${esc(o.order_code)}</strong>
            <div class="cart-row-meta">${esc(o.customer_name)}</div>
          </div>
          <span class="track-status-label">${esc(STATUS_LABEL[o.status] || o.status)}</span>
        </div>
        ${itemsHtml}
        <div class="total-line grand"><strong>Total</strong><strong class="num">${rupiah(o.total_amount)}</strong></div>
      `;
    } catch {
      resBox.innerHTML = '<p class="checkout-error">Gagal memuat status pesanan.</p>';
    }
  });

  // Package button pre-fills Contact Form
  document.querySelectorAll('[data-package-topic]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const topicEl = document.getElementById('contactTopic');
      const msgEl = document.getElementById('contactMessage');
      if (topicEl) topicEl.value = 'catering';
      if (msgEl) {
        msgEl.value = `Halo, saya tertarik dengan ${btn.dataset.packageTopic}. Mohon informasi harga akhir, minimum porsi, dan pengiriman untuk acara saya pada tanggal ... jumlah ... porsi di ...`;
      }
      document.getElementById('kontak')?.scrollIntoView({ behavior: 'smooth' });
      setTimeout(() => msgEl?.focus(), 400);
    });
  });

  // Contact Form -> api/order.php?action=contact
  const contactForm = document.getElementById('contactForm');
  contactForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const submitBtn = document.getElementById('contactSubmitBtn');
    const statusEl = document.getElementById('draftStatus');
    const placeholderEl = document.getElementById('draftPlaceholder');
    const previewEl = document.getElementById('draftPreview');
    const draftTextEl = document.getElementById('draftText');
    const waDraftEl = document.getElementById('whatsappDraftLink');
    const fd = new FormData(contactForm);

    statusEl.classList.remove('is-err');
    statusEl.textContent = 'Mengirim pesan...';
    submitBtn.disabled = true;

    try {
      const res = await fetch('api/order.php?action=contact', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          name: String(fd.get('name') || '').trim(),
          email: String(fd.get('email') || '').trim(),
          topic: String(fd.get('topic') || 'general'),
          message: String(fd.get('message') || '').trim(),
          website: String(fd.get('website') || ''),
        }),
      });
      const json = await res.json();
      if (!json.ok) {
        statusEl.classList.add('is-err');
        statusEl.textContent = json.message || 'Pesan belum berhasil dikirim.';
        return;
      }
      statusEl.textContent = json.message || 'Pesan tersimpan!';
      if (json.draft) {
        placeholderEl.hidden = true;
        draftTextEl.value = json.draft;
        previewEl.hidden = false;
        if (json.wa_url) {
          waDraftEl.href = json.wa_url;
          waDraftEl.hidden = false;
        } else {
          waDraftEl.hidden = true;
        }
      }
      contactForm.reset();
    } catch {
      statusEl.classList.add('is-err');
      statusEl.textContent = 'Terjadi gangguan jaringan saat mengirim pesan.';
    } finally {
      submitBtn.disabled = false;
    }
  });

  document.getElementById('copyDraftBtn')?.addEventListener('click', async (e) => {
    const draft = document.getElementById('draftText')?.value || '';
    const statusEl = document.getElementById('draftStatus');
    if (!draft) return;
    try {
      await navigator.clipboard.writeText(draft);
      statusEl.classList.remove('is-err');
      statusEl.textContent = 'Salinan pesan berhasil disalin ke clipboard.';
      e.currentTarget.textContent = 'Tersalin!';
      setTimeout(() => { e.currentTarget.textContent = 'Salin Pesan'; }, 2000);
    } catch {
      statusEl.textContent = 'Pilih teks di kotak lalu salin manual.';
    }
  });

  // Escape key closes open overlays
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (itemModal && !itemModal.hidden) itemModal.hidden = true;
      if (cartDrawer && !cartDrawer.hidden) cartDrawer.hidden = true;
      if (lightboxModal && !lightboxModal.hidden) lightboxModal.hidden = true;
      closeNav();
    }
  });
})();

// app_web/public/js/gastrohub.js
// JavaScript nativo (sin frameworks ni Node.js) para filtros, TPV tactil, KDS, Admin y Reparto

document.addEventListener('DOMContentLoaded', () => {
  // Utilidad: aviso flotante (toast) en esquina inferior derecha
  let toastEl = document.getElementById('gh-toast');
  if (!toastEl) {
    toastEl = document.createElement('div');
    toastEl.id = 'gh-toast';
    toastEl.className = 'gh-toast';
    document.body.appendChild(toastEl);
  }
  let toastTimer = null;
  const showToast = (msg) => {
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 3200);
  };

  const formatEur = (n) => `${Number(n).toFixed(2).replace('.', ',')} €`;

  // 0. Botones de toast, modales y formularios de vista previa
  document.querySelectorAll('[data-toast]').forEach((el) => {
    el.addEventListener('click', () => showToast(el.dataset.toast));
  });

  document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const m = document.getElementById(btn.dataset.openModal);
      if (m) m.classList.add('open');
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      btn.closest('.gh-modal-backdrop')?.classList.remove('open');
    });
  });

  document.querySelectorAll('.gh-modal-backdrop').forEach((bg) => {
    bg.addEventListener('click', (e) => {
      if (e.target === bg) bg.classList.remove('open');
    });
  });

  document.querySelectorAll('form[data-demo-form]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      form.closest('.gh-modal-backdrop')?.classList.remove('open');
      showToast(form.dataset.demoForm);
    });
  });

  // 1. Pestanas del Panel de Administracion (/admin)
  document.querySelectorAll('[data-admin-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-admin-tab]').forEach((b) => b.classList.remove('active'));
      document.querySelectorAll('.admin-panel-section').forEach((s) => s.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById(btn.dataset.adminTab)?.classList.add('active');
    });
  });

  // 2. Filtro de alergenos y carrito interactivo en la Carta Digital (/carta)
  const chips = document.querySelectorAll('.allergen-chip');
  if (chips.length > 0) {
    const excluded = new Set(['mustard']);
    const applyFilter = () => {
      document.querySelectorAll('.dish-card').forEach((card) => {
        const codes = (card.dataset.allergens || '').split(',').filter(Boolean);
        const hidden = codes.some((c) => excluded.has(c));
        card.style.display = hidden ? 'none' : 'flex';
      });
      const counter = document.getElementById('excluded-count');
      if (counter) counter.textContent = `${excluded.size} excluido(s)`;
    };

    chips.forEach((chip) => {
      chip.addEventListener('click', () => {
        const code = chip.dataset.code;
        if (excluded.has(code)) {
          excluded.delete(code);
          chip.classList.remove('excluded');
        } else {
          excluded.add(code);
          chip.classList.add('excluded');
        }
        applyFilter();
      });
    });
    applyFilter();
  }

  // Selector de modalidad en /carta (Domicilio / Recoger / Mesa QR)
  document.querySelectorAll('[data-mode-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-mode-btn]').forEach((b) => {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline');
      });
      btn.classList.remove('btn-outline');
      btn.classList.add('btn-primary');
      showToast(`Modalidad seleccionada: ${btn.textContent.trim()}`);
    });
  });

  // Carrito interactivo en /carta
  const cartContainer = document.getElementById('client-cart-items');
  if (cartContainer) {
    const cart = [
      { name: 'Pizza Iberica de Bellota', price: 13.5, qty: 1 },
      { name: 'Ensalada Mediterranea de Pollo', price: 9.8, qty: 1 },
    ];
    let discountPct = 0.1;

    const renderCart = () => {
      cartContainer.innerHTML = '';
      let subtotal = 0;
      cart.forEach((item, idx) => {
        subtotal += item.price * item.qty;
        const row = document.createElement('div');
        row.className = 'ticket-row';
        row.innerHTML = `
          <span><strong>${item.qty}x</strong> ${item.name}</span>
          <span style="display:flex;align-items:center;gap:0.35rem;">
            <button type="button" class="qty-btn" data-cminus="${idx}">−</button>
            <button type="button" class="qty-btn" data-cplus="${idx}">+</button>
            <strong>${formatEur(item.price * item.qty)}</strong>
          </span>`;
        cartContainer.appendChild(row);
      });
      const dto = subtotal * discountPct;
      const total = Math.max(0, subtotal - dto);
      document.getElementById('client-cart-discount').textContent = `-${formatEur(dto)}`;
      document.getElementById('client-cart-total').textContent = formatEur(total);

      cartContainer.querySelectorAll('[data-cminus]').forEach((b) => {
        b.addEventListener('click', () => {
          const i = Number(b.dataset.cminus);
          cart[i].qty -= 1;
          if (cart[i].qty <= 0) cart.splice(i, 1);
          renderCart();
        });
      });
      cartContainer.querySelectorAll('[data-cplus]').forEach((b) => {
        b.addEventListener('click', () => {
          cart[Number(b.dataset.cplus)].qty += 1;
          renderCart();
        });
      });
    };

    document.querySelectorAll('[data-cart-add-name]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const name = btn.dataset.cartAddName;
        const price = Number(btn.dataset.cartAddPrice);
        const existing = cart.find((i) => i.name === name);
        if (existing) existing.qty += 1;
        else cart.push({ name, price, qty: 1 });
        renderCart();
        showToast(`Añadido: ${name}`);
      });
    });

    document.getElementById('client-apply-coupon')?.addEventListener('click', () => {
      const code = (document.getElementById('client-coupon')?.value || '').trim().toUpperCase();
      if (code === 'BIENVENIDA10') {
        discountPct = 0.1;
        showToast('Cupón BIENVENIDA10 aplicado (10 % de descuento)');
      } else {
        discountPct = 0;
        showToast('Cupón no reconocido (prueba con BIENVENIDA10)');
      }
      renderCart();
    });

    renderCart();
  }

  // Estrellas de valoracion en /carta
  document.querySelectorAll('#review-stars [data-star]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const val = Number(btn.dataset.star);
      document.querySelectorAll('#review-stars [data-star]').forEach((s) => {
        s.classList.toggle('lit', Number(s.dataset.star) <= val);
      });
    });
  });

  // 3. Comandero tactil interactivo del Camarero (/sala)
  const posTicketItems = document.getElementById('pos-ticket-items');
  if (posTicketItems) {
    let activeTarget = 'MESA 02';
    let payMethod = 'TARJETA';
    const posItems = [];

    const updateTarget = (label) => {
      activeTarget = label;
      const badge = document.getElementById('pos-active-target');
      if (badge) badge.textContent = label;
    };

    document.querySelectorAll('[data-select-table]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('[data-select-table]').forEach((b) => b.classList.remove('selected'));
        btn.classList.add('selected');
        updateTarget(btn.dataset.selectTable);
        showToast(`Comanda activa para ${activeTarget}`);
      });
    });

    document.querySelectorAll('[data-pos-channel]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('[data-pos-channel]').forEach((b) => {
          b.classList.remove('btn-primary');
          b.classList.add('btn-outline');
        });
        btn.classList.remove('btn-outline');
        btn.classList.add('btn-primary');
        updateTarget(btn.dataset.posChannel);
      });
    });

    document.querySelectorAll('[data-pos-pay]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('[data-pos-pay]').forEach((b) => {
          b.classList.remove('btn-primary');
          b.classList.add('btn-outline');
        });
        btn.classList.remove('btn-outline');
        btn.classList.add('btn-primary');
        payMethod = btn.dataset.posPay;
      });
    });

    const renderPosTicket = () => {
      if (posItems.length === 0) {
        posTicketItems.innerHTML = '<div style="color:#5c6678;font-size:0.86rem;font-weight:600;">Toca cualquier plato arriba para añadirlo a la comanda.</div>';
        document.getElementById('pos-ticket-total').textContent = '0,00 €';
        return;
      }
      posTicketItems.innerHTML = '';
      let total = 0;
      posItems.forEach((it, idx) => {
        total += it.price * it.qty;
        const row = document.createElement('div');
        row.className = 'ticket-row';
        row.innerHTML = `
          <span><strong>${it.qty}x</strong> ${it.name}</span>
          <span style="display:flex;align-items:center;gap:0.35rem;">
            <button type="button" class="qty-btn" data-pminus="${idx}">−</button>
            <button type="button" class="qty-btn" data-pplus="${idx}">+</button>
            <strong>${formatEur(it.price * it.qty)}</strong>
          </span>`;
        posTicketItems.appendChild(row);
      });
      document.getElementById('pos-ticket-total').textContent = formatEur(total);

      posTicketItems.querySelectorAll('[data-pminus]').forEach((b) => {
        b.addEventListener('click', () => {
          const i = Number(b.dataset.pminus);
          posItems[i].qty -= 1;
          if (posItems[i].qty <= 0) posItems.splice(i, 1);
          renderPosTicket();
        });
      });
      posTicketItems.querySelectorAll('[data-pplus]').forEach((b) => {
        b.addEventListener('click', () => {
          posItems[Number(b.dataset.pplus)].qty += 1;
          renderPosTicket();
        });
      });
    };

    document.querySelectorAll('[data-pos-add-name]').forEach((tile) => {
      tile.addEventListener('click', () => {
        const name = tile.dataset.posAddName;
        const price = Number(tile.dataset.posAddPrice);
        const found = posItems.find((x) => x.name === name);
        if (found) found.qty += 1;
        else posItems.push({ name, price, qty: 1 });
        renderPosTicket();
      });
    });

    document.getElementById('pos-send-kitchen')?.addEventListener('click', () => {
      if (posItems.length === 0) {
        showToast('Añade al menos un plato antes de enviar a cocina.');
        return;
      }
      const total = posItems.reduce((acc, i) => acc + i.price * i.qty, 0);
      const summary = posItems.map((i) => `${i.qty}x ${i.name}`).join(' · ');
      const note = (document.getElementById('pos-order-note')?.value || '').trim();
      const list = document.getElementById('pos-orders-list');
      if (list) {
        const row = document.createElement('div');
        row.className = 'pos-order-row';
        row.style.borderColor = '#10b981';
        row.innerHTML = `
          <div>
            <div style="display:flex;gap:0.45rem;align-items:center;margin-bottom:0.3rem;">
              <strong style="font-size:1.1rem;">#NUEVO</strong>
              <span class="badge badge-blue">WAITER</span>
              <span class="badge badge-orange">${activeTarget}</span>
              <span class="badge badge-green">${payMethod}</span>
            </div>
            <div style="font-size:0.94rem;font-weight:700;">${summary}</div>
            ${note ? `<div style="font-size:0.84rem;color:#d1480e;font-weight:700;margin-top:0.2rem;">Nota: ${note}</div>` : ''}
          </div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:0.45rem;min-width:165px;">
            <strong style="font-size:1.2rem;">${formatEur(total)}</strong>
            <span class="badge badge-orange">EN COCINA</span>
          </div>`;
        list.prepend(row);
      }
      posItems.length = 0;
      if (document.getElementById('pos-order-note')) document.getElementById('pos-order-note').value = '';
      renderPosTicket();
      showToast(`Comanda enviada a cocina para ${activeTarget} (vista previa — guardado en BD en Rev. 2)`);
    });
  }

  // 4. Cambio de estado en 1 toque en el KDS de Cocina mediante fetch() real (/cocina)
  document.querySelectorAll('.kds-big-btn[data-line-id]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const lineId = btn.dataset.lineId;
      const nextStatus = btn.dataset.nextStatus;
      const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

      try {
        const res = await fetch(`/cocina/linea/${lineId}`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            Accept: 'application/json',
          },
          body: JSON.stringify({ prep_status: nextStatus }),
        });

        if (res.ok) {
          if (nextStatus === 'preparing') {
            btn.dataset.nextStatus = 'ready';
            btn.textContent = '✓ MARCAR LISTO';
            btn.style.background = '#128a52';
            showToast('Comanda marcada en preparación (MySQL actualizado)');
          } else {
            btn.textContent = '✓ LISTO PARA SERVIR';
            btn.disabled = true;
            btn.style.background = '#065f46';
            showToast('Comanda marcada como LISTA (MySQL actualizado)');
          }
        }
      } catch (err) {
        showToast('Error de conexión con el servidor al actualizar la comanda.');
      }
    });
  });

  const soundBtn = document.getElementById('kds-sound-btn');
  if (soundBtn) {
    let on = true;
    soundBtn.addEventListener('click', () => {
      on = !on;
      soundBtn.textContent = on ? '🔊 Alertas: ON' : '🔇 Alertas: OFF';
    });
  }

  // 5. Botones de Repartidor (/reparto)
  const startBtn = document.getElementById('driver-start-btn');
  if (startBtn) {
    startBtn.addEventListener('click', () => {
      startBtn.textContent = '🛵 EN REPARTO ACTIVO';
      startBtn.classList.remove('btn-primary');
      startBtn.classList.add('btn-success');
      showToast('Salida a reparto iniciada — clientes notificados (vista previa)');
    });
  }

  document.querySelectorAll('[data-driver-deliver]').forEach((btn) => {
    btn.addEventListener('click', () => {
      btn.textContent = '✓ ENTREGA CONFIRMADA';
      btn.disabled = true;
      btn.style.opacity = '0.65';
      showToast(`${btn.dataset.driverDeliver} entregado en destino (vista previa)`);
    });
  });

  // 6. Relleno rapido de usuarios de prueba en Login
  document.querySelectorAll('.demo-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('business_slug').value = 'la-plaza';
      document.getElementById('email').value = btn.dataset.email;
      document.getElementById('password').value = btn.dataset.pass;
      const type = btn.dataset.type;
      document.querySelectorAll('input[name="account_type"]').forEach((radio) => {
        radio.checked = radio.value === type;
        radio.parentElement.classList.toggle('selected', radio.checked);
      });
    });
  });

  document.querySelectorAll('input[name="account_type"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      document.querySelectorAll('input[name="account_type"]').forEach((r) => {
        r.parentElement.classList.toggle('selected', r.checked);
      });
    });
  });
});

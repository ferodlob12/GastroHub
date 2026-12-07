// app_web/public/js/gastrohub.js
// JavaScript nativo (sin frameworks ni Node.js) para pestanas, modales, filtro de alergenos, Sala TPV, Pedir Online y KDS

document.addEventListener('DOMContentLoaded', () => {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const formatEuro = (value) => {
    const num = Number(value) || 0;
    return `${num.toFixed(2).replace('.', ',')} €`;
  };

  let toastTimer = null;
  const showToast = (message) => {
    const toast = document.getElementById('gh-toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  };

  // 1. Abrir y cerrar modales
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

  // 2. Pestanas del Panel de Administracion (/admin)
  document.querySelectorAll('[data-admin-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-admin-tab]').forEach((b) => b.classList.remove('active'));
      document.querySelectorAll('.admin-panel-section').forEach((s) => s.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById(btn.dataset.adminTab)?.classList.add('active');
    });
  });

  // 3. Filtro de alergenos en la Carta Digital (/carta y /pedir) — arranca siempre con 0 excluidos
  const chips = document.querySelectorAll('.allergen-chip');
  if (chips.length > 0) {
    const excluded = new Set();
    const applyFilter = () => {
      document.querySelectorAll('.dish-card').forEach((card) => {
        const codes = (card.dataset.allergens || '').split(',').filter(Boolean);
        const hidden = codes.some((c) => excluded.has(c));
        card.style.display = hidden ? 'none' : 'flex';
      });
      const counter = document.getElementById('excluded-count');
      if (counter) {
        counter.textContent = `${excluded.size} excluido(s)`;
        counter.classList.toggle('badge-red', excluded.size > 0);
        counter.classList.toggle('badge-blue', excluded.size === 0);
      }
    };

    chips.forEach((chip) => {
      chip.classList.remove('excluded');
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

  // 4. Cambio de estado en 1 toque en el KDS de Cocina mediante fetch() real (/cocina)
  document.querySelectorAll('.kds-big-btn[data-line-id]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const lineId = btn.dataset.lineId;
      const nextStatus = btn.dataset.nextStatus;

      try {
        const res = await fetch(`/cocina/linea/${lineId}`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
          },
          body: JSON.stringify({ prep_status: nextStatus }),
        });

        if (res.ok) {
          if (nextStatus === 'preparing') {
            btn.dataset.nextStatus = 'ready';
            btn.textContent = '✓ MARCAR LISTO';
            btn.style.background = '#128a52';
          } else {
            btn.textContent = '✓ LISTO PARA SERVIR';
            btn.disabled = true;
            btn.style.background = '#065f46';
          }
        }
      } catch (err) {
        alert('Error de conexión con el servidor al actualizar la comanda.');
      }
    });
  });

  // 5. Relleno rapido de usuarios de prueba en Login (/login)
  document.querySelectorAll('.demo-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const bizInput = document.getElementById('business_slug');
      const emailInput = document.getElementById('email');
      const passInput = document.getElementById('password');
      if (bizInput) bizInput.value = 'la-plaza';
      if (emailInput) emailInput.value = btn.dataset.email;
      if (passInput) passInput.value = btn.dataset.pass;
      const type = btn.dataset.type;
      document.querySelectorAll('input[name="account_type"]').forEach((radio) => {
        radio.checked = radio.value === type;
        radio.parentElement?.classList.toggle('selected', radio.checked);
      });
    });
  });

  document.querySelectorAll('input[name="account_type"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      document.querySelectorAll('input[name="account_type"]').forEach((r) => {
        r.parentElement?.classList.toggle('selected', r.checked);
      });
    });
  });

  // 6. Sala TPV (/sala): seleccion de mesa, cuenta acumulada, pestanas de categoria, nueva ronda y cobro separado
  const posComandero = document.getElementById('pos-comandero');
  if (posComandero) {
    let tablesData = {};
    const dataScript = document.getElementById('pos-tables-data');
    if (dataScript) {
      try {
        tablesData = JSON.parse(dataScript.textContent || '{}');
      } catch (e) {
        tablesData = {};
      }
    }

    const prepStatusLabels = {
      queued: 'En cola',
      preparing: 'En cocina',
      ready: 'Listo',
    };

    let selectedTableId = null;
    let selectedTableLabel = '';
    const roundItems = [];

    const activeTargetEl = document.getElementById('pos-active-target');
    const comanderoTitleEl = document.getElementById('pos-comandero-title');
    const existingBillEl = document.getElementById('pos-existing-bill');
    const existingTitleEl = document.getElementById('pos-existing-bill-title');
    const existingLinesEl = document.getElementById('pos-existing-bill-lines');
    const existingTotalEl = document.getElementById('pos-existing-bill-total');
    const existingChargeBtn = document.getElementById('pos-existing-charge-btn');
    const ticketItemsEl = document.getElementById('pos-ticket-items');
    const ticketTotalLabelEl = document.getElementById('pos-ticket-total-label');
    const ticketTotalEl = document.getElementById('pos-ticket-total');
    const orderNoteEl = document.getElementById('pos-order-note');
    const sendKitchenBtn = document.getElementById('pos-send-kitchen');

    // Modal de cobro de mesa
    const chargeModal = document.getElementById('modal-charge-table');
    const chargeTitleEl = document.getElementById('charge-modal-title');
    const chargeTotalEl = document.getElementById('charge-modal-total');
    const confirmChargeBtn = document.getElementById('btn-confirm-charge');
    let chargeOrderId = null;
    let selectedChargeMethod = 'card_pos';

    const openChargeModal = (orderId, tableLabel, totalAmount) => {
      chargeOrderId = orderId;
      if (chargeTitleEl) chargeTitleEl.textContent = `Cobrar ${tableLabel} · Pedido #${orderId}`;
      if (chargeTotalEl) chargeTotalEl.textContent = formatEuro(totalAmount);
      if (chargeModal) chargeModal.classList.add('open');
    };

    const renderRoundTicket = () => {
      if (!ticketItemsEl || !ticketTotalEl) return;
      if (roundItems.length === 0) {
        ticketItemsEl.innerHTML = '<p style="font-size:0.86rem;color:#5c6678;">Toca productos arriba para añadirlos a esta comanda.</p>';
        ticketTotalEl.textContent = formatEuro(0);
        return;
      }

      let total = 0;
      ticketItemsEl.innerHTML = '';
      roundItems.forEach((item, idx) => {
        const lineTotal = item.price * item.quantity;
        total += lineTotal;

        const row = document.createElement('div');
        row.className = 'ticket-row';

        const left = document.createElement('span');
        left.innerHTML = `<strong>${item.quantity}x</strong> ${item.name}`;

        const right = document.createElement('div');
        right.style.cssText = 'display:flex;align-items:center;gap:0.35rem;';

        const minusBtn = document.createElement('button');
        minusBtn.type = 'button';
        minusBtn.className = 'qty-btn';
        minusBtn.textContent = '−';
        minusBtn.addEventListener('click', () => {
          item.quantity -= 1;
          if (item.quantity <= 0) roundItems.splice(idx, 1);
          renderRoundTicket();
        });

        const plusBtn = document.createElement('button');
        plusBtn.type = 'button';
        plusBtn.className = 'qty-btn';
        plusBtn.textContent = '+';
        plusBtn.addEventListener('click', () => {
          item.quantity += 1;
          renderRoundTicket();
        });

        const priceStrong = document.createElement('strong');
        priceStrong.style.minWidth = '60px';
        priceStrong.style.textAlign = 'right';
        priceStrong.textContent = formatEuro(lineTotal);

        right.append(minusBtn, plusBtn, priceStrong);
        row.append(left, right);
        ticketItemsEl.appendChild(row);
      });

      ticketTotalEl.textContent = formatEuro(total);
    };

    const selectTable = (tableId, tableLabel) => {
      selectedTableId = Number(tableId);
      selectedTableLabel = tableLabel;

      document.querySelectorAll('.pos-table-btn[data-select-table-id]').forEach((btn) => {
        btn.classList.toggle('selected', Number(btn.dataset.selectTableId) === selectedTableId);
      });

      if (activeTargetEl) activeTargetEl.textContent = selectedTableLabel;

      const existingOrder = tablesData[String(selectedTableId)] || null;
      if (existingOrder && existingBillEl && existingLinesEl && existingTotalEl) {
        if (comanderoTitleEl) comanderoTitleEl.textContent = 'Añadir Ronda';
        if (ticketTotalLabelEl) ticketTotalLabelEl.textContent = 'Total nueva ronda';
        if (existingTitleEl) existingTitleEl.textContent = `Cuenta acumulada · Pedido #${existingOrder.order_id}`;
        existingBillEl.style.display = 'block';

        existingLinesEl.innerHTML = '';
        existingOrder.lines.forEach((line) => {
          const row = document.createElement('div');
          row.className = 'ticket-row';
          row.style.borderColor = '#fed7aa';

          const statusTxt = prepStatusLabels[line.prep_status] || line.prep_status;
          const left = document.createElement('span');
          left.innerHTML = `<strong>${line.quantity}x</strong> ${line.product_name} <span style="font-size:0.75rem;color:#9a3412;">(${statusTxt})</span>`;

          const right = document.createElement('strong');
          right.textContent = formatEuro(line.line_total);

          row.append(left, right);
          existingLinesEl.appendChild(row);
        });

        existingTotalEl.textContent = formatEuro(existingOrder.total_amount);

        if (existingChargeBtn) {
          existingChargeBtn.onclick = () => {
            openChargeModal(existingOrder.order_id, selectedTableLabel, existingOrder.total_amount);
          };
        }
      } else {
        if (comanderoTitleEl) comanderoTitleEl.textContent = 'Nueva Comanda';
        if (ticketTotalLabelEl) ticketTotalLabelEl.textContent = 'Total comanda';
        if (existingBillEl) existingBillEl.style.display = 'none';
      }
    };

    // Seleccionar mesa desde mapa o boton "+ Ronda"
    document.querySelectorAll('[data-select-table-id]').forEach((btn) => {
      btn.addEventListener('click', () => {
        selectTable(btn.dataset.selectTableId, btn.dataset.selectTableLabel || 'MESA');
      });
    });

    // Inicializar primera mesa seleccionada
    const initialTableBtn = document.querySelector('.pos-table-btn.selected') || document.querySelector('.pos-table-btn[data-select-table-id]');
    if (initialTableBtn) {
      selectTable(initialTableBtn.dataset.selectTableId, initialTableBtn.dataset.selectTableLabel || 'MESA 01');
    }

    // Pestanas de categorias en el comandero
    document.querySelectorAll('[data-pos-cat-tab]').forEach((tabBtn) => {
      tabBtn.addEventListener('click', () => {
        document.querySelectorAll('[data-pos-cat-tab]').forEach((b) => b.classList.remove('active'));
        document.querySelectorAll('.pos-cat-panel').forEach((p) => p.classList.remove('active'));
        tabBtn.classList.add('active');
        document.getElementById(tabBtn.dataset.posCatTab)?.classList.add('active');
      });
    });

    // Anadir productos al ticket de la nueva comanda / ronda
    document.querySelectorAll('.pos-dish-tile[data-pos-add-id]').forEach((tile) => {
      tile.addEventListener('click', () => {
        const id = Number(tile.dataset.posAddId);
        const name = tile.dataset.posAddName || 'Producto';
        const price = Number(tile.dataset.posAddPrice) || 0;
        const existing = roundItems.find((i) => i.product_id === id);
        if (existing) {
          existing.quantity += 1;
        } else {
          roundItems.push({ product_id: id, name, price, quantity: 1 });
        }
        renderRoundTicket();
      });
    });

    // Enviar comanda o nueva ronda a cocina
    if (sendKitchenBtn) {
      sendKitchenBtn.addEventListener('click', async () => {
        if (!selectedTableId) {
          showToast('Selecciona una mesa primero.');
          return;
        }
        if (roundItems.length === 0) {
          showToast('Añade al menos un producto antes de enviar a cocina.');
          return;
        }

        sendKitchenBtn.disabled = true;
        try {
          const res = await fetch('/sala/comanda', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              Accept: 'application/json',
            },
            body: JSON.stringify({
              dining_table_id: selectedTableId,
              notes: orderNoteEl?.value || '',
              items: roundItems.map((i) => ({ product_id: i.product_id, quantity: i.quantity })),
            }),
          });

          const data = await res.json();
          if (!res.ok) {
            showToast(data.error || 'No se pudo enviar la comanda.');
            sendKitchenBtn.disabled = false;
            return;
          }

          showToast(data.is_round
            ? `Nueva ronda enviada a cocina para ${selectedTableLabel}.`
            : `Comanda #${data.order_id} enviada a cocina para ${selectedTableLabel}.`);
          setTimeout(() => window.location.reload(), 650);
        } catch (err) {
          showToast('Error de conexión al enviar la comanda.');
          sendKitchenBtn.disabled = false;
        }
      });
    }

    // Botones "COBRAR MESA" del listado de pedidos activos
    document.querySelectorAll('[data-charge-order-id]').forEach((btn) => {
      btn.addEventListener('click', () => {
        openChargeModal(
          Number(btn.dataset.chargeOrderId),
          btn.dataset.chargeTableLabel || 'MESA',
          Number(btn.dataset.chargeTotal) || 0
        );
      });
    });

    // Selector de metodo de pago dentro del modal de cobro
    document.querySelectorAll('[data-charge-method]').forEach((btn) => {
      btn.addEventListener('click', () => {
        selectedChargeMethod = btn.dataset.chargeMethod;
        document.querySelectorAll('[data-charge-method]').forEach((b) => {
          const isActive = b.dataset.chargeMethod === selectedChargeMethod;
          b.classList.toggle('btn-primary', isActive);
          b.classList.toggle('btn-outline', !isActive);
        });
      });
    });

    // Confirmar cobro y liberar mesa
    if (confirmChargeBtn) {
      confirmChargeBtn.addEventListener('click', async () => {
        if (!chargeOrderId) return;
        confirmChargeBtn.disabled = true;

        try {
          const res = await fetch(`/sala/cobrar/${chargeOrderId}`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              Accept: 'application/json',
            },
            body: JSON.stringify({ payment_method: selectedChargeMethod }),
          });

          const data = await res.json();
          if (!res.ok) {
            showToast(data.error || 'No se pudo completar el cobro.');
            confirmChargeBtn.disabled = false;
            return;
          }

          chargeModal?.classList.remove('open');
          showToast('Mesa cobrada correctamente. Vuelve a estar libre.');
          setTimeout(() => window.location.reload(), 650);
        } catch (err) {
          showToast('Error de conexión al cobrar la mesa.');
          confirmChargeBtn.disabled = false;
        }
      });
    }
  }

  // 7. Pedir Online (/pedir): modo domicilio/recoger, carrito, cupon, pago y valoracion
  const clientOrderPanel = document.getElementById('client-order-panel');
  if (clientOrderPanel) {
    let deliveryMode = 'delivery';
    const cartItems = [];
    let appliedPromo = null;

    let promos = [];
    const promosScript = document.getElementById('client-promos-data');
    if (promosScript) {
      try {
        promos = JSON.parse(promosScript.textContent || '[]');
      } catch (e) {
        promos = [];
      }
    }

    const modeBadgeEl = document.getElementById('client-mode-badge');
    const addressWrapEl = document.getElementById('client-delivery-address-wrap');
    const addressInputEl = document.getElementById('client-delivery-address');
    const cartItemsEl = document.getElementById('client-cart-items');
    const couponInputEl = document.getElementById('client-coupon');
    const applyCouponBtn = document.getElementById('client-apply-coupon');
    const discountRowEl = document.getElementById('client-discount-row');
    const discountLabelEl = document.getElementById('client-discount-label');
    const discountAmountEl = document.getElementById('client-cart-discount');
    const cartTotalEl = document.getElementById('client-cart-total');
    const orderNoteEl = document.getElementById('client-order-note');

    const updateDeliveryModeUI = () => {
      document.querySelectorAll('[data-delivery-mode]').forEach((btn) => {
        const active = btn.dataset.deliveryMode === deliveryMode;
        btn.classList.toggle('btn-primary', active);
        btn.classList.toggle('btn-outline', !active);
      });
      if (modeBadgeEl) {
        modeBadgeEl.textContent = deliveryMode === 'delivery' ? 'A domicilio' : 'Para recoger';
      }
      if (addressWrapEl) {
        addressWrapEl.style.display = deliveryMode === 'delivery' ? 'block' : 'none';
      }
    };

    document.querySelectorAll('[data-delivery-mode]').forEach((btn) => {
      btn.addEventListener('click', () => {
        deliveryMode = btn.dataset.deliveryMode;
        updateDeliveryModeUI();
      });
    });
    updateDeliveryModeUI();

    const renderCart = () => {
      if (!cartItemsEl || !cartTotalEl) return;

      if (cartItems.length === 0) {
        cartItemsEl.innerHTML = '<p style="font-size:0.88rem;color:#5c6678;padding:0.5rem 0;">Tu carrito está vacío. Añade platos desde la carta.</p>';
        if (discountRowEl) discountRowEl.style.display = 'none';
        cartTotalEl.textContent = formatEuro(0);
        return;
      }

      let subtotal = 0;
      cartItemsEl.innerHTML = '';
      cartItems.forEach((item, idx) => {
        const lineTotal = item.price * item.quantity;
        subtotal += lineTotal;

        const row = document.createElement('div');
        row.className = 'ticket-row';

        const left = document.createElement('span');
        left.innerHTML = `<strong>${item.quantity}x</strong> ${item.name}`;

        const right = document.createElement('div');
        right.style.cssText = 'display:flex;align-items:center;gap:0.35rem;';

        const minusBtn = document.createElement('button');
        minusBtn.type = 'button';
        minusBtn.className = 'qty-btn';
        minusBtn.textContent = '−';
        minusBtn.addEventListener('click', () => {
          item.quantity -= 1;
          if (item.quantity <= 0) cartItems.splice(idx, 1);
          renderCart();
        });

        const plusBtn = document.createElement('button');
        plusBtn.type = 'button';
        plusBtn.className = 'qty-btn';
        plusBtn.textContent = '+';
        plusBtn.addEventListener('click', () => {
          item.quantity += 1;
          renderCart();
        });

        const priceStrong = document.createElement('strong');
        priceStrong.style.minWidth = '60px';
        priceStrong.style.textAlign = 'right';
        priceStrong.textContent = formatEuro(lineTotal);

        right.append(minusBtn, plusBtn, priceStrong);
        row.append(left, right);
        cartItemsEl.appendChild(row);
      });

      let discount = 0;
      if (appliedPromo) {
        if (appliedPromo.discount_type === 'percentage') {
          discount = Math.round(subtotal * (Number(appliedPromo.discount_value) / 100) * 100) / 100;
          if (discountLabelEl) discountLabelEl.textContent = `Descuento ${Number(appliedPromo.discount_value)} %`;
        } else {
          discount = Math.min(subtotal, Number(appliedPromo.discount_value));
          if (discountLabelEl) discountLabelEl.textContent = `Cupón ${appliedPromo.coupon_code}`;
        }
      }

      if (discountRowEl && discountAmountEl) {
        discountRowEl.style.display = discount > 0 ? 'flex' : 'none';
        discountAmountEl.textContent = `-${formatEuro(discount)}`;
      }

      const total = Math.max(0, subtotal - discount);
      cartTotalEl.textContent = formatEuro(total);
    };

    document.querySelectorAll('[data-cart-add-id]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.dataset.cartAddId);
        const name = btn.dataset.cartAddName || 'Producto';
        const price = Number(btn.dataset.cartAddPrice) || 0;
        const existing = cartItems.find((i) => i.product_id === id);
        if (existing) {
          existing.quantity += 1;
        } else {
          cartItems.push({ product_id: id, name, price, quantity: 1 });
        }
        renderCart();
      });
    });

    if (applyCouponBtn && couponInputEl) {
      applyCouponBtn.addEventListener('click', () => {
        const code = couponInputEl.value.trim().toUpperCase();
        if (!code) {
          appliedPromo = null;
          renderCart();
          return;
        }
        const found = promos.find((p) => (p.coupon_code || '').toUpperCase() === code);
        if (!found) {
          appliedPromo = null;
          renderCart();
          showToast('Cupón no válido o inactivo.');
          return;
        }
        appliedPromo = found;
        renderCart();
        showToast(`Cupón ${found.coupon_code} aplicado.`);
      });
    }

    const submitOnlineOrder = async (paymentMethod, triggerBtn) => {
      if (cartItems.length === 0) {
        showToast('Añade al menos un plato a tu pedido.');
        return;
      }
      const address = (addressInputEl?.value || '').trim();
      if (deliveryMode === 'delivery' && !address) {
        showToast('Indica tu dirección de entrega antes de pagar.');
        return;
      }

      const giftCardCode = (document.getElementById('client-giftcard-code')?.value || '').trim();
      if (paymentMethod === 'gift_card' && !giftCardCode) {
        showToast('Introduce el código de tu tarjeta regalo.');
        return;
      }

      if (triggerBtn) triggerBtn.disabled = true;
      try {
        const res = await fetch('/pedir', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
          },
          body: JSON.stringify({
            delivery_type: deliveryMode,
            delivery_address: deliveryMode === 'delivery' ? address : null,
            payment_method: paymentMethod,
            coupon_code: appliedPromo ? appliedPromo.coupon_code : '',
            gift_card_code: paymentMethod === 'gift_card' ? giftCardCode : '',
            notes: orderNoteEl?.value || '',
            items: cartItems.map((i) => ({ product_id: i.product_id, quantity: i.quantity })),
          }),
        });

        const data = await res.json();
        if (!res.ok) {
          showToast(data.error || 'No se pudo completar el pedido.');
          if (triggerBtn) triggerBtn.disabled = false;
          return;
        }

        document.querySelectorAll('.gh-modal-backdrop.open').forEach((m) => m.classList.remove('open'));
        showToast(`¡Pedido #${data.order_id} confirmado y enviado a cocina!`);
        setTimeout(() => window.location.reload(), 700);
      } catch (err) {
        showToast('Error de conexión al enviar el pedido.');
        if (triggerBtn) triggerBtn.disabled = false;
      }
    };

    const confirmStripeBtn = document.getElementById('btn-confirm-stripe');
    if (confirmStripeBtn) {
      confirmStripeBtn.addEventListener('click', () => submitOnlineOrder('stripe_online', confirmStripeBtn));
    }

    const confirmGiftCardBtn = document.getElementById('btn-confirm-giftcard');
    if (confirmGiftCardBtn) {
      confirmGiftCardBtn.addEventListener('click', () => submitOnlineOrder('gift_card', confirmGiftCardBtn));
    }

    // Valoracion de pedido entregado
    const reviewForm = document.getElementById('form-review');
    if (reviewForm) {
      let selectedRating = 5;
      const starBtns = reviewForm.querySelectorAll('.star-btn[data-star]');
      starBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          selectedRating = Number(btn.dataset.star) || 5;
          starBtns.forEach((s) => {
            s.classList.toggle('lit', Number(s.dataset.star) <= selectedRating);
          });
        });
      });

      const submitReviewBtn = document.getElementById('btn-submit-review');
      if (submitReviewBtn) {
        submitReviewBtn.addEventListener('click', async () => {
          const orderId = reviewForm.dataset.orderId;
          const comment = document.getElementById('review-comment')?.value || '';
          submitReviewBtn.disabled = true;

          try {
            const res = await fetch(`/pedir/${orderId}/valorar`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
              },
              body: JSON.stringify({ rating: selectedRating, comment }),
            });

            const data = await res.json();
            if (!res.ok) {
              showToast(data.error || 'No se pudo guardar la valoración.');
              submitReviewBtn.disabled = false;
              return;
            }

            document.getElementById('modal-review')?.classList.remove('open');
            showToast('¡Gracias por valorar tu pedido!');
            setTimeout(() => window.location.reload(), 650);
          } catch (err) {
            showToast('Error de conexión al enviar la valoración.');
            submitReviewBtn.disabled = false;
          }
        });
      }
    }
  }
});

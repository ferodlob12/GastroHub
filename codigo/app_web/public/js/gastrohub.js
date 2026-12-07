// app_web/public/js/gastrohub.js
// JavaScript nativo (sin frameworks ni Node.js) para filtros de alergenos, TPV y KDS

document.addEventListener('DOMContentLoaded', () => {
  // 1. Filtro de alergenos en la Carta Digital (Vista Principal 1)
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

  // 2. Cambio de estado en 1 toque en el KDS de Cocina mediante fetch() (Vista Principal 3)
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
          } else {
            btn.textContent = '✓ PEDIDO LISTO';
            btn.disabled = true;
            btn.style.background = '#065f46';
          }
        }
      } catch (err) {
        alert('Error de conexión con el servidor al actualizar la comanda.');
      }
    });
  });

  // 3. Relleno rapido de usuarios de prueba en Login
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

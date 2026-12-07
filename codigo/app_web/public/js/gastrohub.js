// app_web/public/js/gastrohub.js
// JavaScript nativo (sin frameworks ni Node.js) para pestanas, modales, filtro de alergenos y KDS

document.addEventListener('DOMContentLoaded', () => {
  // 1. Abrir y cerrar modales (para visualizar los formularios del frontend)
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

  // 3. Filtro de alergenos en la Carta Digital (/carta)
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

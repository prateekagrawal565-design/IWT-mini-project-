/**
 * MobiGear - Frontend JavaScript Helpers
 * Handles mobile menu, AJAX Add-to-Cart, quantity steppers, and UI interactions.
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile navigation toggle
  const menuToggle = document.getElementById('mobileMenuToggle');
  const navLinks = document.getElementById('navLinks');
  if (menuToggle && navLinks) {
    menuToggle.addEventListener('click', function () {
      navLinks.classList.toggle('open');
      const expanded = navLinks.classList.contains('open');
      menuToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
  }

  // 2. Toast helper
  let toastTimer = null;
  function showToast(message, isError) {
    let toast = document.getElementById('appToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'appToast';
      toast.className = 'toast';
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.className = 'toast show' + (isError ? ' error' : '');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toast.classList.remove('show');
    }, 2800);
  }

  // 3. AJAX Add-to-Cart forms (falls back gracefully to normal POST if JS fails)
  document.querySelectorAll('.ajax-cart-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const submitBtn = form.querySelector('button[type="submit"]');
      const originalText = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = 'Adding...';
      }

      const formData = new FormData(form);
      formData.append('ajax', '1');

      fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (data) {
          if (data.success) {
            const badge = document.getElementById('cartBadge');
            if (badge && typeof data.cart_count !== 'undefined') {
              badge.textContent = data.cart_count;
            }
            showToast(data.message || 'Added to cart!', false);
          } else {
            showToast(data.message || 'Could not add item to cart.', true);
          }
        })
        .catch(function () {
          // Graceful fallback to standard form submission
          form.submit();
        })
        .finally(function () {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
          }
        });
    });
  });

  // 4. Quantity stepper buttons (+/-)
  document.querySelectorAll('.qty-control').forEach(function (control) {
    const input = control.querySelector('input[type="number"]');
    const minusBtn = control.querySelector('.qty-minus');
    const plusBtn = control.querySelector('.qty-plus');
    if (!input) return;

    const min = parseInt(input.getAttribute('min') || '1', 10);
    const max = parseInt(input.getAttribute('max') || '99', 10);

    if (minusBtn) {
      minusBtn.addEventListener('click', function () {
        const current = parseInt(input.value || '1', 10);
        if (current > min) {
          input.value = current - 1;
          input.dispatchEvent(new Event('change'));
        }
      });
    }

    if (plusBtn) {
      plusBtn.addEventListener('click', function () {
        const current = parseInt(input.value || '1', 10);
        if (current < max) {
          input.value = current + 1;
          input.dispatchEvent(new Event('change'));
        }
      });
    }
  });

  // 5. Payment method highlight on checkout page
  document.querySelectorAll('.payment-option input[type="radio"]').forEach(function (radio) {
    function syncSelection() {
      document.querySelectorAll('.payment-option').forEach(function (opt) {
        opt.classList.remove('selected');
      });
      if (radio.checked && radio.closest('.payment-option')) {
        radio.closest('.payment-option').classList.add('selected');
      }
      const upiBox = document.getElementById('upiHintBox');
      if (upiBox) {
        upiBox.style.display = radio.value === 'UPI' && radio.checked ? 'block' : 'none';
      }
    }
    radio.addEventListener('change', syncSelection);
    syncSelection();
  });

  // 6. Auto-submit sort dropdown cleanly
  const sortSelect = document.getElementById('sortSelect');
  if (sortSelect && sortSelect.form) {
    sortSelect.addEventListener('change', function () {
      sortSelect.form.submit();
    });
  }

  // 7. Auto-dismiss flash alerts
  const alertClose = document.querySelectorAll('[data-dismiss-alert]');
  alertClose.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const box = btn.closest('.alert');
      if (box) box.remove();
    });
  });

  // 8. Fill demo credentials shortcut on login page
  const demoFillBtn = document.getElementById('fillDemoBtn');
  if (demoFillBtn) {
    demoFillBtn.addEventListener('click', function () {
      const emailInput = document.getElementById('email');
      const passInput = document.getElementById('password');
      if (emailInput) emailInput.value = 'prateek@example.com';
      if (passInput) passInput.value = 'Demo@123';
    });
  }

  // 9. Simple client-side checkout validation
  const checkoutForm = document.getElementById('checkoutForm');
  if (checkoutForm) {
    checkoutForm.addEventListener('submit', function (e) {
      const phone = (checkoutForm.querySelector('[name="phone"]').value || '').trim();
      const pincode = (checkoutForm.querySelector('[name="pincode"]').value || '').trim();
      if (!/^[6-9]\d{9}$/.test(phone)) {
        e.preventDefault();
        showToast('Enter a valid 10-digit Indian mobile number.', true);
        return;
      }
      if (!/^\d{6}$/.test(pincode)) {
        e.preventDefault();
        showToast('Enter a valid 6-digit Indian pincode.', true);
      }
    });
  }
});

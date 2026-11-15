/**
 * TourRide - Auth Pages Client-Side JS
 * Handles: form validation, password toggle, strength meter, AJAX email check, CSRF
 */

'use strict';

/* ============================================================
   Utility helpers
   ============================================================ */
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

function showError(fieldId, message) {
  const field = document.getElementById(fieldId);
  if (!field) return;
  field.classList.add('is-invalid');
  field.classList.remove('is-valid');
  let errEl = field.closest('.form-group')?.querySelector('.form-error');
  if (!errEl) {
    errEl = document.createElement('div');
    errEl.className = 'form-error';
    field.closest('.input-wrapper, .form-group')?.after
      ? field.closest('.input-wrapper')?.after(errEl) || field.after(errEl)
      : field.parentNode.insertBefore(errEl, field.nextSibling);
  }
  errEl.textContent = message;
  errEl.style.display = 'flex';
}

function clearError(fieldId) {
  const field = document.getElementById(fieldId);
  if (!field) return;
  field.classList.remove('is-invalid');
  field.classList.add('is-valid');
  const errEl = field.closest('.form-group')?.querySelector('.form-error');
  if (errEl) errEl.style.display = 'none';
}

function clearValidation(fieldId) {
  const field = document.getElementById(fieldId);
  if (!field) return;
  field.classList.remove('is-invalid', 'is-valid');
  const errEl = field.closest('.form-group')?.querySelector('.form-error');
  if (errEl) errEl.style.display = 'none';
}

/* ============================================================
   Validation rules
   ============================================================ */
const validators = {
  email: (val) => {
    if (!val.trim()) return 'Email address is required.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) return 'Please enter a valid email address.';
    return null;
  },
  password: (val) => {
    if (!val) return 'Password is required.';
    if (val.length < 6) return 'Password must be at least 6 characters.';
    return null;
  },
  passwordStrong: (val) => {
    if (!val) return 'Password is required.';
    if (val.length < 8) return 'Password must be at least 8 characters.';
    if (!/[A-Z]/.test(val)) return 'Password must contain an uppercase letter.';
    if (!/[a-z]/.test(val)) return 'Password must contain a lowercase letter.';
    if (!/[0-9]/.test(val)) return 'Password must contain a number.';
    if (!/[\W_]/.test(val)) return 'Password must contain a special character.';
    return null;
  },
  fullName: (val) => {
    if (!val.trim()) return 'Full name is required.';
    if (val.trim().length < 3) return 'Name must be at least 3 characters.';
    if (!/^[a-zA-Z\s'\-]+$/.test(val)) return 'Name may only contain letters, spaces, hyphens, or apostrophes.';
    return null;
  },
  phone: (val) => {
    if (!val.trim()) return 'Phone number is required.';
    const p = val.replace(/[\s\-]/g, '');
    if (!/^\+94[0-9]{9}$/.test(p) && !/^0[0-9]{9}$/.test(p)) {
      return 'Enter a valid Sri Lanka number (+94XXXXXXXXX or 0XXXXXXXXX).';
    }
    return null;
  },
};

/* ============================================================
   Password toggle (show/hide)
   ============================================================ */
function initPasswordToggles() {
  $$('.pw-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.input-wrapper')?.querySelector('input');
      if (!input) return;
      const isText = input.type === 'text';
      input.type = isText ? 'password' : 'text';
      btn.innerHTML = isText
        ? `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`
        : `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19M1 1l22 22"/></svg>`;
    });
  });
}

/* ============================================================
   Password Strength Meter
   ============================================================ */
function calcStrength(pw) {
  let score = 0;
  if (pw.length >= 8) score++;
  if (/[A-Z]/.test(pw)) score++;
  if (/[0-9]/.test(pw)) score++;
  if (/[\W_]/.test(pw)) score++;
  return score; // 0-4
}

function initStrengthMeter() {
  const pwInput = document.getElementById('password');
  const bar     = document.getElementById('pwStrengthBar');
  const label   = document.getElementById('pwStrengthLabel');

  if (!pwInput || !bar || !label) return;

  pwInput.addEventListener('input', () => {
    const score = calcStrength(pwInput.value);
    const pct   = (score / 4) * 100;
    const levels = [
      { label: '', color: '#e9ecef',  cls: '' },
      { label: 'Weak',   color: '#e74c3c', cls: 'weak' },
      { label: 'Fair',   color: '#e67e22', cls: 'fair' },
      { label: 'Good',   color: '#f1c40f', cls: 'good' },
      { label: 'Strong', color: '#27ae60', cls: 'strong' },
    ];

    const lvl = levels[score] || levels[0];
    bar.style.width     = pct + '%';
    bar.style.background = lvl.color;
    label.textContent   = lvl.label;
    label.className     = 'pw-strength-label ' + lvl.cls;
  });
}

/* ============================================================
   AJAX Email Uniqueness Check
   ============================================================ */
let emailCheckTimeout = null;

function initEmailCheck() {
  const emailInput = document.getElementById('email');
  if (!emailInput || !emailInput.dataset.checkUrl) return;

  emailInput.addEventListener('blur', () => {
    const email = emailInput.value.trim();
    const clientErr = validators.email(email);
    if (clientErr) return; // Don't AJAX if already invalid

    clearTimeout(emailCheckTimeout);
    emailCheckTimeout = setTimeout(() => {
      fetch(emailInput.dataset.checkUrl + '?email=' + encodeURIComponent(email))
        .then(r => r.json())
        .then(data => {
          if (data.exists) {
            showError('email', 'This email address is already registered.');
          } else {
            clearError('email');
          }
        })
        .catch(() => {}); // Silently fail
    }, 300);
  });
}

/* ============================================================
   Confirm Password live check
   ============================================================ */
function initConfirmPassword() {
  const pw1 = document.getElementById('password');
  const pw2 = document.getElementById('confirm_password');
  if (!pw1 || !pw2) return;

  const check = () => {
    if (!pw2.value) return;
    if (pw1.value !== pw2.value) {
      showError('confirm_password', 'Passwords do not match.');
    } else {
      clearError('confirm_password');
    }
  };

  pw1.addEventListener('input', check);
  pw2.addEventListener('input', check);
}

/* ============================================================
   Login Form Validation
   ============================================================ */
function identityError(val) {
  const v = (val || '').trim();
  if (!v) return 'Email or phone is required.';
  if (v.includes('@')) return validators.email(v);
  return validators.phone(v);
}

function initLoginForm() {
  const form = document.getElementById('loginForm');
  if (!form) return;

  form.addEventListener('submit', (e) => {
    let valid = true;

    const emailVal = document.getElementById('email')?.value || '';
    const pwVal    = document.getElementById('password')?.value || '';

    const emailErr = identityError(emailVal);
    const pwErr    = validators.password(pwVal);

    if (emailErr) { showError('email', emailErr); valid = false; }
    else           clearError('email');

    if (pwErr)    { showError('password', pwErr); valid = false; }
    else           clearError('password');

    if (!valid) {
      e.preventDefault();
      return;
    }

    // Show spinner on button
    const btn = form.querySelector('button[type="submit"]');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner"></span> Logging in…';
    }
  });

  // Inline validation on blur
  document.getElementById('email')?.addEventListener('blur', () => {
    const v = document.getElementById('email').value;
    const err = identityError(v);
    if (err) showError('email', err); else clearError('email');
  });

  document.getElementById('password')?.addEventListener('blur', () => {
    const v = document.getElementById('password').value;
    const err = validators.password(v);
    if (err) showError('password', err); else clearError('password');
  });
}

/* ============================================================
   Signup Form Validation
   ============================================================ */
function initSignupForm() {
  const form = document.getElementById('signupForm');
  if (!form) return;

  const fields = {
    full_name:        validators.fullName,
    email:            validators.email,
    phone:            validators.phone,
    password:         validators.passwordStrong,
  };

  // Blur-time inline validation
  Object.entries(fields).forEach(([id, validator]) => {
    document.getElementById(id)?.addEventListener('blur', () => {
      const val = document.getElementById(id).value;
      const err = validator(val);
      if (err) showError(id, err); else clearError(id);
    });
  });

  form.addEventListener('submit', (e) => {
    let valid = true;

    Object.entries(fields).forEach(([id, validator]) => {
      const val = document.getElementById(id)?.value || '';
      const err = validator(val);
      if (err) { showError(id, err); valid = false; }
      else       clearError(id);
    });

    // Confirm password
    const pw  = document.getElementById('password')?.value || '';
    const cpw = document.getElementById('confirm_password')?.value || '';
    if (!cpw) {
      showError('confirm_password', 'Please confirm your password.');
      valid = false;
    } else if (pw !== cpw) {
      showError('confirm_password', 'Passwords do not match.');
      valid = false;
    } else {
      clearError('confirm_password');
    }

    // Terms
    const terms = document.getElementById('terms');
    if (terms && !terms.checked) {
      const errEl = document.getElementById('termsError');
      if (errEl) errEl.style.display = 'flex';
      valid = false;
    } else if (terms) {
      const errEl = document.getElementById('termsError');
      if (errEl) errEl.style.display = 'none';
    }

    if (!valid) {
      e.preventDefault();
      // Scroll to first error
      const firstErr = form.querySelector('.is-invalid');
      if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    // Spinner
    const btn = form.querySelector('button[type="submit"]');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner"></span> Creating Account…';
    }
  });
}

/* ============================================================
   Auto-dismiss alerts
   ============================================================ */
function initAlertDismiss() {
  $$('.alert[data-auto-dismiss]').forEach(alert => {
    const delay = parseInt(alert.dataset.autoDismiss) || 5000;
    setTimeout(() => {
      alert.style.transition = 'opacity 0.5s';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 500);
    }, delay);
  });
}

/* ============================================================
   Boot
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  initPasswordToggles();
  initStrengthMeter();
  initEmailCheck();
  initConfirmPassword();
  initLoginForm();
  initSignupForm();
  initAlertDismiss();
});

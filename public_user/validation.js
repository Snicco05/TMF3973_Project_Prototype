
(function () {
  function validateFullName(value) {
    const trimmed = String(value ?? '').trim();
    if (!trimmed) {
      return 'Full name is required.';
    }
    if (trimmed.length > 100) {
      return 'Full name must be 100 characters or fewer.';
    }
    if (!/^[A-Za-z]+(?: [A-Za-z]+)*$/.test(trimmed)) {
      return 'Full name must contain letters and single spaces only.';
    }
    return '';
  }

  function validateEmail(value) {
    const trimmed = String(value ?? '').trim();
    if (!trimmed) {
      return 'Email address is required.';
    }
    if (trimmed.length > 190 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
      return 'Please enter a valid email address.';
    }
    return '';
  }

  function validatePassword(value) {
    const raw = String(value ?? '');
    if (/\s/.test(raw)) {
      return 'Password must not contain spaces.';
    }
    if (raw.length < 6 || raw.length > 8) {
      return 'Password must be 6 to 8 characters long.';
    }
    if (!/[A-Z]/.test(raw) || !/[0-9]/.test(raw) || !/[^A-Za-z0-9\s]/.test(raw)) {
      return 'Password needs 1 uppercase letter, 1 number, and 1 special character.';
    }
    return '';
  }

  function validateLoginPassword(value) {
    return String(value ?? '') === '' ? 'Please enter your password.' : '';
  }

  // PASSWORD VISIBILITY TOGGLE
  function setupPasswordToggles() {
    const toggleButtons = document.querySelectorAll('.toggle-password');

    toggleButtons.forEach((button) => {
      const inputId = button.getAttribute('aria-controls');
      const passwordInput = document.getElementById(inputId);

      if (!passwordInput) return;

      button.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'text';

        passwordInput.type = isVisible ? 'password' : 'text';

        button.setAttribute(
          'aria-label',
          isVisible ? 'Show password' : 'Hide password'
        );

        button.setAttribute('aria-pressed', String(!isVisible));
        button.classList.toggle('is-visible', !isVisible);
      });
    });
  }

  function bindValidation(formId, checks) {
    const form = document.getElementById(formId);
    if (!form) return;

    checks.forEach(({ inputId, errorId, validate }) => {
      const input = document.getElementById(inputId);
      const errorEl = document.getElementById(errorId);
      if (!input || !errorEl) return;

      const run = () => {
        errorEl.textContent = validate(input.value);
      };

      input.addEventListener('input', run);
      input.addEventListener('blur', run);
    });

    form.addEventListener('submit', (event) => {
      let firstInvalid = null;

      checks.forEach(({ inputId, errorId, validate }) => {
        const input = document.getElementById(inputId);
        const errorEl = document.getElementById(errorId);
        if (!input || !errorEl) return;

        const message = validate(input.value);
        errorEl.textContent = message;

        if (message && !firstInvalid) {
          firstInvalid = input;
        }
      });

      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
      }
    });
  }

  if (typeof document !== 'undefined') {
    setupPasswordToggles();

    bindValidation('registerForm', [
      { inputId: 'full_name', errorId: 'nameError', validate: validateFullName },
      { inputId: 'email', errorId: 'emailError', validate: validateEmail },
      { inputId: 'password', errorId: 'passwordError', validate: validatePassword },
    ]);

    bindValidation('loginForm', [
      { inputId: 'email', errorId: 'emailError', validate: validateEmail },
      { inputId: 'password', errorId: 'passwordError', validate: validateLoginPassword },
    ]);
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
      validateFullName,
      validateEmail,
      validatePassword,
      validateLoginPassword,
    };
  }
})();

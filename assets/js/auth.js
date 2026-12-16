(() => {
    'use strict';

    const form = document.querySelector('.login-form, .register-form');
    const submitButton = document.querySelector('.submit-button');
    if (!form) return;

    const username = form.querySelector('#username');
    const password = form.querySelector('#password');
    const isRegistration = form.classList.contains('register-form');

    // Password controls are shared by login and registration forms.
    form.querySelectorAll('.password-toggle').forEach((toggle) => {
        const controlledInput = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!controlledInput) return;

        toggle.addEventListener('click', () => {
            const shouldShow = controlledInput.type === 'password';
            controlledInput.type = shouldShow ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(shouldShow));
            toggle.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
            toggle.closest('.input-wrap')?.classList.toggle('is-visible', shouldShow);
            controlledInput.focus();
        });
    });

    if (!username || !password) return;

    const setInvalidState = (input, invalid) => {
        if (invalid) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    };

    const validateUsername = () => {
        let message = '';
        if (!username.value.trim()) {
            message = isRegistration ? 'Enter a username.' : 'Enter your username or email.';
        } else if (isRegistration && username.value.trim().length < 3) {
            message = 'Username must be at least 3 characters.';
        }
        username.setCustomValidity(message);
        setInvalidState(username, Boolean(message));
    };

    const validatePassword = () => {
        let message = '';
        if (!password.value) {
            message = 'Enter your password.';
        } else if (isRegistration && password.value.length < 6) {
            message = 'Password must be at least 6 characters.';
        }
        password.setCustomValidity(message);
        setInvalidState(password, Boolean(message));
    };

    const confirmPassword = isRegistration ? form.querySelector('#confirm_password') : null;
    const validateConfirmation = () => {
        if (!confirmPassword) return;
        let message = '';
        if (!confirmPassword.value) {
            message = 'Enter your password again.';
        } else if (confirmPassword.value !== password.value) {
            message = 'Passwords do not match.';
        }
        confirmPassword.setCustomValidity(message);
        setInvalidState(confirmPassword, Boolean(message));
    };

    username.addEventListener('input', validateUsername);
    username.addEventListener('blur', validateUsername);
    password.addEventListener('input', () => {
        validatePassword();
        validateConfirmation();
    });
    password.addEventListener('blur', validatePassword);
    confirmPassword?.addEventListener('input', validateConfirmation);
    confirmPassword?.addEventListener('blur', validateConfirmation);

    form.addEventListener('submit', (event) => {
        validateUsername();
        validatePassword();
        validateConfirmation();

        if (!form.reportValidity()) {
            event.preventDefault();
            form.querySelector(':invalid')?.focus();
            return;
        }

        if (submitButton) {
            submitButton.classList.add('is-loading');
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.disabled = true;
            const label = submitButton.querySelector('.submit-label');
            if (label) label.textContent = isRegistration ? 'Creating your account…' : 'Signing you in…';
        }
    });
})();

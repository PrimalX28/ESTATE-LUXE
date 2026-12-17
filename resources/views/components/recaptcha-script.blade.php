@if (config('services.recaptcha.site_key'))
    <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
    <script>
        document.addEventListener('submit', async function (event) {
            const form = event.target.closest('form[data-recaptcha-action]');
            if (! form) return;

            event.preventDefault();
            const button = form.querySelector('[type="submit"]');
            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }

            try {
                grecaptcha.ready(function () {
                    grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {
                        action: form.dataset.recaptchaAction
                    }).then(function (token) {
                        const input = form.querySelector('[name="recaptcha_token"]');
                        if (! input) throw new Error('reCAPTCHA token field is unavailable.');
                        input.value = token;
                        form.submit();
                    }).catch(function () {
                        if (button) {
                            button.disabled = false;
                            button.removeAttribute('aria-busy');
                        }
                        alert('Security verification could not start. Please try again.');
                    });
                });
            } catch (error) {
                if (button) {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                }
                alert('Security verification could not start. Please try again.');
            }
        }, true);
    </script>
@endif

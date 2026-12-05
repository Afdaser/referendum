(function () {
    'use strict';

    document.querySelectorAll('.vote-reset-form').forEach(function (form) {
        if (form.dataset.resetReady) {
            return;
        }
        form.dataset.resetReady = '1';
        var button = form.querySelector('.change-vote-button');
        var confirmation = form.querySelector('input[name="confirm"]');
        button.disabled = false;

        function reset() {
            form.classList.remove('is-confirming');
            confirmation.value = '0';
        }

        form.addEventListener('submit', function (event) {
            if (confirmation.value !== '1') {
                event.preventDefault();
                form.classList.add('is-confirming');
                confirmation.value = '1';
                return;
            }
            // Повторне натискання надсилає звичайну POST-форму з CSRF і confirm=1.
            button.disabled = true;
        });
        form.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                reset();
            }
        });
        document.addEventListener('click', function (event) {
            if (!form.contains(event.target)) {
                reset();
            }
        });
        window.addEventListener('pageshow', function () {
            reset();
            button.disabled = false;
        });
    });
})();

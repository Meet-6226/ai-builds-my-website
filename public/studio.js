document.querySelectorAll('[data-use]').forEach((button) => {
    button.addEventListener('click', () => {
        const field = document.getElementById('fact-' + button.dataset.use);
        document.getElementById('evidence-' + button.dataset.use).value = button.dataset.token;
        field.value = button.dataset.value;
        field.focus();
    });
});

document.querySelectorAll('[data-fact]').forEach((field) => {
    field.addEventListener('input', () => {
        document.getElementById('evidence-' + field.dataset.fact).value = '';
    });
});

document.querySelectorAll('[data-pending]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        const submitter = event.submitter;
        if (submitter) {
            submitter.textContent = 'Working…';
        }
        form.setAttribute('aria-busy', 'true');
    });
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted && document.querySelector('[aria-busy="true"]')) {
        window.location.reload();
    }
});

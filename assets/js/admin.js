document.addEventListener('click', function (event) {
    const button = event.target.closest('.nasr-docs-copy');
    if (!button) return;

    const url = button.getAttribute('data-url');
    if (!url) return;

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(function () {
            button.textContent = 'کپی شد';
        }).catch(function () {
            window.prompt('لینک سند:', url);
        });
    } else {
        window.prompt('لینک سند را کپی کنید:', url);
    }
});

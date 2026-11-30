/* Admin-only enhancements. */
(function () {
    'use strict';
    // Live image preview for file inputs: <input type="file" data-preview="#imgPreview">
    document.addEventListener('change', function (e) {
        const input = e.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.preview) return;
        const host = document.querySelector(input.dataset.preview);
        if (!host) return;
        host.innerHTML = '';
        Array.from(input.files || []).slice(0, 8).forEach(file => {
            if (!file.type.startsWith('image/')) return;
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = '';
            img.width = 80; img.height = 80;
            img.style.objectFit = 'cover';
            img.className = 'rounded border me-2 mb-2';
            host.appendChild(img);
        });
    });
})();

// assets/js/main.js - Event Listeners CSP-Compliant (Tanpa inline script)
document.addEventListener('DOMContentLoaded', () => {
    // Smooth scroll ke target elemen
    document.querySelectorAll('[data-scroll]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const target = document.querySelector(btn.dataset.scroll);
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    // Tombol cetak laporan (pengganti inline onclick)
    document.querySelectorAll('[data-print]').forEach(btn => {
        btn.addEventListener('click', () => {
            window.print();
        });
    });

    // Dialog konfirmasi formulir (pengganti inline onsubmit/onclick)
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });
});

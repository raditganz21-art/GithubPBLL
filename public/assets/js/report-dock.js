(function () {
    const dock = document.getElementById('floating-report-dock');
    const trigger = document.getElementById('floating-report-trigger');
    const card = document.getElementById('floating-report-card');
    const closeBtn = document.getElementById('floating-report-close');
    const resetBtn = document.getElementById('floating-report-reset');
    const form = document.getElementById('floating-report-form');
    const reasonSelect = document.getElementById('report-reason');
    const descInput = document.getElementById('report-description');
    const descLabel = document.getElementById('report-description-label');

    if (!dock || !trigger || !card || !form || !reasonSelect || !descInput) return;

    function syncComplaintField() {
        const isOther = reasonSelect.value === 'other';
        descInput.required = isOther;
        descInput.minLength = isOther ? 10 : 0;
        if (descLabel) {
            descLabel.textContent = isOther
                ? 'Keluhan Kegiatan *'
                : 'Detail Keluhan Tambahan (Opsional)';
        }
        descInput.placeholder = isOther
            ? 'Ketikkan keluhan Anda mengenai kegiatan ini (minimal 10 karakter)...'
            : 'Tambahkan keterangan pendukung jika diperlukan...';
    }

    function toggleCard(forceOpen) {
        const nextState = typeof forceOpen === 'boolean' ? forceOpen : !card.classList.contains('is-open');
        card.classList.toggle('is-open', nextState);
        trigger.setAttribute('aria-expanded', nextState ? 'true' : 'false');
        if (nextState) {
            syncComplaintField();
            setTimeout(() => descInput.focus(), 60);
        }
    }

    trigger.addEventListener('click', () => toggleCard());
    closeBtn?.addEventListener('click', () => toggleCard(false));
    resetBtn?.addEventListener('click', () => {
        form.reset();
        reasonSelect.value = 'other';
        syncComplaintField();
        descInput.focus();
    });
    reasonSelect.addEventListener('change', syncComplaintField);

    document.addEventListener('click', (e) => {
        if (card.classList.contains('is-open') && !dock.contains(e.target)) {
            toggleCard(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && card.classList.contains('is-open')) {
            toggleCard(false);
        }
    });

    if (window.location.hash === '#form-laporan') {
        toggleCard(true);
    } else {
        syncComplaintField();
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest && event.target.closest('a[href$="#form-laporan"]');
        if (!link) return;
        event.preventDefault();
        toggleCard(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
})();

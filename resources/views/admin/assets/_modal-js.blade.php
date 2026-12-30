    // Modal tidak boleh ditutup saat upload berjalan
        const uploading = modal => !!modal.querySelector('[type=submit]:disabled');
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!uploading(modal)) modal.classList.remove('active');
        }
        window.onclick = function (event) {
            if (event.target.classList.contains('modal-overlay')) closeModal(event.target.id);
        };
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.active').forEach(m => closeModal(m.id));
        });
    
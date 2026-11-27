/* Códice del Eclipse — JavaScript de interfaz (ES6+). */
(() => {
    'use strict';

    /* ---------- Tema claro/oscuro (persistido en localStorage) ---------- */
    const root = document.documentElement;
    const icon = document.getElementById('themeIcon');
    const btn = document.getElementById('themeToggle');

    const paintIcon = () => {
        if (!icon) return;
        icon.className = root.getAttribute('data-bs-theme') === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
    };
    paintIcon();

    btn?.addEventListener('click', () => {
        const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', next);
        try { localStorage.setItem('theme', next); } catch (e) { /* almacenamiento no disponible */ }
        paintIcon();
    });

    /* ---------- Validación HTML5 en el cliente (mensajes traducidos por PHP) ---------- */
    document.querySelectorAll('form.needs-validation').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
                form.querySelector(':invalid')?.focus();
            }
            form.classList.add('was-validated');
        });
        // Al corregir un campo marcado por el servidor, se quita el estado inválido
        form.querySelectorAll('.is-invalid').forEach((el) => {
            el.addEventListener('input', () => el.classList.remove('is-invalid'));
        });
    });

    /* ---------- Modal de borrado de criatura (listado) ---------- */
    const deleteModal = document.getElementById('deleteModal');
    deleteModal?.addEventListener('show.bs.modal', (ev) => {
        const b = ev.relatedTarget;
        if (!b) return;
        document.getElementById('deleteId').value = b.dataset.deleteId || '';
        document.getElementById('deleteName').textContent = b.dataset.deleteName || ''; // textContent: sin XSS
    });

    /* ---------- Modal de borrado de botín (ficha) ---------- */
    const lootModal = document.getElementById('deleteLootModal');
    lootModal?.addEventListener('show.bs.modal', (ev) => {
        const b = ev.relatedTarget;
        if (!b) return;
        document.getElementById('deleteLootN').value = b.dataset.lootN || '';
        document.getElementById('deleteLootName').textContent = b.dataset.lootName || '';
    });

    /* ---------- Cierre automático de alertas de éxito ---------- */
    document.querySelectorAll('.alert-success').forEach((a) => {
        setTimeout(() => bootstrap.Alert.getOrCreateInstance(a).close(), 5000);
    });
})();

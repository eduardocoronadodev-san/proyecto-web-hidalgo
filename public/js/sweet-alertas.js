(function () {
    document.querySelectorAll('[data-sweet-alert]').forEach(function (elemento) {
        var icono = elemento.dataset.swalIcon;
        var iconosPermitidos = ['success', 'error', 'warning', 'info', 'question'];
        if (!iconosPermitidos.includes(icono)) {
            icono = 'info';
        }

        if (!window.Swal) {
            console.error('SweetAlert2 no está disponible; se muestra la notificación en la página.');
            return;
        }

        elemento.hidden = true;
        window.Swal.fire({
            title: elemento.dataset.swalTitle || (icono === 'success' ? '¡Listo!' : 'Atención'),
            text: elemento.textContent.trim(),
            icon: icono,
            confirmButtonText: 'Aceptar'
        }).then(function () {
            elemento.remove();
        });
    });
})();

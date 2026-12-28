/**
 * Alterna la visibilidad de un input de contraseña y su ícono asociado (sin depender de jQuery).
 */
function togglePasswordVisibility(inputId, iconSelector) {
    const input = document.getElementById(inputId);
    if (!input) {
        return;
    }

    const mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';

    const iconos = document.querySelectorAll(iconSelector);
    iconos.forEach((icono) => {
        icono.classList.toggle('fa-eye', mostrar);
        icono.classList.toggle('fa-eye-slash', !mostrar);
    });
}

function mostrarPwd() {
    togglePasswordVisibility('contrasena', '.icon');
}

function mostrarRegistro() {
    togglePasswordVisibility('contrasena_r', '.icon_r');
}

document.addEventListener('DOMContentLoaded', () => {
    const btn = document.querySelector('#btn');
    const sidebar = document.querySelector('.sidebar');

    if (btn && sidebar) {
        btn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
    }
});
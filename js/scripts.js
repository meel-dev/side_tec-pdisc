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

    if (sidebar) {
        let fijado = false;

        sidebar.addEventListener('mouseenter', () => {
            sidebar.classList.add('active');
        });

        sidebar.addEventListener('mouseleave', () => {
            if (!fijado) {
                sidebar.classList.remove('active');
            }
        });

        if (btn) {
            btn.addEventListener('click', () => {
                fijado = !fijado;
                sidebar.classList.toggle('active', fijado);
            });
        }
    }
});
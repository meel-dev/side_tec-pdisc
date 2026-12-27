document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();  // Previene el comportamiento por defecto del formulario

    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;

    // Realiza la solicitud AJAX
    fetch('login.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'  // Define que es una solicitud AJAX
        },
        body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Redirigir o mostrar mensaje de éxito
            window.location.href = '../index.php';
        } else {
            // Mostrar error
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
});


<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Asistencia</title>
</head>
<body>
    <h2>Registrar Asistencia</h2>
    <form method="POST" action="1.php">
        <h3>Seleccione el Año:</h3>
        <select name="Años" id="anios" required onchange="updateCursos()">
            <option value="">-- Seleccione --</option>
            <option value="1">1ro</option>
            <option value="2">2do</option>
            <option value="3">3ro</option>
            <option value="4">4to</option>
            <option value="5">5to</option>
            <option value="6">6to</option>
            <option value="7">7mo</option>
        </select>

        <h3>Seleccione el Curso:</h3>
        <select name="idCurso" id="cursos" required>
            <option value="">-- Seleccione un año primero --</option>
        </select>

        <h3>Fecha de Asistencia:</h3>
        <input type="date" name="fechaAsistencia" required>

        <h3>Seleccione Asistencia:</h3>
        <div id="alumnos"></div> <!-- Espacio para mostrar los alumnos -->

        <button type="submit">Registrar Asistencias</button>
    </form>

    <script>
        function updateCursos() {
            const anio = document.getElementById("anios").value;
            const cursosSelect = document.getElementById("cursos");
            const alumnosDiv = document.getElementById("alumnos");

            // Limpiar cursos y alumnos al cambiar el año
            cursosSelect.innerHTML = '';
            alumnosDiv.innerHTML = '';

            let cursos = [];
            switch (anio) {
                case '1':
                    cursos = ['Primera', 'Segunda', 'Tercera', 'Cuarta', 'Quinta'];
                    break;
                case '2':
                    cursos = ['Primera', 'Segunda', 'Tercera', 'Cuarta'];
                    break;
                case '3':
                    cursos = ['Primera', 'Segunda', 'Tercera', 'Cuarta'];
                    break;
                case '4':
                    cursos = ['1ra', '2da'];
                    break;
                case '5':
                case '6':
                case '7':
                    cursos = ['Informatica', 'Construcciones'];
                    break;
            }

            // Agregar opciones de cursos al select
            cursos.forEach((curso, index) => {
                const option = document.createElement("option");
                option.value = index + 1;
                option.textContent = curso;
                cursosSelect.appendChild(option);
            });

            // Cargar alumnos
            if (cursos.length > 0) {
                loadAlumnos(anio);
            }
        }

        function loadAlumnos(anio) {
            const xhr = new XMLHttpRequest();
            xhr.open("POST", "load_alumnos.php", true); // Llamar a un archivo para cargar los alumnos
            xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
            xhr.onload = function() {
                document.getElementById("alumnos").innerHTML = this.responseText;
            };
            xhr.send("Años=" + anio);
        }
    </script>
</body>
</html>

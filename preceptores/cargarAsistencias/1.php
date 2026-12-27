<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario de Turnos</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid black;
            padding: 10px;
            text-align: center;
        }

        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>

    <h2>Calendario de Turnos</h2>

    <?php
    // Verificar si el formulario ha sido enviado
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Conexión a la base de datos (ajustar con tus credenciales)
        include("Conexion2.php"); // Asegúrate de que este archivo tenga la conexión a la base de datos

        $conn = mysqli_connect($Host, $UserBD, $PasswordBD, $BD);
        if ($conn->connect_error) {
            die("Error de conexión: " . $conn->connect_error);
        }

        // Recoger el curso seleccionado
        $curso = $_POST['curso'];

        // Recoger los turnos enviados
        $turnos = $_POST['turnos'];

        // Procesar y guardar los datos de los turnos en la base de datos
        foreach ($turnos as $dia => $marcas) {
            foreach ($marcas as $turno => $seleccionado) {
                if ($seleccionado == 'on') {
                    $sql = "INSERT INTO calendario_turnos (dia, turno, curso) VALUES ('$dia', '$turno', '$curso')";
                    if ($conn->query($sql) === TRUE) {
                        echo "Turno guardado para el curso: $curso, Día: $dia, Turno: $turno <br>";
                    } else {
                        echo "Error al guardar: " . $conn->error . "<br>";
                    }
                }
            }
        }

        // Cerrar la conexión
        $conn->close();
    }
    ?>

    <form action="" method="post">
        <label for="curso">Seleccionar Curso:</label>
        <select name="curso" id="curso" required>
            <option value="Curso A">Curso A</option>
            <option value="Curso B">Curso B</option>
            <option value="Curso C">Curso C</option>
            <!-- Agrega más opciones de cursos aquí -->
        </select>
        <br><br>

        <table>
            <thead>
                <tr>
                    <th>Día</th>
                    <th>Lunes</th>
                    <th>Martes</th>
                    <th>Miércoles</th>
                    <th>Jueves</th>
                    <th>Viernes</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Array de días (lunes a viernes)
                $dias = ["Lunes", "Martes", "Miércoles", "Jueves", "Viernes"];
                // Nombres de los turnos
                $turnos = [1, 2, 3];

                // Generar filas para los turnos
                foreach ($turnos as $turno) {
                    echo "<tr>";
                    echo "<td>Turno $turno</td>";
                    foreach ($dias as $dia) {
                        echo "<td><input type='checkbox' name='turnos[$dia][$turno]'></td>";
                    }
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
        <br>
        <input type="submit" value="Guardar Turnos">
    </form>

</body>
</html>

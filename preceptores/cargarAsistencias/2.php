
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizar Turnos</title>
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

        .checked {
            background-color: #c8e6c9; /* Color para indicar que la casilla está marcada */
        }
    </style>
</head>
<body>

    <h2>Turnos Registrados</h2>

    <?php
    // Conexión a la base de datos (ajustar con tus credenciales)
    include("Conexion2.php");

    $conn = mysqli_connect($Host, $UserBD, $PasswordBD, $BD);
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }

    // Consultar todos los turnos
    $sql = "SELECT dia, turno, curso FROM calendario_turnos ORDER BY curso, dia, turno";
    $resultado = $conn->query($sql);

    // Array para almacenar los turnos
    $turnos = [];
    if ($resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            $turnos[$fila['curso']][$fila['dia']][$fila['turno']] = true;
        }
    }

    // Días y turnos
    $dias = ["Lunes", "Martes", "Miércoles", "Jueves", "Viernes"];
    $turnoNombres = [1, 2, 3];

    // Mostrar los turnos por curso
    foreach ($turnos as $curso => $turnoData) {
        echo "<h3>Curso: $curso</h3>";
        echo "<table>";
        echo "<thead><tr><th>Día</th><th>Turno 1</th><th>Turno 2</th><th>Turno 3</th></tr></thead><tbody>";
        
        // Generar filas para los días
        foreach ($dias as $dia) {
            echo "<tr><td>$dia</td>";
            foreach ($turnoNombres as $turno) {
                $checked = isset($turnoData[$dia][$turno]) ? 'checked' : '';
                echo "<td><input type='checkbox' $checked disabled></td>"; // Casillas de verificación deshabilitadas
            }
            echo "</tr>";
        }
        
        echo "</tbody></table><br>";
    }

    // Cerrar la conexión
    $conn->close();
    ?>

</body>
</html>

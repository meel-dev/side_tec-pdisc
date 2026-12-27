<?php
require('../session_check.php');
require('../utilidades.php');

$mes = date('m'); // mes actual
$año = date('Y'); // año actual

// Obtener el número de días en el mes
$diasDelMes = cal_days_in_month(CAL_GREGORIAN, $mes, $año);

// Ejemplo de obtención de alumnos:
$VerAlumnos = "SELECT dni FROM alumno WHERE idCurso = ?";
$stmt = $Conexion->prepare($VerAlumnos);
$stmt->bind_param("s", $idCurso);
$stmt->execute();
$ResultadoListaAlumnos = $stmt->get_result();

// Guardar alumnos en un array
$alumnos = [];
while ($fila = $ResultadoListaAlumnos->fetch_assoc()) {
    $alumnos[] = $fila; // Cada fila es un array asociativo con dni y nombre
}

// Formulario de asistencias
echo "<h2>Registrar Asistencias - Mes: " . date('F Y') . "</h2>";
echo "<form method='POST' action='guardar_asistencias.php'>"; // Cambia el action al archivo que maneja la lógica para guardar

echo "<table border='1'>";
echo "<tr>";
echo "<th>Nombre</th>"; // Encabezado de alumnos

// Crear encabezados de los días
for ($dia = 1; $dia <= $diasDelMes; $dia++) {
    echo "<th>$dia</th>";
}
echo "</tr>";

// Crear filas para cada alumno
foreach ($alumnos as $alumno) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($alumno['nombre']) . "</td>"; // Nombre del alumno

    // Crear columnas para cada día del mes
    for ($dia = 1; $dia <= $diasDelMes; $dia++) {
        // Agregar un select para la asistencia
        echo "<td>";
        echo "<select name='asistencia[" . htmlspecialchars($alumno['dni']) . "][" . $dia . "]'>";
        echo "<option value=''>Seleccione</option>";
        echo "<option value='P'>Presente</option>";
        echo "<option value='T'>Tarde</option>";
        echo "<option value='F'>Ausente</option>";
        echo "<option value='J'>Justificado</option>";
        echo "</select>";
        echo "</td>";
    }
    echo "</tr>";
}

echo "</table>";
echo "<button type='submit'>Guardar Asistencias</button>";
echo "</form>";

// Cerrar la conexión a la base de datos
$Conexion->close();
?>

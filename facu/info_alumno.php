<?php 
    include('header_alumno.php'); 
    require_once('./srv/utilidades.php');
?>

<head>
    <link rel="stylesheet" href="styles.css">
    <title>Informacion Alumno</title>
</head>


<div class="container">
    <h2>Información del alumno</h2>


    <!-- NOTAS -->
    <div class="accordion accordion-flush" id="accordionNotas">
        <!-- Acordeón Notas -->
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseNotas" aria-expanded="false" aria-controls="flush-collapseNotas">
                    Boletín
                </button>
            </h2>
            <div id="flush-collapseNotas" class="accordion-collapse collapse" aria-labelledby="flush-headingNotas" data-bs-parent="#accordionNotas">
                <div class="accordion-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th scope="col">Materia</th> 
                                    <th scope="col">1° Informe de avance</th>
                                    <th scope="col">1 Cuatrimestre</th>
                                    <th scope="col">2° Informe de avance</th>
                                    <th scope="col">2° Cuatrimestre</th>
                                </tr>
                            </thead>
                            <tbody>
                                
                            <?php
                               
                                // Variables iniciales
                                $materias = [];

                                // Conexión a la base de datos
                                include("conexion.php");
                                $con = mysqli_connect($host, $user, $pwd, $db) or die("Fallo de conexión: " . mysqli_connect_error());

                                $idAlumno = '44565666'; // $_SESSION['USERNAME'];

                                // Consulta para obtener todas las materias y sus calificaciones correspondientes
                                $query = "SELECT materia.id, 
                                    materia.nombre, 
                                    notas.calificacion, 
                                    notas.tipoCalificacion 
                                    FROM materia 
                                    INNER JOIN notas ON materia.id = notas.idMateria 
                                    INNER JOIN alumno ON notas.dni = alumno.dni 
                                    WHERE alumno.dni = '$idAlumno';";

                                $result = mysqli_query($con, $query) or die("Error de consulta: " . mysqli_error($con));

                                // Procesamos los resultados
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $materia_id = $row['id'];
                                        $nombre_materia = $row['nombre'];

                                        // Si la materia no está en el array, la añadimos
                                        if (!isset($materias[$materia_id])) {
                                            $materias[$materia_id] = [
                                                'nombre' => $nombre_materia,
                                                'primer_avance' => "Sin nota",
                                                'primer_informe' => "Sin nota",
                                                'segundo_avance' => "sin nota",
                                                'segundo_informe' => "Sin nota"
                                            ];
                                        }

                                        // Asignamos las calificaciones según el tipo
                                        switch ($row['tipoCalificacion']) {
                                            case 6:
                                                $materias[$materia_id]['primer_avance'] = $row['calificacion'];
                                                break;
                                            case 7:
                                                $materias[$materia_id]['primer_informe'] = $row['calificacion'];
                                                break;
                                            case 8:
                                                $materias[$materia_id]['segundo_avance'] = $row['calificacion'];
                                                break;
                                            case 9:
                                                $materias[$materia_id]['segundo_informe'] = $row['calificacion'];
                                                break;
                                        }
                                    }
                                } else {
                                    echo "<tr><td colspan='6'>No se encontraron resultados</td></tr>";
                                }

                                // Mostramos las filas de la tabla con las calificaciones de cada materia
                                foreach ($materias as $materia) {
                                    echo "<tr>";
                                    echo "<td>" . $materia['nombre'] . "</td>";
                                    echo "<td>" . $materia['primer_avance'] . "</td>";
                                    echo "<td>" . $materia['primer_informe'] . "</td>";
                                    echo "<td>" . $materia['segundo_avance'] . "</td>";
                                    echo "<td>" . $materia['segundo_informe'] . "</td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        

<!-- Acordeón Notas por Materia -->
<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseTwo" aria-expanded="false" aria-controls="flush-collapseTwo">
            Notas Por Materia
        </button>
    </h2>
    <div id="flush-collapseTwo" class="accordion-collapse collapse" aria-labelledby="flush-headingTwo" data-bs-parent="#accordionNotas">
        <div class="accordion-body">
            <form method="POST" action="" class="form-notas">
                <div class="form-group mb-3">
                    <label for="materiaSelect" class="form-label">Selecciona una materia:</label>
                    <select id="materiaSelect" name="materia" class="form-select" required>
                        <option value="todas">Todas las materias</option> <!-- Nueva opción para ver todas las notas -->
                        <?php
                        include("conexion.php");
                        $con = mysqli_connect($host, $user, $pwd, $db) or die("Fallo de conexión: " . mysqli_connect_error());

                        // Consulta para obtener todas las materias
                        $queryMaterias = "SELECT id, nombre FROM materia;";
                        $resultMaterias = mysqli_query($con, $queryMaterias);

                        if ($resultMaterias) {
                            while ($row = mysqli_fetch_assoc($resultMaterias)) {
                                echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['nombre']) . "</option>";
                            }
                        } else {
                            echo "<option value=''>No hay materias disponibles</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn-notas">Mostrar Notas</button>
            </form>

            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">Materia</th> 
                            <th scope="col">Nota</th>
                            <th scope="col">Tipo de nota</th>
                            <th scope="col">Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Código para obtener las notas y almacenarlas en un array
                        $notasArray = [];

                        $queryNotas = "SELECT materia.nombre, notas.calificacion, notas.fechaCalificacion, notas.tipoCalificacion
                                       FROM materia
                                       INNER JOIN notas ON materia.id = notas.idMateria
                                       INNER JOIN alumno ON notas.dni = alumno.dni 
                                       WHERE alumno.dni = '$idAlumno'";

                        if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['materia']) && $_POST['materia'] != 'todas') {
                            $materiaSeleccionada = mysqli_real_escape_string($con, $_POST['materia']);
                            $queryNotas .= " AND materia.id = '$materiaSeleccionada'";
                        }

                        $resultNotas = mysqli_query($con, $queryNotas);

                        if ($resultNotas && mysqli_num_rows($resultNotas) > 0) {
                            while ($row = mysqli_fetch_assoc($resultNotas)) {
                                // Excluir notas con tipo 4 (Nota Asistencia)
                                if ($row['tipoCalificacion'] > 4) {
                                    continue;
                                }

                                $notasArray[] = $row; // Agregar las notas al array
                            }
                        }

                        // Implementación del método burbuja para ordenar el array por fecha
                        function ordenarPorFecha($array) {
                            $n = count($array);
                            for ($i = 0; $i < $n - 1; $i++) {
                                for ($j = 0; $j < $n - $i - 1; $j++) {
                                    if (strtotime($array[$j]['fechaCalificacion']) < strtotime($array[$j + 1]['fechaCalificacion'])) {
                                        // Intercambiar las posiciones
                                        $temp = $array[$j];
                                        $array[$j] = $array[$j + 1];
                                        $array[$j + 1] = $temp;
                                    }
                                }
                            }
                            return $array;
                        }

                        // Ordenar el array de notas por fecha
                        $notasArray = ordenarPorFecha($notasArray);

                        // Mostrar las notas ordenadas en la tabla
                        $notasEncontradas = false; // Inicializamos la bandera como falsa

                        if (count($notasArray) > 0) {
                            $notasEncontradas = true; // Si hay notas en el array, cambiamos la bandera a verdadero
                            foreach ($notasArray as $row) {
                                $nombre = $row['nombre'];
                                $nota = $row['calificacion'];
                                $fecha = $row['fechaCalificacion'];

                                // Convertir tipoCalificacion a su texto descriptivo
                                switch ($row['tipoCalificacion']) {
                                    case 1:
                                        $tipo = "Trabajo Práctico";
                                        break;
                                    case 2:
                                        $tipo = "Examen";
                                        break;
                                    case 3:
                                        $tipo = "Nota Concepto";
                                        break;
                                    case 4:
                                        $tipo = "Nota Asistencia";
                                        break;
                                }

                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($nombre) . "</td>";
                                echo "<td>" . htmlspecialchars($nota) . "</td>";
                                echo "<td>" . htmlspecialchars($tipo) . "</td>";
                                echo "<td>" . htmlspecialchars($fecha) . "</td>";
                                echo "</tr>";
                            }
                        }

                        // Si no se encontraron notas válidas, mostramos el mensaje correspondiente
                        if (!$notasEncontradas) {
                            echo "<tr><td colspan='4'>La materia no tiene nota.</td></tr>";
                        }
                        ?>

                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


        <!-- ASISTENCIAS -->
<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseAsis" aria-expanded="false" aria-controls="flush-collapseAsis">
            Asistencias
        </button>
    </h2>
    <div id="flush-collapseAsis" class="accordion-collapse collapse" aria-labelledby="flush-headingAsis" data-bs-parent="#accordionNotas">
        <div class="accordion-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">Meses</th>
                            <th scope="col">Faltas</th>
                            <th scope="col">Justificados</th>
                            <th scope="col">Tardes</th>
                            <th scope="col">Total Justificados y Tardes</th>
                            <th scope="col">Asistencias</th>
                            <th scope="col">Total Asistencias</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // DNI debe ser asignado dinámicamente
                        $dni = '44666555'; // Reemplazar con la variable de DNI real
                        $queryasistencia = "SELECT MONTH(fechaAsistencia) AS mes, 
                                                    SUM(CASE WHEN tipoAsistencia = 'P' THEN 1 ELSE 0 END) AS asistencias,
                                                    SUM(CASE WHEN tipoAsistencia = 'F' THEN 1 ELSE 0 END) AS faltas,
                                                    SUM(CASE WHEN tipoAsistencia = 'T' THEN 1 ELSE 0 END) AS tardanzas,
                                                    SUM(CASE WHEN tipoAsistencia = 'J' THEN 1 ELSE 0 END) AS justificados
                                                FROM asistencias 
                                                WHERE dni = '$dni' 
                                                GROUP BY MONTH(fechaAsistencia)";

                        $resultAsistencia = mysqli_query($con, $queryasistencia);
                        
                        // Inicializar un array para rastrear los meses sin datos
                        $months = array_fill(3, 10, ['faltas' => 0, 'asistencias' => 0, 'justificados' => 0, 'tardanzas' => 0]);

                        // Poblamos el array con los resultados
                        if ($resultAsistencia && mysqli_num_rows($resultAsistencia) > 0) {
                            while ($row = mysqli_fetch_assoc($resultAsistencia)) {
                                $months[$row['mes']]['faltas'] = $row['faltas'];
                                $months[$row['mes']]['asistencias'] = $row['asistencias'];
                                $months[$row['mes']]['justificados'] = $row['justificados'];
                                $months[$row['mes']]['tardanzas'] = $row['tardanzas'];
                            }
                        }

                        // Mostrar los resultados para cada mes
                        foreach ($months as $month => $data) {
                            echo "<tr>";
                            echo "<td>" . strftime('%B', mktime(0, 0, 0, $month, 1)) . "</td>"; // Convertir número de mes a nombre en español
                            echo "<td>" . $data['faltas'] . "</td>";
                            echo "<td>" . $data['justificados'] . "</td>"; // Justificados
                            echo "<td>" . $data['tardanzas'] . "</td>"; // Tardanzas
                            echo "<td>" . ($data['justificados'] + $data['tardanzas']) . "</td>"; // Total justificados y tardanzas
                            echo "<td>" . $data['asistencias'] . "</td>"; // Total asistencias
                            echo "<td>" . ($data['asistencias'] + $data['justificados'] + $data['tardanzas']) . "</td>"; // Total incluyendo justificados y tardanzas
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


                <!-- PREVIAS -->

        <!-- <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseFour" aria-expanded="false" aria-controls="flush-collapseFour">
                    Previas
                </button>
            </h2>
            <div id="flush-collapseFour" class="accordion-collapse collapse" aria-labelledby="flush-headingFour" data-bs-parent="#accordionFlushExample">
                <div class="accordion-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th scope="col">Materias</th>
                                    <th scope="col">Nota</th>
                                    <th scope="col">Intensificando</th>
                                    <th scope="col">Recursando</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div> -->
        
    </div>
</div>

<?php include('footer.php'); ?>

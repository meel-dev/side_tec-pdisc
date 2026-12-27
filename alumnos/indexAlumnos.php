<?php
    session_start();
    $idAlumno = $_SESSION['SESION']['USERNAME'];
    // include('header_alumno.php'); 
    include("../srv/utilidades.php");
    // $conexion = new mysqli('localhost', $user, $password, $BD); or die("Fallo de conexión: " . mysqli_connect_error());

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
                                $consulta_datosAnance =
                                $conexion -> prepare("SELECT materia.id, 
                                    materia.nombre, 
                                    notas.calificacion, 
                                    notas.tipoCalificacion 
                                    FROM materia 
                                    INNER JOIN notas ON materia.id = notas.idMateria 
                                    INNER JOIN alumno ON notas.dni = alumno.dni 
                                    WHERE alumno.dni = ? ");

                                $consulta_datosAnance-> bind_param("i", $idAlumno);
                                $consulta_datosAnance -> execute();
                                $resultadoConsulta_datosAnance= $consulta_datosAnance -> get_result();
                        
                                // $result = mysqli_query($con, $query) or die("Error de consulta: " . mysqli_error($con));

                                // Procesamos los resultados
                                if (mysqli_num_rows($resultadoConsulta_datosAnance) > 0) {
                                    while ($row = mysqli_fetch_assoc($resultadoConsulta_datosAnance)) {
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
                       
                       $consulta_datosMateria = 
                       $conexion -> prepare("SELECT id, nombre FROM materia;");
                       $consulta_datosMateria -> execute();
                       $resultadoConsulta_datosMateria = $consulta_datosMateria -> get_result();


                        if ($resultadoConsulta_datosMateria > 0) {
                            while ($row = mysqli_fetch_assoc($resultadoConsulta_datosMateria)) {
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

                         // Variables iniciales
                         $materias = [];
                         $consulta_datosNotas1 =
                         $conexion -> prepare("SELECT materia.nombre, notas.calificacion, notas.fechaCalificacion, notas.tipoCalificacion
                                       FROM materia
                                       INNER JOIN notas ON materia.id = notas.idMateria
                                       INNER JOIN alumno ON notas.dni = alumno.dni 
                                       WHERE alumno.dni = ?");

                         $consulta_datosNotas1 -> bind_param("i", $idAlumno);
                         $consulta_datosNotas1 -> execute();
                         $resultadoConsulta_datosNotas1 = $consulta_datosNotas1 -> get_result();

    

                        if ($resultadoConsulta_datosNotas1 && mysqli_num_rows($resultadoConsulta_datosNotas1) > 0) {
                            while ($row = mysqli_fetch_assoc($resultadoConsulta_datosNotas1)) {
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
                <?php 

                // Define el mes y año a mostrar (por defecto el actual)
                $mes = isset($_GET['mes']) ? $_GET['mes'] : date('m');
                $ano = isset($_GET['ano']) ? $_GET['ano'] : date('Y');

                // Nombre del mes en español
                $meses = [
                 1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                ];
                $nombreMes = $meses[(int)$mes]; // Obtiene el nombre del mes en español

                // Consulta las fechas de la BD para el mes y año específicos
                
                
                 $consulta_datosCalendario =
                            $conexion -> prepare("SELECT DAY(fechaAsistencia) as dia, idCurso, tipoAsistencia 
                            FROM asistencias 
                            WHERE MONTH(fechaAsistencia) = ? 
                            AND YEAR(fechaAsistencia) = ? AND dni = ? ");

                $consulta_datosCalendario -> bind_param("sss", $mes, $ano, $idAlumno );
                $consulta_datosCalendario -> execute();
                $resultadoConsulta_datosCalendario = $consulta_datosCalendario -> get_result();
                    

                // Carga los eventos en un array
                $eventos = [];
                while ($row = $resultadoConsulta_datosCalendario ->fetch_assoc()) {
                $eventos[$row['dia']] = [
                'idCurso' => $row['idCurso'],
                'tipoAsistencia' => $row['tipoAsistencia']
                ];
                }

                // Datos de calendario
                $diasMes = cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
                $primerDia = date('N', strtotime("$ano-$mes-01"));

                // Cálculo para el mes y año anterior y siguiente
                $mesAnterior = $mes - 1;
                $anoAnterior = $ano;
                $mesSiguiente = $mes + 1;
                $anoSiguiente = $ano;

                if ($mesAnterior < 1) {
                  $mesAnterior = 12;
                  $anoAnterior--;
                }
                
                if ($mesSiguiente > 12) {
                 $mesSiguiente = 1;
                $anoSiguiente++;
                 }
                ?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Calendario de Asistencias</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; flex-direction: column; align-items: center; margin: 0; background-color: #f3f4f6; }
        h2 { color: #333; font-size: 1.8em; margin-top: 20px; }
        
        /* Tabla de calendario */
        .calendar-container { background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); padding: 20px; max-width: 700px; width: 90%; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e2e8f0; padding: 15px; text-align: center; font-size: 1em; }
        th { background-color: #edf2f7; color: #333; font-weight: bold; }
        
        /* Estilos de tipos de asistencia */
        .asistencia { background-color: #c8e6c9; color: #2e7d32; font-weight: bold; } /* Verde claro */
        .falta { background-color: #ffcdd2; color: #c62828; font-weight: bold; }     /* Rojo claro */
        .tarde { background-color: #fff9c4; color: #f9a825; font-weight: bold; }    /* Amarillo claro */
        
        /* Enlaces de navegación */
        .nav-links { display: flex; justify-content: space-between; margin-top: 20px; width: 100%; }
        .nav-links a { text-decoration: none; color: #007bff; font-weight: bold; padding: 8px 16px; background-color: #e2e8f0; border-radius: 5px; transition: background 0.3s; }
        .nav-links a:hover { background-color: #cbd5e0; }
    </style>
</head>
<body>
    <h2>Calendario de Asistencias - <?php echo "$nombreMes $ano"; ?></h2>

    <div class="calendar-container">
        <div class="nav-links">
            <a href="?mes=<?php echo $mesAnterior; ?>&ano=<?php echo $anoAnterior; ?>">← Mes Anterior</a>
            <a href="?mes=<?php echo $mesSiguiente; ?>&ano=<?php echo $anoSiguiente; ?>">Mes Siguiente →</a>
        </div>

        <table>
            <tr>
                <th>Lun</th><th>Mar</th><th>Mié</th><th>Jue</th><th>Vie</th><th>Sáb</th><th>Dom</th>
            </tr>
            <tr>
                <?php
                // Espacios vacíos hasta el primer día
                for ($i = 1; $i < $primerDia; $i++) {
                    echo "<td></td>";
                }

                // Dibuja los días del mes
                for ($dia = 1; $dia <= $diasMes; $dia++) {
                    $clase = isset($eventos[$dia]) ? 
                        ($eventos[$dia]['tipoAsistencia'] == 1 ? "asistencia" : 
                        ($eventos[$dia]['tipoAsistencia'] == 2 ? "falta" : "tarde")) : "";

                    echo "<td class='$clase'>$dia";
                    
                    if (isset($eventos[$dia])) {
                        echo "<br><small>Curso: " . htmlspecialchars($eventos[$dia]['idCurso']) . "</small>";
                    }
                    echo "</td>";

                    if (($dia + $primerDia - 1) % 7 == 0) {
                        echo "</tr><tr>";
                    }
                }

                // Completa la fila si el mes termina antes de llenar la semana
                while (($dia + $primerDia - 1) % 7 != 0) {
                    echo "<td></td>";
                    $dia++;
                }
                ?>
            </tr>
        </table>
    </div>
</body>
</html>


 
                    </tbody>
                </table>
            </div>
        </div>


  <!-- PREVIAS -->

<div class="accordion-item">
    <h2 class="accordion-header">

        <!-- Botón para expandir o contraer el acordeón de "Previas" -->
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseFour" aria-expanded="false" aria-controls="flush-collapseFour">
            Previas
        </button>
    </h2>
    <div id="flush-collapseFour" class="accordion-collapse collapse" aria-labelledby="flush-headingFour" data-bs-parent="#accordionFlushExample">
        <div class="accordion-body">
            <div class="table-responsive">
                <!-- Tabla para mostrar los datos de las previas -->
                <table class="table table-striped">
                    <thead>
                        <!-- Encabezado  -->
                        <tr>
                            <th scope="col">DNI</th>
                            <th scope="col">Nombre</th>
                            <th scope="col">Año</th>
                            <th scope="col">División</th>
                            <th scope="col">Orientación</th>
                            <th scope="col">Materia</th>
                            <th scope="col">Nota</th>
                            <th scope="col">Fecha de Previa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- PHP para recuperar y mostrar los datos de las previas -->
                        <?php
                     
                  
                     $consulta_datosSelect =
                     $conexion -> prepare("SELECT 
                            personas.dni, 
                            personas.nombre,  
                            curso.anio, 
                            curso.division, 
                            curso.orientacion,
                            materia.nombre AS nombre_materia,
                            previas.notaActualizada, 
                            previas.fechaPrevia
                        FROM 
                            alumno 
                        JOIN 
                            personas ON personas.dni = alumno.dni
                        JOIN 
                            curso ON curso.id = alumno.idCurso
                        JOIN 
                            previas ON previas.dni = alumno.dni
                        JOIN 
                            materia ON materia.id = previas.idMateria
                        WHERE 
                            previas.notaActualizada <= 4 AND alumno.dni = ? ");

                     $consulta_datosSelect -> bind_param("i", $idAlumno);
                     $consulta_datosSelect -> execute();
                     $resultadoConsulta_datosSelect = $consulta_datosSelect -> get_result();
                       

                
                        // Verificar si la consulta devolvió resultados
                        if ($resultadoConsulta_datosSelect ->num_rows > 0) {
                            // Si hay resultados, iterar sobre cada fila y mostrarla en la tabla
                            while ($row = $resultadoConsulta_datosSelect->fetch_assoc()) {
                                echo "<tr>"; // Comienza una fila en la tabla
                                echo "<td>" . $row['dni'] . "</td>"; // Mostrar DNI
                                echo "<td>" . $row['nombre'] . "</td>"; // Mostrar Nombre
                                echo "<td>" . $row['anio'] . "</td>"; // Mostrar Año
                                echo "<td>" . $row['division'] . "</td>"; // Mostrar División
                                echo "<td>" . $row['orientacion'] . "</td>"; // Mostrar Orientación
                                echo "<td>" . $row['nombre_materia'] . "</td>"; // Mostrar Nombre de la Materia
                                echo "<td>" . $row['notaActualizada'] . "</td>"; // Mostrar Nota Actualizada
                                echo "<td>" . $row['fechaPrevia'] . "</td>"; // Mostrar Fecha de la Previa
                                echo "</tr>"; // Cierra la fila de la tabla
                            }
                        } else {
                            // Si no hay resultados, mostrar un mensaje indicando que no se encontraron registros
                            echo "<tr><td colspan='8'>No se encontraron resultados</td></tr>";
                        }

                      
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div> 
</div>
</div>
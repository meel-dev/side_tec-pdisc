<?php
    session_start(); // Iniciar sesión al comienzo
    
    $EsIndex = 0;
    if(!isset($_SESSION['EXTRA']['Logueado'])){
        $_SESSION['EXTRA']['Logueado'] = FALSE;
    }

    // Definir la ruta raíz para cargar los archivos requeridos
    $Raiz = explode('/', __DIR__);
    for ($i=0; $i < 1; $i++) { 
        array_pop($Raiz);
    }
    $RaizDef = NULL;
    foreach ($Raiz as $Directorio) {
        if ($RaizDef == NULL) {
            $RaizDef = '/';
        } else {
            $RaizDef = $RaizDef . $Directorio . '/';
        }
    }
    $RaizDef = $RaizDef . "srv/";

    require($RaizDef . 'utilidades.php');


    $dniAlumno = isset($_GET['alumno']) ? $_GET['alumno'] : null;
    $alumno_dni = mysqli_real_escape_string($con, $dniAlumno);

    // Consulta para obtener la información del boletín junto con la última fecha
    $query = "SELECT 
            personas.dni as DNI_alumno,
            personas.nombre,
            personas.apellido,
            curso.anio,
            curso.division,
            curso.orientacion,
            curso.turno,
            materia.id,
            materia.nombre AS nombreMateria,
            libroMatriz.calificacion,
            MAX(libroMatriz.fecha) AS ultima_fecha
        FROM 
            alumno
        INNER JOIN 
            personas ON personas.dni = alumno.dni
        INNER JOIN 
            curso ON curso.id = alumno.idCurso
        INNER JOIN 
            libroMatriz ON libroMatriz.dni = alumno.dni
        INNER JOIN 
            materia ON materia.id = libroMatriz.idMateria
        WHERE 
            alumno.dni = $dniAlumno
        GROUP BY 
            personas.dni, 
            personas.nombre, 
            personas.apellido, 
            curso.anio, 
            curso.division, 
            curso.orientacion, 
            curso.turno, 
            materia.id, 
            libroMatriz.calificacion";

    // Ejecutar la consulta
    $result = mysqli_query($con, $query);

    // Verificar si hay resultados
    if (mysqli_num_rows($result) > 0) {
        // Obtener los datos del alumno (solo de la primera fila)
        $row = mysqli_fetch_array($result); ?>

        <!-- Mostrar los datos del alumno -->
        <div class="row">
            <div class="col-md-6">
                <p><strong>DNI:</strong> <?php echo $row['DNI_alumno']; ?></p>
                <p><strong>Nombre y Apellido:</strong> <?php echo $row['nombre'] . " " . $row['apellido']; ?></p>
            </div>
            <div class="col-md-6">
                <p><strong>Actualmente Cursa:</strong> <?php echo $row['anio'] . "° " . $row['division'] . "° " . $row['orientacion'] . " (" . $row['turno'] . ")"; ?></p>
            </div>
        </div>

        <!-- Mostrar la última fecha en la que se cargaron notas -->
        <div class="d-flex justify-content-between mt-4">
            <h3>Boletín de Notas</h3>
            <h5>Última fecha de carga de notas: <?php echo $row['ultima_fecha']; ?></h5>
            <!-- Botón para agregar notas al boletín -->
            <a class="btn-accion" href="registrar-notas-alumno.php?alumno=<?php echo $dniAlumno; ?>">
                <button type="submit">Modificar</button>
            </a>
        </div>
        
        <?php for ($anio = 1; $anio <= 7; $anio++) {
            echo "<h3>Notas - $anio año </h3>"; ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Materia</th>
                        <th>Calificación</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody> <?php
                    // Reiniciar el cursor de los resultados y recorrer todas las filas para generar la tabla del boletín
                    mysqli_data_seek($result, 0); // Volver al primer registro

                    // Salida de datos de cada fila
                    
                        while ($row = mysqli_fetch_assoc($result)) {
                            echo "<tr>";
                            echo "<td>" . $row["nombreMateria"] . "</td>";
                            echo "<td>" . $row["calificacion"] . "</td>";
                            echo "<td>" . $row["ultima_fecha"] . "</td>";  // Mostrar la última fecha
                            echo "</tr>";
                        }
        
                ?> </tbody>
            </table>
<?php }?>
<?php } 
    else {
        echo "<div class='alert alert-danger'>No se encontraron resultados para el DNI: " . $dniAlumno . "</div>";
    }

    // Cerrar la conexión
    mysqli_close($con);
?>

    <!-- Botón para volver -->
     <p> </p>
    <div class="text-center mt-4">
        <a href="listadoCursos.php" class="btn btn-primary">VOLVER</a> 
    </div>
</body>
</html>

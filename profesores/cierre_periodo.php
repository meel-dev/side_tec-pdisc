<!--en el index del cierre de periodo se tiene que poner:
* select cursos del profesor
* select materia dependiendo el cursos
* select periodo. Sus option: 1er cuatrimestre
                              2do cuatrimestre
                              FINAL (este es la planilla, se ve el 1er y 2do cuatri)
                              Intensificacion (es la planilla pero con las columnas "Diciembre, Febrero y Marzo")
* select submite: Buscar -->


<head>
    <link rel="stylesheet" href="../../css/styles.css">
    <title>Periodo</title>
</head>
$_SESSION['SESION']['CARGO_ACTUAL']
<?php
    //$_SESSION['dniPersona'] = 22111333;
    //$_SESSION['cargoPersona'] = "5";
    
    if((isset($_SESSION['EXTRA']['Logueado'])) && ($_SESSION['EXTRA']['Logueado'] == true) && ($_SESSION['cargoPersona'] == "5") || ($_SESSION['cargoPersona'] == "5;7") || ($_SESSION['cargoPersona'] == "5;6")){
        include('../header_profesores.php');
        include_once("../../srv/utilidades.php");
        //$Con = conectar_bd();
        //$query = "SELECT materia.id, materia.nombre, materia.anio,
        //                 notas.idAlumno, notas.idMateria, notas.calificaion, notas.tipoCalificacion
        //                 FROM materia,notas,profesores WHERE profesores.dniPersona = $_SESSION[dniPersona] AND materia.id = notas.idMateria";
        $queryCursoMateria = "SELECT curso.id AS idCurso, materia.id AS idMateria, curso.anio, curso.division, curso.orientacion, materia.nombre 
                            FROM curso 
                            INNER JOIN cursomateria ON cursomateria.idCurso = curso.id 
                            INNER JOIN profesormateria ON cursomateria.idMateria = profesormateria.idMateria 
                            INNER JOIN materia ON materia.id = profesormateria.idMateria
                            WHERE profesormateria.dni = '$_SESSION[dniPersona]' 
                            ORDER BY curso.id ASC";
        $resultCursoMateria = mysqli_query($Conexion,$queryCursoMateria) or die("ERROR: falla en la consulta");
        
        $cursoAnterior=NULL;
        $matrizCurso = [];
        while($rowCurso = mysqli_fetch_array($resultCursoMateria)){
            if(!isset($cursoAnterior)){
                $cursoAnterior = $rowCurso['idCurso'];
            }
            
            if($rowCurso['idCurso'] == $cursoAnterior){
                $matrizCurso[$cursoAnterior]['curso'] =  $rowCurso['anio'].'° '.$rowCurso['division'].'° '.$rowCurso['orientacion'];
                $matrizCurso[$cursoAnterior]['idMateria'][] = $rowCurso['idMateria'];
                $matrizCurso[$cursoAnterior]['nombreMateria'][] = $rowCurso['nombre'];
            }
            else{
                $cursoAnterior = $rowCurso['idCurso'];
                $matrizCurso[$cursoAnterior]['curso'] = $rowCurso['anio'].'° '.$rowCurso['division'].'° '.$rowCurso['orientacion'];
                $matrizCurso[$cursoAnterior]['idMateria'][] = $rowCurso['idMateria'];
                $matrizCurso[$cursoAnterior]['nombreMateria'][] = $rowCurso['nombre'];
            }
        }
?>

<div class="container">
    <h2>INFORME</h2>

    <!-- Acordeon principal para curso -->
    <div class="accordion accordion-flush" id="accordionFlushExample">
        <div class="accordion-item">
            <?php foreach($matrizCurso as $idCurso => $datosCurso){ ?>
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapse<?php echo $idCurso; ?>" aria-expanded="false" aria-controls="flush-collapse<?php echo $idCurso; ?>">
                    <?php echo $datosCurso['curso'].'<br>';?> <!-- Muesta el curso --> 
                </button>
            </h2>
            <div id="flush-collapse<?php echo $idCurso; ?>" class="accordion-collapse collapse" aria-labelledby="flush-heading<?php echo $idCurso; ?>" data-bs-parent="#accordionFlushExample">
                <div class="accordion-body">

                    <!-- Acordeon para materias y asistencias -->
                    <div class="accordion accordion-flush" id="nestedAccordionOpciones<?php echo $idMateria; ?>">
                        <!-- cursos -->
                        <?php foreach($datosCurso['idMateria'] as $id => $idMateria){ ?> <!-- Muestra las materias -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseNotas<?php echo $idMateria; ?>" aria-expanded="false" aria-controls="flush-collapseNotas<?php echo $idMateria; ?>">
                                    <?php echo $datosCurso['nombreMateria'][$id]; ?>
                                </button>
                            </h2>
                            <div id="flush-collapseNotas<?php echo $idMateria; ?>" class="accordion-collapse collapse" aria-labelledby="flush-headingPlanilla" data-bs-parent="#nestedAccordionOpciones<?php echo $idMateria; ?>">
                                <div class="accordion-body">
                                    <!-- Formulario para la tabla de alumnos con sus nombres y apellidos para matematica -->
                                    <form method="POST" action="guardar_notas.php">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th scope="col">Apellido y Nombre</th>
                                                    <th scope="col">1° Informe</th>
                                                    <th scope="col">1° Cuatri.</th>
                                                    <th scope="col">2° Informe</th>
                                                    <th scope="col">2° Cuatri.</th>
                                                    <th scope="col">NOTA FINAL</th>
                                                    <th scope="col">Diciembre</th>
                                                    <th scope="col" >Febrero</th>
                                                    <th scope="col">Marzo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                    $queryAlumnos = "SELECT alumno.idCurso, planillas.idMateria, alumno.dni,
                                                                    CONCAT(personas.apellido,' ',personas.nombre) AS apellidoNombreAlum,
                                                                    planillas.tipoNota, planillas.notaNumerica, planillas.notaAlfabetica
                                                                    FROM alumno
                                                                    INNER JOIN personas ON alumno.dni = personas.dni
                                                                    LEFT JOIN planillas ON alumno.dni = planillas.dni
                                                                    WHERE alumno.idCurso = '$idCurso'
                                                                    ORDER BY apellidoNombreAlum ASC";
                                                    $resultadoAlumnos = mysqli_query($Con,$queryAlumnos) or die("ERROR: falla en la consulta de alumnos");
                                                    
                                                    $matrizAlumno = [];
                                                    $dniAnterior = NULL;
                                                    while($rowAlumno = mysqli_fetch_array($resultadoAlumnos)){
                                                        //$matrizAlumno['dni'] = $rowAlumno['dni'];
                                                        if(!isset($$dniAnterior)){
                                                            $dniAnterior = $rowAlumno['dni']; 
                                                            $matrizAlumno[$dniAnterior]['apellidoNombre'] = $rowAlumno['apellidoNombreAlum'];
                                                        }

                                                        $tipoNota = $rowAlumno['tipoNota'];
                                                        if($rowAlumno['dni'] = $dniAnterior){
                                                            $matrizAlumno[$dniAnterior][$rowAlumno['idMateria']][$tipoNota]['cuantitativa'] = $rowAlumno['notaAlfabetica'];
                                                            $matrizAlumno[$dniAnterior][$rowAlumno['idMateria']][$tipoNota]['numerica'] = $rowAlumno['notaNumerica'];
                                                        }
                                                        else{
                                                            $dniAnterior = $rowAlumno['dni'];
                                                            $matrizAlumno[$dniAnterior]['apellidoNombre'] = $rowAlumno['apellidoNombreAlum'];
                                                            $matrizAlumno[$dniAnterior][$rowAlumno['idMateria']][$tipoNota]['cuantitativa'] = $rowAlumno['notaAlfabetica'];
                                                            $matrizAlumno[$dniAnterior][$rowAlumno['idMateria']][$tipoNota]['numerica'] = $rowAlumno['notaNumerica'];
                                                        }
                                                    }

                                                    $queryPeticiones = "SELECT id, estado, idMateria FROM `solicituddirectivo`
                                                                        WHERE estado = 1 and tipoSolicitud = 1 and idMateria = '$idMateria' 
                                                                        ORDER BY idMateria ASC";
                                                    $resultadoPeticion = mysqli_query($Con,$queryPeticiones) or die("ERROR: falla en la consulta de las las peticiones");

                                                    $estadoPeticion = 0;

                                                    while($rowPeticiones = mysqli_fetch_array($resultadoPeticion)){
                                                        $idPeticion = $rowPeticiones['id'];
                                                        $estadoPeticion = $rowPeticiones['estado'];
                                                        $materiaPeticion = $rowPeticiones['idMateria'];
                                                    }
                                                    
                                                    foreach($matrizAlumno as $dni => $datosAlumno){
                                                        echo "<tr>";
                                                        echo "<td>" .$datosAlumno['apellidoNombre']."</td>";
                                                        for($tipoNota = 1; $tipoNota <= 8; $tipoNota++) { // crea un input para cada nota
                                                            if(isset($datosAlumno[$idMateria][$tipoNota])) {
                                                                $nota = $datosAlumno[$idMateria][$tipoNota];
                                                                //echo $estadoPeticion;
                                                                if($estadoPeticion == 1){ // si el profesor realizo una petición para cambiar la nota se muestran las notas pero no podra modificarlo hasta que el directivo acepte la petición
                                                                    if(isset($_SESSION['cambioNota'])){
                                                                        $_SESSION['cambioNota'] = [];
                                                                    }
                                                                    $_SESSION['cambioNota'][$materiaPeticion]['idPeticion'] = $idPeticion;
                                                                    $_SESSION['cambioNota'][$materiaPeticion]['estado'] = $estadoPeticion;
                                                                    echo "<td><input type='number' text-align='center' name='notas[".$idMateria."][".$dni."][".$tipoNota."]' class='styled-input' placeholder='".$nota['numerica']."|".$nota['cuantitativa']."' max=10 min=1 required></td>";
                                                                }
                                                                elseif($estadoPeticion == 0){
                                                                    echo "<td><input type='text' value='".$nota['numerica']." | ".$nota['cuantitativa']."' class='styled-input' readonly></td>";
                                                                }
                                                                else{
                                                                    echo "<td><input type='number' name='notas[".$idMateria."][".$dni."][".$tipoNota."]' class='styled-input' max=10 min=1></td>";
                                                                }
                                                            }
                                                            else{
                                                                    echo "<td><input type='number' name='notas[".$idMateria."][".$dni."][".$tipoNota."]' class='styled-input' max=10 min=1></td>";
                                                            }
                                                        }
                                                        echo "</tr>";
                                                    } ?>
                                            </tbody>
                                        </table>
                                        <button type="submit" name="envia" value="guardaNota" class="btn btn-primary" >Guardar Notas</button>
                                        <button type="submit" name="envia" value="cambiarNota" class="btn btn-primary">Petición: Cambiar notas</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</div>

<?php
        include('../../footer.php');
    }
    else{
        header('Location: ../../login/index.php');
        exit();
    }
?>



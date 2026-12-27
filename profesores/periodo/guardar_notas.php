<?php
    include("../../Conexion.php"); //la estoy llamando de la carpeta raiz
    $Con = conectar_bd();
    mysqli_begin_transaction($Con);
    
    //var_dump($_POST['notas']);
    $a=0;
    $accion = $_POST['envia'];
    if(isset($_POST['envia'])){
        foreach($_POST['notas'] as $idMateria => $datosCurso){
            //echo $idMateria.') <';
            $a++;
            if($accion === 'guardaNota'){
                foreach($datosCurso as $dniAlumno => $datoNota){
                    //echo $dniAlumno.'> ';
                    foreach($datoNota as $tipoNota => $nota){
                        if(!!$datoNota[$tipoNota]){
                            $notaNumerica = floatval($datoNota[$tipoNota]);
                            if(($notaNumerica <= 10) && ($notaNumerica >= 7)){$notaCuantitativa = 'TEA';}
                            elseif(($notaNumerica <= 6) && ($notaNumerica >= 4)){$notaCuantitativa = 'TEP';}
                            elseif(($notaNumerica <= 3) && ($notaNumerica >= 1)){$notaCuantitativa = 'TED';}
                            
                            if((isset($_SESSION['cambioNota'])) && (isset($_SESSION['cambioNota'][$idMateria]))){
                                if($_SESSION['cambioNota'][$idMateria]['estado'] == 1){ // si el profesor actualizo la nota se tiene que actualizar los datos
                                    print_r($_SESSION['cambioNota']);
                                    try{
                                        $updatePlanilla = $Con -> prepare("UPDATE planillas SET notaNumerica = ?, notaAlfabetica = ?, fechaNota = CURRENT_DATE
                                                                            WHERE dni = ? and idMateria = ? and tipoNota = ?");
                                        $updatePlanilla -> bind_param('dsiii',$notaNumerica, $notaCuantitativa, $dniAlumno, $idMateria, $tipoNota);
                                        $updatePlanilla -> execute(); // ejecuta la consulta en la bd planilla

                                        $idPeticion = $_SESSION['cambioNota'][$idMateria]['idPeticion'];
                                        $estado = 2; // el "2" representa que la petición fue ejecutada
                                        $updateSolicitud = $Con -> prepare("UPDATE solicitudirectivo SET estado = ?, fechaResolucion = CURRENT_DATE
                                                                            WHERE id = ?");
                                        $updateSolicitud -> bind_param('ii', $estado, $idPeticion);
                                        $updateSolicitud -> execute(); // ejecuta la consulta en la bd solicitudesDirectivo
                
                                        mysqli_commit($Con);// Confirmar la transacción
                                        //--------------
                                        $_SESSION['message']='La actualización fue exitosa';
                                        $_SESSION['type']='success';
                                        //header("Location: cierre_periodo.php");
                                        //exit();
                                    } catch (mysqli_sql_exception $exception) {// Si ocurre un error, deshacer la transacción
                                        mysqli_rollback($Con);
                                        echo "Error de Consulta: " . $exception->getMessage();// Manejar el error
                                    }
                                }
                            }
                            else{
                                try{
                                    $insertPlanilla = $Con -> prepare("INSERT INTO planillas (idMateria, dni, tipoNota, notaNumerica, notaAlfabetica, fechaNota)
                                                                    VALUES (?,?,?,?,?, CURRENT_DATE)");
                                    $insertPlanilla -> bind_param('iiids',$idMateria, $dniAlumno, $tipoNota, $notaNumerica, $notaCuantitativa);
                                    $insertPlanilla -> execute(); // ejecuta la consulta
            
                                    mysqli_commit($Con);// Confirmar la transacción
                                    //--------------
                                    $_SESSION['message']='La carga fue exitosa';
                                    $_SESSION['type']='success';
                                    header("Location: cierre_periodo.php");
                                    exit();
                                } catch (mysqli_sql_exception $exception) {// Si ocurre un error, deshacer la transacción
                                    mysqli_rollback($Con);
                                    echo "Error de Consulta: " . $exception->getMessage();// Manejar el error
                                }
                                $insertPlanilla -> close();
                                $Con -> close();
                            }
                        }
                        // realizo el coso para que mande los datos
                    }
                    echo '<br>';
                }
            }

            if($accion === 'cambiarNota'){
                echo 'a';
                try{
                    $tipoSolicitud = 1;
                    $estado = 0; // el "0" representa una nueva petición
                    $contenido = 'El profesor con DNI '.$_SESSION['dniProfesor'].' que dicta la materia  N°'.$idMateria.' pide permiso para cambiar la nota de los alumnos que cursan esta materia.';
                    $insertSolicitud = $Con -> prepare("INSERT INTO solicitudirectivo (dni, idMateria, tipoSolicitud, contenido, estado, fechaSolicitud)
                                                VALUES (?,?,?,?,?, CURRENT_DATE)");
                    $insertSolicitud -> bind_param('iiisi', $_SESSION['dniProfesor'], $idMateria, $tipoSolicitud, $contenido, $estado);
                    $insertSolicitud -> execute();

                    mysqli_commit($Con);
                    //header("Location: cierre_periodo.php");
                    //exit();
                } catch (mysqli_sql_exception $exception) {// Si ocurre un error, deshacer la transacción
                    mysqli_rollback($Con);
                    echo "Error de Consulta: " . $exception->getMessage();// Manejar el error
                }
            }
        }
        
        if(isset($insertSolicitud)){
            $insertSolicitud -> close();
        }

        if(isset($updatePlanilla)){
            $updatePlanilla -> close();
            $updateSolicitud -> close();
        }
        $Con -> close();
    }
?>
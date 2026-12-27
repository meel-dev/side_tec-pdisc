<?php
    
    session_start(); //Inicia la SESION.
    require('./utilidades.php'); //Incluye el archivo que contiene las variables de conexion a la BD.
    $cookiemgr = new cookies;

    if(isset($_POST['USERNAME']) && isset($_POST['PASSWORD'])){
        print_r($_POST);
        echo "<br><br>";
        $consulta_datosSesion =
        $conexion -> prepare("SELECT personas.dni,personas.password,perfil.cargos FROM personas, perfil WHERE personas.dni = ? AND personas.dni = perfil.dni");
        $consulta_datosSesion -> bind_param("i", $InputUsername);
        $InputUsername = $_POST['USERNAME'];
        $InputPassword = $_POST['PASSWORD'];
        $consulta_datosSesion -> execute();
        $resultadoConsulta_datosSesion = $consulta_datosSesion -> get_result();
        if($resultadoConsulta_datosSesion -> num_rows > 0){
            $datosSesion = $resultadoConsulta_datosSesion -> fetch_assoc();
            $resultadoConsulta_datosSesion -> free_result();
            $consulta_datosSesion -> close();
            $HashedQueryPwd = $datosSesion['password'];
            if(password_verify($InputPassword, $HashedQueryPwd)){
                $_SESSION['SESION']['USERNAME'] = $datosSesion['dni'];
                $_SESSION['SESION']['PASSWORD'] = $datosSesion['password'];
                 //Permisos
                $strCargos = $datosSesion['cargos'];
                $arrayString = str_split($strCargos);
                foreach($arrayString as $caracter){
                    if($caracter === ';' && !isset($_SESSION['EXTRA']['MULTICARGO'])){
                        $_SESSION['EXTRA']['MULTICARGO'] = TRUE;
                        break;
                    }
                    $nCargo = $caracter;
                }
                if(!isset($_SESSION['EXTRA']['MULTICARGO'])){
                    // SI LA VARIABLE DE SESSION 'MULTICARGO' NO ESTA INICIALIZADA,
                    // INSERTARLE EL VALOR QUE VENGA DEL QUERY
                    $_SESSION['SESION']['CARGO_ACTUAL'] = intval($nCargo);
                }
                else{
                    foreach($arrayString as $var){
                        if(intval($var) > 0){
                            if(!isset($_SESSION['EXTRA']['CARGO1'])){
                                // SI LA VARIABLE DE SESSION 'CARGO1' NO ESTA INICIALIZADA,
                                // INSERTARLE EL VALOR QUE VENGA DEL QUERY
                                $_SESSION['EXTRA']['CARGO1'] = intval($var);
                            }
                            elseif(isset($_SESSION['EXTRA']['CARGO1']) && !isset($_SESSION['EXTRA']['CARGO2'])){
                                // SI LA VARIABLE DE SESSION 'CARGO2' NO ESTA INICIALIZADA,
                                // INSERTARLE EL SEGUNDO VALOR QUE VENGA DEL QUERY
                                $_SESSION['EXTRA']['CARGO2'] = intval($var);
                            }
                        }
                    }
                }
                if(isset($_SESSION['EXTRA']['MULTICARGO'])){
                    $_SESSION['SESION']['CARGO_ACTUAL'] = max($_SESSION['EXTRA']['CARGO1'],$_SESSION['EXTRA']['CARGO2']);
                }
                $_SESSION['EXTRA']['Logueado'] = TRUE;
                echo 'Log Exitoso';
                header("Location: ./datos_adicionales.php");
                exit();
            }
            else{
                echo 'Log Fallido';
                $cookiemgr -> nuevaCookie("Usuario y/o contraseña incorrectos!","ErrorMsg",300,"/");
                $cookiemgr -> nuevaCookie('Y',"SendError",60,"/");
                if(isset($_SESSION['CountLogError'])){
                    $_SESSION['CountLogError'] += 1;
                }
                else{
                    $_SESSION['CountLogError'] = 1;
                }
                if($_SESSION['CountLogError']>5){
                    $cookiemgr -> nuevaCookie("Demasiados intentos! Vuelva mas tarde.","ErrorMsg",300,"/");
                }
                header("Location: ../login.php");
                exit();
            }
        }
        else{
            echo 'Log Fallido';
            $cookiemgr -> nuevaCookie("Usuario y/o contraseña incorrectos!","ErrorMsg",300,"/");
            $cookiemgr -> nuevaCookie('Y',"SendError",60,"/");
            if(isset($_SESSION['CountLogError'])){
                $_SESSION['CountLogError'] += 1;
            }
            else{
                $_SESSION['CountLogError'] = 1;
            }
            if($_SESSION['CountLogError']>5){
                $cookiemgr -> nuevaCookie("Demasiados intentos! Vuelva mas tarde.","ErrorMsg",300,"/");
            }
            header("Location: ../login.php");
            exit();
        }
    }
    else{
        $cookiemgr -> nuevaCookie('Y',"SendError",60,"/");
        $cookiemgr -> nuevaCookie("El usuario y/o contraseña no pueden estar vacios.","ErrorMsg",300,"/");
        header("Location: ../login.php");
        exit();
    }
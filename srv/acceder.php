<?php
    
    session_start(); //Inicia la SESION.
    require('./utilidades.php'); //Incluye el archivo que contiene las variables de conexion a la BD.
    $cookiemgr = new cookies;

    if(isset($_POST['USERNAME']) && isset($_POST['PASSWORD'])){  // Verifica si se enviaron las variables USERNAME y PASSWORD a través del formulario POST.
        // Prepara una consulta SQL para obtener los datos del usuario (dni, password y cargos) en función del dni (que es el USERNAME)
        $consulta_datosSesion = 
            $conexion -> prepare("SELECT personas.dni,personas.password,perfil.cargos FROM personas, perfil
            WHERE personas.dni = ? AND personas.dni = perfil.dni");
        $consulta_datosSesion -> bind_param("i", $InputUsername);  // Vincula el parámetro de la consulta al valor de $InputUsername (dni del usuario).
        
        $InputUsername = $_POST['USERNAME'];  // Asigna el valor del USERNAME enviado en el formulario a la variable $InputUsername.
        $InputPassword = $_POST['PASSWORD'];  // Asigna el valor del PASSWORD enviado en el formulario a la variable $InputPassword.
        
        $consulta_datosSesion -> execute();  // Ejecuta la consulta SQL preparada.
        $resultadoConsulta_datosSesion = $consulta_datosSesion -> get_result();  // Obtiene el resultado de la consulta.
        
        if($resultadoConsulta_datosSesion -> num_rows > 0){  // Si la consulta devuelve algún registro (el usuario existe en la base de datos).
            $datosSesion = $resultadoConsulta_datosSesion -> fetch_assoc();  // Obtiene los datos del usuario en forma de arreglo asociativo.
            $resultadoConsulta_datosSesion -> free_result();  // Libera el resultado de la consulta.
            $consulta_datosSesion -> close();  // Cierra la consulta preparada.
    
            $HashedQueryPwd = $datosSesion['password'];  // Obtiene la contraseña encriptada almacenada en la base de datos.
            
            if(password_verify($InputPassword, $HashedQueryPwd)){  // Verifica si la contraseña ingresada por el usuario es correcta (compara la contraseña ingresada con la encriptada en la base de datos).
                $_SESSION['SESION']['USERNAME'] = $datosSesion['dni'];  // Almacena el dni del usuario en la sesión.
                $_SESSION['SESION']['PASSWORD'] = $datosSesion['password'];  // Almacena la contraseña en la sesión.
    
                // Asigna los permisos del usuario basados en su cargo.
                $strCargos = $datosSesion['cargos'];  // Obtiene los cargos (roles) del usuario desde la base de datos.
                $arrayString = str_split($strCargos);  // Convierte los cargos en un arreglo de caracteres (suponiendo que están separados por puntos y coma).
                
                foreach($arrayString as $caracter){  // Recorre cada caracter de los cargos.
                    if($caracter === ';' && !isset($_SESSION['EXTRA']['MULTICARGO'])){  // Si encuentra un punto y coma y no se ha definido la variable 'MULTICARGO'.
                        $_SESSION['EXTRA']['MULTICARGO'] = TRUE;  // Establece que el usuario tiene múltiples cargos.
                        break;  // Termina el bucle.
                    }
                    $nCargo = $caracter;  // Asigna el valor del cargo actual.
                }
    
                if(!isset($_SESSION['EXTRA']['MULTICARGO'])){  // Si no se ha definido 'MULTICARGO', asigna el primer cargo como cargo actual.
                    $_SESSION['SESION']['CARGO_ACTUAL'] = intval($nCargo);  // Convierte el cargo a un entero y lo asigna a la sesión.
                }
                else{  // Si el usuario tiene múltiples cargos.
                    foreach($arrayString as $var){  // Recorre cada cargo.
                        if(intval($var) > 0){  // Si el cargo es un valor numérico mayor que 0.
                            if(!isset($_SESSION['EXTRA']['CARGO1'])){  // Si 'CARGO1' no está definido en la sesión, lo asigna.
                                $_SESSION['EXTRA']['CARGO1'] = intval($var);
                            }
                            elseif(isset($_SESSION['EXTRA']['CARGO1']) && !isset($_SESSION['EXTRA']['CARGO2'])){  // Si 'CARGO1' ya está definido pero no 'CARGO2', asigna el segundo cargo.
                                $_SESSION['EXTRA']['CARGO2'] = intval($var);
                            }
                        }
                    }
                }
    
                if(isset($_SESSION['EXTRA']['MULTICARGO'])){  // Si se detectaron múltiples cargos, asigna el cargo máximo.
                    $_SESSION['SESION']['CARGO_ACTUAL'] = max($_SESSION['EXTRA']['CARGO1'], $_SESSION['EXTRA']['CARGO2']);
                }
                
                $_SESSION['EXTRA']['Logueado'] = TRUE;  // Marca al usuario como logueado en la sesión.
                echo 'Log Exitoso';  // Muestra un mensaje de éxito (esto podría ser eliminado en producción).
                header("Location: ./datos_adicionales.php");  // Redirige al usuario a la página de datos adicionales.
                exit();  // Detiene la ejecución del script.
            }
            else{  // Si la contraseña es incorrecta.
                // Maneja el fallo de login: muestra un mensaje de error y establece cookies de error.
                $cookiemgr -> nuevaCookie("Usuario y/o contraseña incorrectos!", "ErrorMsg", 300, "/");
                $cookiemgr -> nuevaCookie('Y', "SendError", 60, "/");
                
                // Incrementa el contador de intentos fallidos.
                if(isset($_SESSION['CountLogError'])){
                    $_SESSION['CountLogError'] += 1;
                }
                else{
                    $_SESSION['CountLogError'] = 1;
                }
    
                if($_SESSION['CountLogError'] > 5){  // Si hay más de 5 intentos fallidos, muestra un mensaje de bloqueo temporal.
                    $cookiemgr -> nuevaCookie("Demasiados intentos! Vuelva mas tarde.", "ErrorMsg", 300, "/");
                }
                header("Location: ../login.php");  // Redirige de nuevo a la página de login.
                exit();  // Detiene la ejecución del script.
            }
        }
        else{  // Si no se encuentra el usuario en la base de datos.
            echo 'Log Fallido';  // Muestra un mensaje de error (esto podría ser eliminado en producción).
            $cookiemgr -> nuevaCookie("Usuario y/o contraseña incorrectos!", "ErrorMsg", 300, "/");  // Establece una cookie de error.
            $cookiemgr -> nuevaCookie('Y', "SendError", 60, "/");
            
            if(isset($_SESSION['CountLogError'])){
                $_SESSION['CountLogError'] += 1;
            }
            else{
                $_SESSION['CountLogError'] = 1;
            }
    
            if($_SESSION['CountLogError'] > 5){  // Si hay más de 5 intentos fallidos, muestra un mensaje de bloqueo temporal.
                $cookiemgr -> nuevaCookie("Demasiados intentos! Vuelva mas tarde.", "ErrorMsg", 300, "/");
            }
    
            header("Location: ../login.php");  // Redirige a la página de login.
            exit();  // Detiene la ejecución del script.
        }
    }
    else{  // Si no se envían las variables USERNAME o PASSWORD.
        // Establece cookies de error indicando que los campos son requeridos y redirige al login.
        $cookiemgr -> nuevaCookie('Y', "SendError", 60, "/");
        $cookiemgr -> nuevaCookie("El usuario y/o contraseña no pueden estar vacios.", "ErrorMsg", 300, "/");
        header("Location: ../login.php");  // Redirige al login.
        exit();  // Detiene la ejecución del script.
    }
    
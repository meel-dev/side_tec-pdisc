<?php
    session_start();
    require("./srv/utilidades.php");
    $cookiemgr = new cookies;
    if(isset($_COOKIE['SendError'])){
        $AlertMsg = $_COOKIE['ErrorMsg'];
        echo "<script>alert('$AlertMsg');</script>";
        $cookiemgr -> elimCookie("","ErrorMsg",300,'/');
        $cookiemgr -> nuevaCookie('',"SendError",60,"/");
    }
?>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta lang="es">
        <meta dir="ltr">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="ie=edge">
        <meta http-equiv="X-UA-Compatible" content="IE=7">
        <title>SIDE E.E.S.T N°2 | Inicio</title>
        <link rel="shortcut icon" href="./images/favicon.ico" type="image/x-icon">
        <link rel="stylesheet" href="./css/login-style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css">
        <script src="./js/scripts.js"></script>
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    </head>
    <body>
        <div class="wrapper">
            <div class="iconito">
                <img src="./images/ui/escudo.png" alt="Logo Escuela">
            </div>
            <!-- Formulario de inicio de sesion-->
            <div class="form-wrapper sign-in">
                <form action="./srv/acceder.php" method="POST">
                    <h2>Iniciar sesion</h2>
                    <div class="input-group">
                        <input type="text" name="USERNAME" required>
                        <label>DNI</label>
                    </div>

                    <div class="input-group">
                        <input id="contrasena" type="password" name="PASSWORD" required>
                        <label>Contraseña</label>
                    </div>

                    <div class="input-group-append">
                        <button id="show_password_login" class="btnMostrarContra" type="button" onclick="mostrarPwd()">
                        <span class="fa fa-eye-slash icon"></span>
                        </button>
                    </div>
                    <button type="submit">Acceder</button>
                </form>
        </div>
    </body>
</html>
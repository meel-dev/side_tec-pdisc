<?php
    session_start(); 

    require_once('utilidades.php');
    $a = array_key_last(explode('/',__DIR__));
    if($a == "SIDE-Tec2"){
        $ruta = './';
    }
    else{
        $ruta = '../';
    }
    $cookiemgr = new cookies;
    if(!isset($_SESSION)){
        session_start(); //Inicia la SESION.
    }
    if(!isset($cargoRequerido)){ 
        $cargoRequerido = "NONE";
    }
    $req1 = !(isset($_SESSION['SESION']['USERNAME']) || isset($_POST['USERNAME']));
    //var_dump($req1); echo"<br>";
    $req2 = !(isset($_SESSION['SESION']['PASSWORD']) || isset($_POST['PASSWORD']));
    //var_dump($req2); echo"<br>";
    $req3 = !isset($_SESSION['SESION']['CARGO_ACTUAL']);
    //var_dump($req3); echo"<br>";
    $req4 = FALSE;
    if(!$req3 && $cargoRequerido != "NONE"){
        if(($_SESSION['SESION']['CARGO_ACTUAL']!=$cargoRequerido)){
            $req4 = TRUE;
        }
    }
    if(($req1 || $req2 || $req3)){
        $cookiemgr -> nuevaCookie("Acceso denegado!","ErrorMsg",300,'/');
        $cookiemgr -> nuevaCookie('Y',"SendError",60,"/");
        header('Location: '.$ruta.'login.php');
        exit();
    }
    else if($req4){
        $cookiemgr -> nuevaCookie("Acceso denegado!\nContacte al administrador del sitio si cree que esto es un error.","ErrorMsg",300,'/');
        $cookiemgr -> nuevaCookie('Y',"SendError",60,"/");
        header('Location: '.$ruta.'index.php');
        exit();
    }
    // var_dump($req4); echo"<br>";
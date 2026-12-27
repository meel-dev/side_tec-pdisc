<?php
    require('session_check.php');
    if(isset($_SESSION['EXTRA']['MULTICARGO'])){
        if($_SESSION['SESION']['CARGO_ACTUAL'] == $_SESSION['EXTRA']['CARGO1']){
            $_SESSION['SESION']['CARGO_ACTUAL'] =  $_SESSION['EXTRA']['CARGO2'];
        }
        elseif($_SESSION['SESION']['CARGO_ACTUAL'] == $_SESSION['EXTRA']['CARGO2']){
            $_SESSION['SESION']['CARGO_ACTUAL'] =  $_SESSION['EXTRA']['CARGO1'];
        }
    }

    header('Location: ../index.php');
    exit();
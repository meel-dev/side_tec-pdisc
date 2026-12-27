<?php
    require('session_check.php');
    //VALIDACION DE CORREO
    $dominiosPermitidos = ['abc.gob.ar','gmail.com','yahoo.com','hotmail.com','outlook.com'];
    if(isset($_POST['confCorreo'])){
        
    }
    if(isset($_POST['confCorreoABC']) && !is_null($_POST['confCorreoABC']) ){
        require('utilidades.php');
        $dominiosPermitidos = ['abc.gob.ar'];
        if(filter_var($_POST['confCorreo'], FILTER_VALIDATE_EMAIL)){
            // Separate string by @ characters (there should be only one)
            $partesCorreo = explode('@', $_POST['confCorreo']);
        
            // Remove and return the last part, which should be the domain
            $dominioCorreo = array_pop($partesCorreo);
        
            // Check if the domain is in our list
            if(in_array($dominioCorreo, $allowed) && $_SESSION['EXTRA']['esCorreoABC'] === TRUE){
                //echo $domain;
                //echo '<br>';
                //echo $_POST['confCorreo'];
                $consulta_insertarCorreo = 
                "UPDATE infoContacto SET `correoABC` = '$_POST[confCorreo]' WHERE `dni` = '$_SESSION[USERNAME]'";
            }
            else{
                $consulta_insertarCorreo = 
                "UPDATE infoContacto SET `correo` = '$_POST[confCorreo]' WHERE `dni` = '$_SESSION[USERNAME]'";
            }
            $resultadoConsulta_insertarCorreo = mysqli_query($Conexion, $consulta_insertarCorreo);
            $subidaCorreo = TRUE;
        }
        else{
            $subidaCorreo = FALSE;
            //$Err = 'No se pudo validar tu correo';
        }
    }
    else{
        $subidaCorreo = FALSE;
        if(isset($_POST['CORREO_DEF'])){
            if($_POST['CORREO_DEF']=="CORREO_PER"){
                $_SESSION['ADICIONALES']['CORREO_DEF'] = $_SESSION['EXTRA']['CORREO_PER'];
            }
            else if($_POST['CORREO_DEF']=="CORREO_ABC"){
                $_SESSION['ADICIONALES']['CORREO_DEF'] = $_SESSION['EXTRA']['CORREO_ABC'];
            }        
        }
    }

    //FOTOS
    /*
    if (!empty($_FILES)) {
            // Obtiene los nombres de las columnas del primer archivo subido
            $columnas = array_keys($_FILES['fotoPerfil']); // 'archivo' es el nombre del input del archivo
            print_r($columnas);
        }
        echo('<br>');
        $B = implode('/  ',$_FILES['fotoPerfil']);
        echo($B);
        echo($_FILES["fotoPerfil"]["error"]);
    /*
    */
    if(!$_FILES['fotoPerfil']['error']>0){
        $root = $_SERVER['DOCUMENT_ROOT'];
        $target_dir = $root."/SIDE-Tec2/images/user_profiles/";
        $target_file = $target_dir.$_SESSION['SESION']['USERNAME']."_128px.webp";
        $uploadOk = 1;
        $imageFileType = strtolower(pathinfo($_FILES['fotoPerfil']['name'], PATHINFO_EXTENSION));

        // Check if image file is a actual image or fake image
        if(isset($_POST)) {
        $check = getimagesize($_FILES['fotoPerfil']['tmp_name']);
        if($check !== false) {
            echo "El archivo es una imagen.<br>";
            echo "Tipo REAL de archivo: ".$check["mime"];
            echo "<br>";
            $uploadOk = 1;
        } else {
            echo "El archivo no es una imagen.<br><br>";
            $uploadOk = 0;
        }
        }

        if($imageFileType != $check['mime']){
            switch ($check['mime']) {
                case 'image/jpg':
                case 'image/jpeg':
                    $source_image = imagecreatefromjpeg($_FILES['fotoPerfil']['tmp_name']);
                    break;
                case 'image/png':
                    $source_image = imagecreatefrompng($_FILES['fotoPerfil']['tmp_name']);
                    break;
                case 'image/webp':
                    $source_image = imagecreatefromwebp($_FILES['fotoPerfil']['tmp_name']);
                    break;
                case 'image/avif':
                    $source_image = imagecreatefromwebp($_FILES['fotoPerfil']['tmp_name']);
                    break;
                default:
                echo "Solo se permiten archivos del tipo JPG, JPEG, PNG, WEBP o AVIF";
                $uploadOk = 0;
                break;
            }
        }
        else{
            switch ($imageFileType) {
                case 'jpg':
                case 'jpeg':
                    $source_image = imagecreatefromjpeg($_FILES['fotoPerfil']['tmp_name']);
                    break;
                case 'png':
                    $source_image = imagecreatefrompng($_FILES['fotoPerfil']['tmp_name']);
                    break;
                case 'webp':
                    $source_image = imagecreatefromwebp($_FILES['fotoPerfil']['tmp_name']);
                    break;
                case 'avif':
                    $source_image = imagecreatefromwebp($_FILES['fotoPerfil']['tmp_name']);
                    break;
                default:
                echo "Solo se permiten archivos del tipo JPG, JPEG, PNG, WEBP o AVIF";
                $uploadOk = 0;
                break;
            }
        }

        $max_width = 128;
        $max_height = 128;
        // Obtener las dimensiones originales
        $original_width = imagesx($source_image);
        $original_height = imagesy($source_image);

        // Calcular las nuevas dimensiones manteniendo la relación de aspecto
        $aspect_ratio = $original_width / $original_height;

        if ($original_width > $max_width || $original_height > $max_height) {
            if ($original_width > $original_height) {
                $new_width = $max_width;
                $new_height = $max_width / $aspect_ratio;
            } else {
                $new_height = $max_height;
                $new_width = $max_height * $aspect_ratio;
            }
        } else {
            // Si la imagen es más pequeña que las dimensiones máximas, no la redimensionamos
            $new_width = $original_width;
            $new_height = $original_height;
        }

        // Crear una nueva imagen redimensionada con las dimensiones calculadas
        $resized_image = imagecreatetruecolor($new_width, $new_height);
        imagecopyresampled($resized_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $original_width, $original_height);

        // Convertir y guardar la imagen como WebP
        if (imagewebp($resized_image, $target_file)) {
            echo "La imagen ha sido redimensionada y convertida exitosamente a WebP.";
        } else {
            echo "Error al guardar la imagen WebP.";
        }

        // Liberar memoria
        imagedestroy($source_image);
        imagedestroy($resized_image);

        // Check if $uploadOk is set to 0 by an error
        if ($uploadOk == 0) {
        echo "No se subio la imagen.";
        // if everything is ok, try to upload file
        } else {
        if (move_uploaded_file($_FILES['fotoPerfil']['tmp_name'], $target_file)) {
            //echo "The file ". htmlspecialchars( basename( $_FILES['fotoPerfil']['name'])). " has been uploaded.";
        } else {
            echo "No se subio la imagen.";
        }
        }
    }
    /**/
    if($subidaCorreo === TRUE){
        header('Location: adicionales.php');
        exit();
    }
    else{
        header('Location: ../perfil.php');
        exit();
    }
<?php
	include("../Conexion.php");
    include("../header.php");

    $con = conectar_bd();
    $query="SELECT profesores.CUIL, profesores.nombre, profesores.apellido,DP_profesores.correo_ABC, DP_profesores.situacion_Revista,DP_profesores.toma_Posesion,profesor_titulo.nombreT,DP_profesores.baja,DP_profesores.obs_Baja	FROM profesores,DP_profesores,profesor_titulo WHERE profesores.CUIL=DP_profesores.CUIL_PROF AND profesores.CUIL='$_GET[cuil]'";
    $resultado=mysqli_query($con,$query) or die ("error de consulta");//guarda todos los datos
 
	$baja=$_POST["baja"];

	if($baja==1){
		$query="UPDATE DP_profesores set 
		baja=1, 
		obs_Baja='$_POST[obser]' 
		WHERE CUIL_PROF='$_POST[cuil]'";
		$resultado=mysqli_query($con,$query) or die ("error de consulta");
			
		// Vuelve a la misma página para mostrar el contenido consecuente
		$_SESSION['message']='La baja fue exitosa';
        $_SESSION['type']='success';
		header("Location: index.php");
		exit;
	}
	else{
		$query="UPDATE DP_profesores set 
		baja=0, 
		obs_Baja='$_POST[obser]' 
		WHERE CUIL_PROF='$_POST[cuil]'";
		$resultado=mysqli_query($con,$query) or die ("error de consulta");
		$_SESSION['message']='Usuario dado de alta';
        $_SESSION['type']='success';
		header("Location: index.php");
		exit;
	}
?>

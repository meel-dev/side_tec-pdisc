<?php
	include("conexion.php");
	session_start();    
	if (!isset($_SESSION['inicio_sesion'])){
		header("Location: login.php");
		exit();
	}
?>
<HTML>
	<HEAD>
		<TITLE> SISTEMA ESCUELA </TITLE>
		<Meta charset='UTF-8'/>
	</HEAD>
	<BODY>
		
		<h1>ESCUELA TECNICA 2</h1>  

	</BODY>
</HTML>
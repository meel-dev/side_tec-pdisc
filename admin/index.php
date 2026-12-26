<?php
    include("../conexion.php");
    session_start();
    if (!isset($_SESSION['inicio_sesion'])){
        header("Location: ../login.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Admin</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">
        <span>Panel de Administración</span>
        <a href="editar_perfil.php" class="profile-icon" title="Editar perfil">
            <img src="../perfil.png" alt="Perfil">
        </a>
    </div>

    <div class="form-container link-list">
        <h2>Gestión de Usuarios y Cursos</h2>
        <a href="carga.php">➕ Alta de Usuarios</a>
        <a href="baja.php">➖ Baja de Usuario</a>
        <a href="mod.php">✏️ Modificación de Usuarios</a>
        <a href="lista.php">📋 Lectura de Usuarios</a>
        <a href="cursos.php">🏫 Cargar Cursos</a>
        <a href="materias.php">📘 Cargar Materias</a>
        <a href="../cerrar_sesion.php">🔒 Cerrar sesión</a>
    </div>
</body>
</html>

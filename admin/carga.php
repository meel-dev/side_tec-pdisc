<?php
session_start();
include("../conexion.php");
$con = mysqli_connect($host,$user,$pwd,$bd) or die ("ERROR DE CONEXION");
$query = "SELECT * FROM `usuarios`";
$usuarios = mysqli_query($con, $query) or die("Error de consulta");
$errores = [];

if ($_SERVER['REQUEST_METHOD']=='POST'){
    $dni = trim($_POST['dni']);
    $contraseña = trim($_POST['contra']);
    $perfil = trim($_POST['perfil']);

    while ($fila = mysqli_fetch_array($usuarios)) {
        if ($fila['DNI'] == $dni) {
            $errores[] = "Error: Esta persona ya se encuentra cargada en la base de datos.";
            break;
        }
    }

    if (empty($errores)) {
        $con->begin_transaction();
        try {
            $stmt = $con->prepare("INSERT INTO `usuarios`(`DNI`, `Contrasena`, `Permiso`) VALUES (?,?,?)");
            $stmt->bind_param("iii", $dni, $contraseña, $perfil);
            $stmt->execute();

            $stmt = $con->prepare("INSERT INTO `datos_personales`(`DNI_user`) VALUES (?)");
            $stmt->bind_param("i", $dni);
            $stmt->execute();

            if ($perfil==2){
                $stmt = $con->prepare("INSERT INTO `profesor_materia_curso`(`id_profesor`) VALUES (?)");
                $stmt->bind_param("i", $dni);
                $stmt->execute();
            } elseif ($perfil==3){
                $stmt = $con->prepare("INSERT INTO `alumno_curso`(`id_alumno`) VALUES (?)");
                $stmt->bind_param("i", $dni);
                $stmt->execute();
            }

            $con->commit();
            $mensaje_exito = "✅ Usuario creado correctamente.";
        } catch (Exception $e) {
            $con->rollback();
            $errores[] = "Error en la creación del usuario: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Alta de Usuarios</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Alta de Usuarios</div>
    <div class="form-container">
        <?php if (!empty($errores)): ?>
            <div class="error-message">
                <?php foreach ($errores as $err): ?>
                    <p>⚠️ <?php echo htmlspecialchars($err); ?></p>
                <?php endforeach; ?>
            </div>
        <?php elseif (!empty($mensaje_exito)): ?>
            <div class="success-message">
                <?php echo $mensaje_exito; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="#">
            <label>DNI:</label>
            <input type="number" name="dni" required>

            <label>Contraseña:</label>
            <input type="password" name="contra" required>

            <label>Perfil/Cargo:</label>
            <select name="perfil" required>
                <option value="">Seleccionar</option>
                <option value="1">Administrador</option>
                <option value="2">Profesor</option>
                <option value="3">Alumno</option>
            </select>

            <input type="submit" value="Guardar">
        </form>
        <a href="index.php" class="back-button"><button>← Volver</button></a>
    </div>
</body>
</html>

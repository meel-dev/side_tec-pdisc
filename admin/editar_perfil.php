<?php
session_start();
require "../Conexion.php";
$con = mysqli_connect($host, $user, $pwd, $bd) or die("ERROR DE CONEXION");

$user_array = NULL;

// OBTENER TODOS LOS DATOS DEL USUARIO
$stmt = $con->prepare("
    SELECT usuarios.DNI,usuarios.Contrasena,usuarios.Permiso,
           datos_personales.Nombre,datos_personales.Apellido,
           datos_personales.Fecha_nacimiento,datos_personales.Localidad,
           datos_personales.Calle,datos_personales.Numero,datos_personales.Telefono
    FROM usuarios, datos_personales
    WHERE usuarios.DNI = datos_personales.DNI_user AND usuarios.DNI = ?
");
$stmt->bind_param("i", $_SESSION['usuario']);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    $user_array = $resultado->fetch_assoc();
}

// FORMULARIO ENVIADO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Actualizar datos personales y usuario
    $con->begin_transaction();
    try {
        $stmt = $con->prepare("UPDATE datos_personales SET Nombre = ?, Apellido = ?, Fecha_nacimiento = ?, Localidad = ?, Calle = ?, Numero = ?, Telefono = ? WHERE DNI_user = ?");
        $stmt->bind_param(
            "ssssssii",
            $_POST['nombre'],
            $_POST['apellido'],
            $_POST['fecha_nac'],
            $_POST['localidad'],
            $_POST['calle'],
            $_POST['numero'],
            $_POST['telefono'],
            $_POST['dni']
        );
        $stmt->execute();

        $stmt = $con->prepare("UPDATE usuarios SET Contrasena = ? WHERE DNI = ?");
        $stmt->bind_param("si", $_POST['contra'], $_POST['dni']);
        $stmt->execute();

        $con->commit();
        header("Location: index.php");
        exit();
    } catch (Exception $e) {
        $con->rollback();
        echo "Error en la modificación de usuario: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Editar perfil</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Panel de Perfil - Escuela</div>
    
    <div class="form-container">
        <?php if ($user_array) { ?>
            <form method="POST" action="#">
                <input type="hidden" name="dni" value="<?= $user_array['DNI'] ?>" required><br>
                Contraseña: <input type="password" name="contra" value="<?= $user_array['Contrasena'] ?>" required><br>
                Nombre: <input type="text" name="nombre" value="<?= $user_array['Nombre'] ?>" required><br>
                Apellido: <input type="text" name="apellido" value="<?= $user_array['Apellido'] ?>" required><br>
                Fecha de nacimiento: <input type="date" name="fecha_nac" value="<?= $user_array['Fecha_nacimiento'] ?>" required><br>
                Localidad: <input type="text" name="localidad" value="<?= $user_array['Localidad'] ?>" required><br>
                Calle: <input type="text" name="calle" value="<?= $user_array['Calle'] ?>" required><br>
                Número: <input type="number" name="numero" value="<?= $user_array['Numero'] ?>" required min="1"><br>
                Teléfono: <input type="number" name="telefono" value="<?= $user_array['Telefono'] ?>" required min="100000000"><br>

                <input type="submit" name="modificar" value="Editar">
                <a href="index.php" class="back-button"><button>← Volver</button></a>

            </form>
        <?php } ?>
    </div>
</body>
</html>
                            
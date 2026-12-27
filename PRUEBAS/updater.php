<?php
 /*
    SOLO USAR PARA ACTUALIZAR CONTRASEÑAS EN TEXTO PLANO
 */
require('utilidades2.php');
$HashP = password_hash($_POST['pwd'], PASSWORD_BCRYPT);
$DNI = $_POST['dni'];
$consulta =
$conexion -> prepare("UPDATE `personas` SET `password`= ? WHERE `dni`= ?");
$consulta -> bind_param('si',$HashP,$DNI);
$consulta -> execute();
?>
<form action="verifupdate.php" method="POST">
   <input type="text" name="dni" id="dni" value="<?php echo $_POST['dni'];?>" hidden>
   <input type="text" name="dnin" id="dni" value="<?php echo $_POST['dni'];?>" disabled><br>
   <input type="text" name="pwd" id="pwd" value="<?php echo $_POST['pwd'];?>" hidden>
   <input type="text" name="pwdn" id="pwd" value="<?php echo $_POST['pwd'];?>"disabled><br>
   <input type="submit" value="ok">
</form>
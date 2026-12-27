<?php include("../header.php"); 
include("../Conexion.php");

$con = conectar_bd();   
$query="SELECT profesores.CUIL, profesores.nombre, profesores.apellido,DP_profesores.correo_ABC, DP_profesores.situacion_Revista,DP_profesores.toma_Posesion,profesor_titulo.nombreT,DP_profesores.baja FROM profesores,DP_profesores,profesor_titulo WHERE profesores.CUIL=DP_profesores.CUIL_PROF";
$resultado=mysqli_query($con,$query) or die ("ERROR DE CONSULTA");
?>
<?php if (isset($_SESSION['message'])) { ?>
        <div class="alert alert-<?= $_SESSION['type']?> alert-dismissible fade show m-3" role="alert">
            <?= $_SESSION['message']?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button><br>
        </div>
    <?php unset($_SESSION['message']);
      unset($_SESSION['message_type']);
    } ?>
<div class="container-fluid row m-2">

  <table class="table my-3">
    <thead class="bg-info">
      <tr>
        <th scope="col">CUIL</th>
        <th scope="col">Nombre</th>
        <th scope="col">Apellido</th>
        <th scope="col">Correo ABC</th>
        <th scope="col">Sit. Revista</th>
        <th scope="col">Toma Posesion</th>
        <th scope="col">Titulo</th>
        <th scope="col">Baja</th>
      </tr>
    </thead>
    <?php if(isset($resultado)){?>
      <tbody><!--CUERPO-->
      <?php
      $cont=0;
      while ($row = mysqli_fetch_assoc($resultado)) {
      $cont=$cont+1;
      ?>
        <tr>
          <td> <?php echo $row['CUIL']  ;?></td>
          <td> <?php echo $row['nombre'];?></td>
          <td> <?php echo $row['apellido'];?></td>
          <td> <?php echo $row['correo_ABC'];?></td>
          <td> <?php echo $row['situacion_Revista']  ;?></td>
          <td> <?php echo $row['toma_Posesion'];?></td>
          <td> <?php echo $row['nombreT'];?></td>
          <td> <?php echo $row['baja']  ;?></td>
          <td>
            <a href="Mod.php? cuil=<?=$row['CUIL'];?>" class="btn btn-small btn-warning"><i class="fa-solid fa-user-pen"></i></a>
            <a href="Baja.php? cuil=<?=$row['CUIL'];?>" class="btn btn-small btn-danger"><i class="fa-solid fa-user-slash"></i></a>
            <a href="#" class="btn btn-small btn-success">Ver mas</a>
          </td>
        </tr>
      <?php
      }
      ?>
      </tbody>
    <?php }?>
    
  </table>

<div class="d-grid gap-2 col-6 mx-auto">
    <button class="btn btn-primary" type="button">
        <a href="frmAlta.php" class="text-white">Agregar</a>
    </button>
  </div>
</div>



<?php include("../footer.php"); ?>
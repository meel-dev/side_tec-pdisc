<?php
   include("../header.php");
   include("../Conexion.php");
   
   $con = conectar_bd();   
   $query="SELECT * FROM profesores";
   $resultado=mysqli_query($con,$query) or die ("ERROR DE CONSULTA");
?>
<div class="container d-flex flex-column align-items-center my-5">
  <h1>Lectura de Personas</h1>
  <div class="container my-5 w-75">
    <table class="table table-borderless table-hover">
      <thead><!--ENCABEZADO 1-->
         <tr class="border-bottom">
            <th>Cuil</th>
            <th>Nombre</th>
            <th>Apellido</th>
            <th>Telefono</th>
            <th>Calle</th>
            <th>Altura</th>
            <th>Localidad</th>
         </tr>
      </thead>
      <tbody><!--CUERPO-->
        <?php
        while ($row = mysqli_fetch_assoc($resultado)) {
        ?>
         <tr class="border-bottom">
            <td> <?php echo $row['CUIL']  ;?></td>
            <td> <?php echo $row['nombre'];?></td>
            <td> <?php echo $row['apellido'];?></td>
            <td> <?php echo $row['telefono'];?></td>
            <td> <?php echo $row['calle']  ;?></td>
            <td> <?php echo $row['altura'];?></td>
            <td> <?php echo $row['localidad'];?></td>
         </tr>
        <?php
        }
        ?>
      </tbody>
    </table>
  </div>

  <a href="index.php" class="btn btn-primary">Volver</a>
</div>
<?php include("../footer.php"); ?>
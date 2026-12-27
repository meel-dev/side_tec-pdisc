<?php 

    require_once('./srv/utilidades.php');
    include('header_alumno.php'); 
?>

<head>
    <link rel="stylesheet" href="styles.css">
    <title>Dashboard de Alumno</title>
</head>

<div class="container">
    
        <h2 class="text-center">Horario del Alumno</h2>
        <div class="table-responsive">
            <table class="table table-bordered table-hover text-center">
                <thead class="bg-primary text-white">
                    <tr>
                        <th>Hora</th>
                        <th>Lunes</th>
                        <th>Martes</th>
                        <th>Miércoles</th>
                        <th>Jueves</th>
                        <th>Viernes</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>08:00 - 09:00</td>
                        <td>Matemáticas</td>
                        <td>Literatura</td>
                        <td>Historia</td>
                        <td>Geografía</td>
                        <td>Física</td>
                    </tr>
                    <tr>
                        <td>09:00 - 10:00</td>
                        <td>Matemáticas</td>
                        <td>Literatura</td>
                        <td>Historia</td>
                        <td>Geografía</td>
                        <td>Física</td>
                    </tr>
                    <tr>
                        <td>10:00 - 11:00</td>
                        <td>Química</td>
                        <td>Inglés</td>
                        <td>Educación Física</td>
                        <td>Química</td>
                        <td>Matemáticas</td>
                    </tr>
                    <tr>
                        <td>11:00 - 12:00</td>
                        <td>Educación Física</td>
                        <td>Inglés</td>
                        <td>Educación Física</td>
                        <td>Química</td>
                        <td>Matemáticas</td>
                    </tr>
                    <tr>
                        <td>12:00 - 13:00</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                    </tr>
                </tbody>
            </table>
        </div>
            <!-- Reportes -->
    <div class="accordion accordion-flush" id="accordionReportes">

        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseThree" aria-expanded="false" aria-controls="flush-collapseThree">
                    Reportes
                </button>
            </h2>
            <div id="flush-collapseThree" class="accordion-collapse collapse" aria-labelledby="flush-headingThree" data-bs-parent="#accordionFlushExample">
                <div class="accordion-body">
                    <input type="text" name="" id="" value="Reporte" readonly class="input-styled  ">
                </div>
            </div>
        </div>
        </div>
        </div>

</div>

<?php include('footer.php'); ?>

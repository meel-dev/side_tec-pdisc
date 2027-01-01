<?php
    declare(strict_types=1);
    define('__ROOT__', dirname(dirname(__FILE__)));
    $raiz_side = __ROOT__ . '/';
    require_once($_SERVER['DOCUMENT_ROOT'].'/willywonka/ticket_dorado.php');
    $user = 'root'; $password = ''; $BD = 'side_tec';
    $conexion = new mysqli('localhost', $user, $password, $BD);
    if(mysqli_connect_errno()){
        $SQLerror = mysqli_connect_error();
        echo("Error de conexion a la base de datos: ".$SQLerror);
        exit();
    }
    //Asumamos que la tabla ejemplo tiene tres columnas: `columnaUno`, `columnTwo`, `col3`
    // $query =  $conexion -> prepare("SELECT * FROM ejemplo WHERE ID = ?");
    // $query -> bind_param("i",$VariableEjemploqueesEntero);
    // $query -> execute();
    // $resultado = $query -> get_result();
    // $array = $resultado -> fetch_assoc();
    // echo ("Esta es la columna uno del array":".$array['columnaUno']);
    // echo ("Esta es la columna uno del array":".$array['columnaUno']);

    function calcularEdad(string $fechaNacimiento) {
        $fechaN = new DateTime($fechaNacimiento); // Convierte la fecha de nacimiento a un objeto DateTime
        $hoy = new DateTime(); // Obtiene la fecha actual
        $diferencia = $hoy->diff($fechaN); // Calcula la diferencia entre la fecha actual y la de nacimiento
        return $diferencia->format('%y Años'); // Devuelve la diferencia en años mas la cadena "Años"
    }

    /**
     * Devuelve la URL relativa de la foto de perfil del usuario (con cache-busting)
     * soportando múltiples extensiones de imagen.
     */
    function obtenerUrlFotoPerfil(string|int $dni): string {
        $dniLimpio = preg_replace('/[^0-9A-Za-z_-]/', '', (string) $dni);
        if ($dniLimpio === '' || $dniLimpio === null) {
            return './images/user_profiles/default.jpg';
        }

        $dirFisico   = __ROOT__ . '/images/user_profiles/';
        $extensiones = ['webp', 'jpg', 'jpeg', 'png', 'gif', 'avif', 'bmp'];

        foreach ($extensiones as $ext) {
            $archivo = $dirFisico . $dniLimpio . '_128px.' . $ext;
            if (is_file($archivo)) {
                return './images/user_profiles/' . rawurlencode($dniLimpio) . '_128px.' . $ext . '?v=' . filemtime($archivo);
            }
        }

        return './images/user_profiles/default.jpg';
    }    
    
    class cookies{
        function nuevaCookie(string $contenido, string $nombreVar, int $segundos, string $ruta){
            setcookie($nombreVar, $contenido, time() + $segundos, $ruta); 
        }
        function elimCookie(mixed $contenido, string $nombreVar, int $segundos, string $ruta){
            setcookie($nombreVar, $contenido, time() - $segundos, $ruta); 
        }
    }

    class criptografia{
        public $llave1;
        public $llave2;
        public function __construct(){
            $this->llave1 = base64_decode(LLAVEUNO);
            $this->llave2 = base64_decode(LLAVEDOS);
        }

        function encriptacion(string $datos){    
                
            $metodo = "AES-256-CBC";    
            $longitud_vectorIni = openssl_cipher_iv_length($metodo);
            $vectorIni = openssl_random_pseudo_bytes($longitud_vectorIni);
                    
            $primera_encriptacion = openssl_encrypt($datos,$metodo,$this->llave1, OPENSSL_RAW_DATA ,$vectorIni);    
            $segunda_encriptacion = hash_hmac('SHA3-512', $primera_encriptacion, $this->llave2, TRUE);
                        
            $salida = base64_encode($vectorIni.$segunda_encriptacion.$primera_encriptacion);    
            return $salida;        
        }

        function desencriptacion(string $entrada){
            $decodificacion = base64_decode($entrada);
                    
            $metodo = "AES-256-CBC";
            $longitud_vectorIni = openssl_cipher_iv_length($metodo);
                        
            $vectorIni = substr($decodificacion,0,$longitud_vectorIni);
            $segunda_encriptacion = substr($decodificacion,$longitud_vectorIni,64);
            $primera_encriptacion = substr($decodificacion,$longitud_vectorIni+64);
                        
            $decodificacion_salida = openssl_decrypt($primera_encriptacion,$metodo,$this->llave1,OPENSSL_RAW_DATA,$vectorIni);
            $nuevaSegunda_encriptacion = hash_hmac('SHA3-512', $primera_encriptacion, $this->llave2, TRUE);
                
            if (hash_equals($segunda_encriptacion,$nuevaSegunda_encriptacion)){
                return $decodificacion_salida;
            }
            else{
                echo "Nope";
                return false;
            }
        }
    }
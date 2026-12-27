<?php
$arraydir = explode('/',__DIR__);
array_pop($arraydir);
array_splice($arraydir,0,4);
// print_r($arraydir);echo "<br>";
foreach($arraydir as $k){
    if(!isset($dirroot)){
        $dirroot = "/".$k;
    }
    else{$dirroot = $dirroot ."/".$k;}
}
echo $dirroot."<br>";
include($dirroot.'/srv/utilidades.php');
echo "Dir:".__DIR__."<br>";
echo "File:".__FILE__."<br>";
echo "Root:".__ROOT__."<br>";
print_r(explode('/',__FILE__));
echo "<br>";
$vars = get_defined_vars();
foreach($vars as $V){
    print_r($V);echo "<br>";
}
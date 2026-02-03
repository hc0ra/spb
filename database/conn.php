<?php
$host="localhost";
$uname="root";
$pwd="";
$db="spb_mbpj";
$conn = mysqli_connect($host,$uname,$pwd,$db);

if( !$conn ){
    die("Connection To Database Failed: " . mysqli_connect_error());
}
?>
    
               
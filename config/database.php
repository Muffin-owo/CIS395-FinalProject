<?php
//Variable Define
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "bmcc";

//Connection
$conn = new mysqli($servername , $username , $password , $dbname);

//Check for connection
if($conn->connect_error){
    die("Connection failed: " . $conn-> connect_error);
}

//set charset
$conn->set_charset('utf8mb4');


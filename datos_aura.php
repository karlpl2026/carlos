<?php
$servername = "localhost";
$username = "root";        // cámbialo si tu servidor usa otro usuario
$password = "password123"; // cámbialo según tu servidor
$dbname = "aura";

try {
    // Zona horaria Chile
    date_default_timezone_set('America/Santiago');

    // Conexión a la BD
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Preparar consulta SQL
    $stmt = $conn->prepare("INSERT INTO lecturaaura (
        temp,
        hum,
        pm25,
        mq135,
        mq2,
        fecha
    ) VALUES (
        :temp,
        :hum,
        :pm25,
        :mq135,
        :mq2,
        :fecha
    )");

    // Vincular parámetros
    $stmt->bindParam(':temp', $temp);
    $stmt->bindParam(':hum', $hum);
    $stmt->bindParam(':pm25', $pm25);
    $stmt->bindParam(':mq135', $mq135);
    $stmt->bindParam(':mq2', $mq2);
    $stmt->bindParam(':fecha', $fecha);

    // Capturar datos enviados por POST
    $temp = $_POST['temp'];
    $hum = $_POST['hum'];
    $pm25 = $_POST['pm25'];
    $mq135 = $_POST['mq135'];
    $mq2 = $_POST['mq2'];
    $fecha = date("Y-m-d H:i:s");

    // Ejecutar consulta
    $stmt->execute();

    echo "Datos insertados correctamente en lecturaaura";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

$conn = null;
?>

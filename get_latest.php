<?php
header('Content-Type: application/json');

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'upilcl');
define('DB_PASSWORD', 'jL029vX;(Tn4Lu');
define('DB_NAME', 'upilcl_aura');

function connectDB(): mysqli {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) die(json_encode(['error' => $conn->connect_error]));
    return $conn;
}

function getLastReading(mysqli $conn): array {
    $sql = "SELECT * FROM lecturaaura ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) return $result->fetch_assoc();
    return ["temp" => "--", "hum" => "--", "pm25" => "--", "mq135" => "--", "mq2" => "--", "fecha" => "--"];
}

function getReadingHistory(mysqli $conn, int $limit = 20): array {
    $sql = "SELECT * FROM lecturaaura ORDER BY id DESC LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $labels = $pm25Data = $tempData = $humData = [];
    while ($row = $result->fetch_assoc()) {
        $labels[] = date('H:i d/m', strtotime($row['fecha']));
        $pm25Data[] = $row['pm25'];
        $tempData[] = $row['temp'];
        $humData[] = $row['hum'];
    }
    return ['labels' => array_reverse($labels), 'pm25Data' => array_reverse($pm25Data), 
            'tempData' => array_reverse($tempData), 'humData' => array_reverse($humData)];
}

function getAirQualityStatus(array $data): array {
    $status = "Aire Limpio";
    $recomendacion = "✅ Condiciones seguras. Disfrute de las actividades al aire libre.";
    $statusColor = "text-green-500";
    $icon = "✅";

    if ($data['pm25'] > 0.30 || $data['mq135'] > 1000 || $data['mq2'] > 50) {
        $status = "Peligroso";
        $recomendacion = "🚨 ¡Alerta! Permanezca en interiores, cierre puertas y ventanas y use mascarilla si es necesario.";
        $statusColor = "text-red-600";
        $icon = "🛑";
    } elseif ($data['pm25'] > 0.15 || $data['mq135'] > 600 || $data['mq2'] > 20) {
        $status = "Moderado";
        $recomendacion = "⚠️ Calidad de aire moderada. Personas sensibles deben evitar esfuerzos prolongados.";
        $statusColor = "text-yellow-500";
        $icon = "🟠";
    }

    $history = getReadingHistory(connectDB());
    return array_merge($data, compact('status','recomendacion','statusColor','icon','history'));
}

try {
    $conn = connectDB();
    $data = getLastReading($conn);
    $conn->close();
    $data = getAirQualityStatus($data);
} catch (Exception $e) {
    $data = ['error' => $e->getMessage()];
}

echo json_encode($data);

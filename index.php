<?php
// Conexión a la BD
$servername = "localhost";
$username = "upilcl";
$password = "jL029vX;(Tn4Lu";
$dbname = "upilcl_aura";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Última lectura
$sql = "SELECT * FROM lecturaaura ORDER BY id DESC LIMIT 1";
$result = $conn->query($sql);
$data = ["temp"=>"--","hum"=>"--","pm25"=>"--","mq135"=>"--","mq2"=>"--","fecha"=>"--"];
if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
}

// Históricos (últimas 20 lecturas)
$sqlHistory = "SELECT * FROM lecturaaura ORDER BY id DESC LIMIT 20";
$resultHistory = $conn->query($sqlHistory);

$labels = [];
$pm25Data = [];
$tempData = [];
$humData = [];
while ($row = $resultHistory->fetch_assoc()) {
    $labels[] = $row['fecha'];
    $pm25Data[] = $row['pm25'];
    $tempData[] = $row['temp'];
    $humData[] = $row['hum'];
}
$conn->close();

// Estado según PM2.5 y MQ135
$status = "Normal";
$recomendacion = "Condiciones seguras para actividades al aire libre.";
$statusColor = "text-green-600";

if ($data['pm25'] > 50 || $data['mq135'] > 250 || $data['mq2'] > 350) {
    $status = "Peligroso";
    $recomendacion = "🚨 Evite actividades al aire libre. Mantenga puertas y ventanas cerradas.";
    $statusColor = "text-red-600";
} elseif ($data['pm25'] > 25 || $data['mq135'] > 150 || $data['mq2'] > 200) {
    $status = "Con Riesgo";
    $recomendacion = "⚠️ Personas sensibles deben evitar esfuerzos prolongados.";
    $statusColor = "text-yellow-600";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AURA - Calidad del Aire</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
  <!-- Header -->
  <header class="bg-green-600 text-white p-4 text-center font-bold text-xl">
    🌍 AURA - Calidad del Aire
  </header>

  <!-- Dashboard -->
  <main class="p-4 space-y-4">
    <div class="grid grid-cols-2 gap-4">
      <div class="bg-white rounded-2xl shadow p-4 text-center">
        <p class="text-sm">Temperatura</p>
        <p class="text-2xl font-bold"><?= $data['temp'] ?> °C</p>
      </div>
      <div class="bg-white rounded-2xl shadow p-4 text-center">
        <p class="text-sm">Humedad</p>
        <p class="text-2xl font-bold"><?= $data['hum'] ?> %</p>
      </div>
      <div class="bg-white rounded-2xl shadow p-4 text-center">
        <p class="text-sm">PM2.5</p>
        <p class="text-2xl font-bold"><?= $data['pm25'] ?> µg/m³</p>
      </div>
      <div class="bg-white rounded-2xl shadow p-4 text-center">
        <p class="text-sm">Gases MQ135</p>
        <p class="text-2xl font-bold"><?= $data['mq135'] ?> ppm</p>
      </div>
      <div class="bg-white rounded-2xl shadow p-4 text-center">
        <p class="text-sm">Gases MQ2</p>
        <p class="text-2xl font-bold"><?= $data['mq2'] ?> ppm</p>
      </div>
    </div>

    <!-- Estado y recomendación -->
    <div class="bg-white rounded-2xl shadow p-6 text-center">
      <p class="text-lg font-semibold">Estado del Aire</p>
      <p class="text-2xl font-bold <?= $statusColor ?>"><?= $status ?></p>
      <p class="mt-2 text-sm"><?= $recomendacion ?></p>
      <p class="mt-1 text-xs text-gray-500">Última lectura: <?= $data['fecha'] ?></p>
    </div>

    <!-- Gráfica -->
    <div class="bg-white rounded-2xl shadow p-4">
      <canvas id="chart"></canvas>
    </div>

    <!-- Tabla de rangos -->
    <div class="bg-white rounded-2xl shadow p-4">
      <p class="text-lg font-semibold mb-2">📊 Rangos de referencia (Semáforo de alerta)</p>
      <table class="table-auto w-full text-center border border-gray-300 text-sm">
        <thead class="bg-gray-200">
          <tr>
            <th class="p-2">Variable</th>
            <th class="p-2">Normal</th>
            <th class="p-2">Con Riesgo</th>
            <th class="p-2">Peligroso</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="p-2">PM2.5 (µg/m³)</td>
            <td class="p-2">0 - 25</td>
            <td class="p-2">26 - 50</td>
            <td class="p-2">> 50</td>
          </tr>
          <tr>
            <td class="p-2">MQ135 (ppm)</td>
            <td class="p-2">0 - 150</td>
            <td class="p-2">151 - 250</td>
            <td class="p-2">> 250</td>
          </tr>
          <tr>
            <td class="p-2">MQ2 (ppm)</td>
            <td class="p-2">0 - 200</td>
            <td class="p-2">201 - 350</td>
            <td class="p-2">> 350</td>
          </tr>
        </tbody>
      </table>
    </div>
  </main>

  <script>
    const labels = <?= json_encode(array_reverse($labels)) ?>;
    const pm25Data = <?= json_encode(array_reverse($pm25Data)) ?>;
    const tempData = <?= json_encode(array_reverse($tempData)) ?>;
    const humData = <?= json_encode(array_reverse($humData)) ?>;

    const ctx = document.getElementById('chart').getContext('2d');
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          {
            label: 'PM2.5 (µg/m³)',
            borderColor: 'rgb(255, 99, 132)',
            data: pm25Data,
            fill: false
          },
          {
            label: 'Temperatura (°C)',
            borderColor: 'rgb(54, 162, 235)',
            data: tempData,
            fill: false
          },
          {
            label: 'Humedad (%)',
            borderColor: 'rgb(75, 192, 192)',
            data: humData,
            fill: false
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: { beginAtZero: true }
        }
      }
    });
  </script>
</body>
</html>

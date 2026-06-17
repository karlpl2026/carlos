<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// Configuración de la base de datos
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'upilcl');
define('DB_PASSWORD', 'jL029vX;(Tn4Lu');
define('DB_NAME', 'upilcl_aura');

/**
 * Establece una conexión a la base de datos.
 * @return mysqli La conexión a la base de datos.
 * @throws Exception Si la conexión falla.
 */
function connectDB(): mysqli {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Conexión fallida: " . $conn->connect_error);
    }
    return $conn;
}

/**
 * Obtiene la última lectura de los sensores.
 * @param mysqli $conn La conexión a la base de datos.
 * @return array Los datos de la última lectura o valores predeterminados.
 */
function getLastReading(mysqli $conn): array {
    $sql = "SELECT * FROM lecturaaura ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return ["temp" => "--", "hum" => "--", "pm25" => "--", "mq135" => "--", "mq2" => "--", "fecha" => "--"];
}

/**
 * Obtiene el historial de lecturas.
 * @param mysqli $conn La conexión a la base de datos.
 * @param int $limit El número de lecturas a obtener.
 * @return array Un array asociativo con etiquetas y datos para gráficos.
 */
function getReadingHistory(mysqli $conn, int $limit = 20): array {
    $sqlHistory = "SELECT * FROM lecturaaura ORDER BY id DESC LIMIT ?";
    $stmt = $conn->prepare($sqlHistory);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $resultHistory = $stmt->get_result();

    $labels = [];
    $pm25Data = [];
    $tempData = [];
    $humData = [];

    while ($row = $resultHistory->fetch_assoc()) {
        $labels[] = date('H:i d/m', strtotime($row['fecha'])); // Formato más amigable
        $pm25Data[] = $row['pm25'];
        $tempData[] = $row['temp'];
        $humData[] = $row['hum'];
    }
    return ['labels' => array_reverse($labels), 'pm25Data' => array_reverse($pm25Data), 'tempData' => array_reverse($tempData), 'humData' => array_reverse($humData)];
}

/**
 * Determina el estado de la calidad del aire y la recomendación.
 * @param array $data Los datos de la última lectura.
 * @return array Un array con el estado, recomendación y color.
 */
function getAirQualityStatus(array $data): array {
    $status = "Normal";
    $recomendacion = "Condiciones seguras para actividades al aire libre. ¡Disfruta!";
    $statusColor = "text-green-500";
    $icon = "✅";

    if ($data['pm25'] > 50 || $data['mq135'] > 250 || $data['mq2'] > 350) {
        $status = "Peligroso";
        $recomendacion = "🚨 ¡Alerta! Evite actividades al aire libre. Mantenga puertas y ventanas cerradas. ¡Proteja su salud!";
        $statusColor = "text-red-600";
        $icon = "🛑";
    } elseif ($data['pm25'] > 25 || $data['mq135'] > 150 || $data['mq2'] > 200) {
        $status = "Con Riesgo";
        $recomendacion = "⚠️ La calidad del aire es moderada. Personas sensibles (niños, ancianos, con enfermedades respiratorias) deben evitar esfuerzos prolongados al aire libre.";
        $statusColor = "text-yellow-500";
        $icon = "🟠";
    }

    return compact('status', 'recomendacion', 'statusColor', 'icon');
}

// Lógica principal
try {
    $conn = connectDB();
    $data = getLastReading($conn);
    $historyData = getReadingHistory($conn);
    $airStatus = getAirQualityStatus($data);
    $conn->close();
} catch (Exception $e) {
    // Manejo de errores de conexión o consulta
    error_log($e->getMessage()); // Registrar el error para depuración
    // Establecer valores predeterminados para que la página cargue, pero con un mensaje de error visible
    $data = ["temp" => "--", "hum" => "--", "pm25" => "--", "mq135" => "--", "mq2" => "--", "fecha" => "--"];
    $historyData = ['labels' => [], 'pm25Data' => [], 'tempData' => [], 'humData' => []];
    $airStatus = ['status' => 'Error', 'recomendacion' => 'No se pudo conectar a la base de datos. Intente de nuevo más tarde.', 'statusColor' => 'text-gray-500', 'icon' => '❌'];
}

// Extraer variables para la vista
extract($airStatus); // $status, $recomendacion, $statusColor, $icon
extract($historyData); // $labels, $pm25Data, $tempData, $humData

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AURA - Monitor de Calidad del Aire</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(to bottom right, #e0f2fe, #ffffff); /* Degradado suave */
    }
    .card {
      background-color: #ffffff;
      border-radius: 1.5rem; /* Bordes más redondeados */
      box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
      transition: transform 0.2s ease-in-out;
    }
    .card:hover {
      transform: translateY(-5px);
    }
    .header-bg {
      background: linear-gradient(to right, #10b981, #059669); /* Degradado para el encabezado */
    }
    .chart-container {
        position: relative;
        height: 300px; /* Altura fija para el gráfico */
        width: 100%;
    }
    @media (min-width: 640px) {
        .chart-container {
            height: 400px;
        }
    }
  </style>
</head>
<body class="bg-gray-50 text-gray-800">
  <!-- Header -->
  <header class="header-bg text-white p-4 text-center font-bold text-2xl shadow-lg sticky top-0 z-10">
    <div class="flex items-center justify-center">
      <img src="https://i.imgur.com/your-air-icon.png" alt="AURA Logo" class="h-8 w-8 mr-3"> <!-- Placeholder para un icono, ¡cambia la URL! -->
      <span>AURA <span class="font-normal text-xl block sm:inline">Monitor de Calidad del Aire</span></span>
    </div>
  </header>

  <!-- Dashboard -->
  <main class="p-4 sm:p-6 lg:p-8 space-y-6">
    <!-- Sección de estado general -->
    <div class="card p-6 text-center animate-fade-in">
      <p class="text-xl font-semibold text-gray-700">Estado Actual del Aire</p>
      <div class="flex items-center justify-center mt-3 mb-2">
        <span class="text-5xl mr-3 animate-pulse"><?= $icon ?></span>
        <p class="text-4xl font-extrabold <?= $statusColor ?>"><?= $status ?></p>
      </div>
      <p class="mt-3 text-lg text-gray-600 leading-relaxed"><?= $recomendacion ?></p>
      <p class="mt-4 text-sm text-gray-500">Última actualización: <span class="font-medium"><?= $data['fecha'] !== "--" ? date('d/m/Y H:i:s', strtotime($data['fecha'])) : "--" ?></span></p>
    </div>

    <!-- Grid de métricas -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 animate-fade-in-up">
      <div class="card p-5 text-center flex flex-col items-center justify-center">
        <p class="text-sm text-gray-500">Temperatura</p>
        <p class="text-4xl font-extrabold text-blue-600 mt-1"><?= $data['temp'] ?> <span class="text-2xl">°C</span></p>
      </div>
      <div class="card p-5 text-center flex flex-col items-center justify-center">
        <p class="text-sm text-gray-500">Humedad</p>
        <p class="text-4xl font-extrabold text-teal-600 mt-1"><?= $data['hum'] ?> <span class="text-2xl">%</span></p>
      </div>
      <div class="card p-5 text-center flex flex-col items-center justify-center">
        <p class="text-sm text-gray-500">PM2.5</p>
        <p class="text-4xl font-extrabold text-purple-600 mt-1"><?= $data['pm25'] ?> <span class="text-2xl">µg/m³</span></p>
      </div>
      <div class="card p-5 text-center flex flex-col items-center justify-center">
        <p class="text-sm text-gray-500">Gases MQ135</p>
        <p class="text-4xl font-extrabold text-orange-600 mt-1"><?= $data['mq135'] ?> <span class="text-2xl">ppm</span></p>
      </div>
      <div class="card p-5 text-center flex flex-col items-center justify-center">
        <p class="text-sm text-gray-500">Gases MQ2</p>
        <p class="text-4xl font-extrabold text-red-600 mt-1"><?= $data['mq2'] ?> <span class="text-2xl">ppm</span></p>
      </div>
      <div class="card p-5 text-center flex flex-col items-center justify-center bg-blue-50">
        <p class="text-sm text-gray-500">Calidad General</p>
        <p class="text-4xl font-extrabold text-gray-700 mt-1">AURA</p>
        <p class="text-xs text-gray-400">Tu aire, monitoreado.</p>
      </div>
    </section>

    <!-- Gráfica de historial -->
    <div class="card p-4 sm:p-6 animate-fade-in-up delay-100">
      <h2 class="text-xl font-semibold text-gray-700 mb-4">Tendencias Recientes</h2>
      <div class="chart-container">
        <canvas id="chart"></canvas>
      </div>
    </div>

    <!-- Tabla de rangos -->
    <div class="card p-4 sm:p-6 animate-fade-in-up delay-200">
      <h2 class="text-xl font-semibold text-gray-700 mb-4 flex items-center">
        <span class="text-2xl mr-2">📊</span> Rangos de Referencia
      </h2>
      <div class="overflow-x-auto">
        <table class="w-full text-center border-collapse text-sm">
          <thead class="bg-gray-100">
            <tr>
              <th class="p-3 border-b-2 border-gray-200">Variable</th>
              <th class="p-3 border-b-2 border-gray-200 text-green-600">Normal</th>
              <th class="p-3 border-b-2 border-gray-200 text-yellow-600">Con Riesgo</th>
              <th class="p-3 border-b-2 border-gray-200 text-red-600">Peligroso</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="p-3 border-b border-gray-100 font-medium">PM2.5 (µg/m³)</td>
              <td class="p-3 border-b border-gray-100">0 - 25</td>
              <td class="p-3 border-b border-gray-100">26 - 50</td>
              <td class="p-3 border-b border-gray-100">> 50</td>
            </tr>
            <tr>
              <td class="p-3 border-b border-gray-100 font-medium">MQ135 (ppm)</td>
              <td class="p-3 border-b border-gray-100">0 - 150</td>
              <td class="p-3 border-b border-gray-100">151 - 250</td>
              <td class="p-3 border-b border-gray-100">> 250</td>
            </tr>
            <tr>
              <td class="p-3 border-b border-gray-100 font-medium">MQ2 (ppm)</td>
              <td class="p-3 border-b border-gray-100">0 - 200</td>
              <td class="p-3 border-b border-gray-100">201 - 350</td>
              <td class="p-3 border-b border-gray-100">> 350</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="text-center p-4 text-gray-500 text-sm mt-8">
    <p>&copy; <?= date('Y') ?> AURA. Todos los derechos reservados.</p>
  </footer>

  <script>
    // Configuración global de Chart.js para un look más moderno
    Chart.defaults.font.family = "'Poppins', sans-serif";
    Chart.defaults.color = '#4b5563'; // gray-600
    Chart.defaults.borderColor = '#e5e7eb'; // gray-200

    const labels = <?= json_encode($labels) ?>;
    const pm25Data = <?= json_encode($pm25Data) ?>;
    const tempData = <?= json_encode($tempData) ?>;
    const humData = <?= json_encode($humData) ?>;

    const ctx = document.getElementById('chart').getContext('2d');
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          {
            label: 'PM2.5 (µg/m³)',
            data: pm25Data,
            borderColor: 'rgb(147, 51, 234)', // purple-600
            backgroundColor: 'rgba(147, 51, 234, 0.1)',
            tension: 0.4, // Curva más suave
            fill: true,
            pointBackgroundColor: 'rgb(147, 51, 234)',
            pointBorderColor: '#fff',
            pointHoverRadius: 6,
            pointHoverBackgroundColor: '#fff',
            pointHoverBorderColor: 'rgb(147, 51, 234)'
          },
          {
            label: 'Temperatura (°C)',
            data: tempData,
            borderColor: 'rgb(59, 130, 246)', // blue-600
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: 'rgb(59, 130, 246)',
            pointBorderColor: '#fff',
            pointHoverRadius: 6,
            pointHoverBackgroundColor: '#fff',
            pointHoverBorderColor: 'rgb(59, 130, 246)'
          },
          {
            label: 'Humedad (%)',
            data: humData,
            borderColor: 'rgb(20, 184, 166)', // teal-600
            backgroundColor: 'rgba(20, 184, 166, 0.1)',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: 'rgb(20, 184, 166)',
            pointBorderColor: '#fff',
            pointHoverRadius: 6,
            pointHoverBackgroundColor: '#fff',
            pointHoverBorderColor: 'rgb(20, 184, 166)'
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          title: {
            display: false,
            text: 'Tendencias Recientes',
            font: { size: 18, weight: '600' }
          },
          tooltip: {
            mode: 'index',
            intersect: false,
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            titleFont: { weight: 'bold' },
            bodyFont: { weight: 'normal' },
            padding: 10,
            cornerRadius: 8
          },
          legend: {
            display: true,
            position: 'bottom',
            labels: {
              usePointStyle: true,
              padding: 20
            }
          }
        },
        interaction: {
          mode: 'index',
          intersect: false,
        },
        scales: {
          x: {
            grid: {
              display: false
            },
            ticks: {
              maxRotation: 45,
              minRotation: 45
            }
          },
          y: {
            beginAtZero: true,
            grid: {
              color: '#e5e7eb' // gray-200
            }
          }
        }
      }
    });

    // Pequeña animación al cargar
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.animate-fade-in').forEach(el => {
            el.style.opacity = '0';
            setTimeout(() => {
                el.style.transition = 'opacity 0.8s ease-out';
                el.style.opacity = '1';
            }, 100);
        });
        document.querySelectorAll('.animate-fade-in-up').forEach((el, index) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            setTimeout(() => {
                el.style.transition = 'opacity 0.6s ease-out, transform 0.6s ease-out';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, 200 + index * 150); // Retraso escalonado
        });
    });
  </script>
</body>
</html>
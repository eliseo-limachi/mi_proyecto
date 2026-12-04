<?php
declare(strict_types=1);

/**
 * Datos y utilidades de la página de inicio.
 * Lee estadísticas y productos desde MySQL; si la base no está disponible,
 * devuelve datos de respaldo para que la página nunca se rompa.
 */

function landing_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/landing-config.php';
    }
    return $config;
}

/** Conexión reutilizable. Devuelve null si MySQL no está disponible. */
function landing_db(): ?mysqli
{
    static $conn = null;
    static $tried = false;

    if ($tried) {
        return $conn;
    }
    $tried = true;

    mysqli_report(MYSQLI_REPORT_OFF);

    try {
        $conn = @new mysqli(
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_USER') ?: 'root',
            getenv('DB_PASS') ?: '',
            getenv('DB_NAME') ?: 'tarjeta_control',
            (int)(getenv('DB_PORT') ?: 3306)
        );
        if ($conn->connect_errno) {
            $conn = null;
            return null;
        }
        $conn->set_charset('utf8mb4');
    } catch (Throwable $e) {
        $conn = null;
    }

    return $conn;
}

function landing_stats(?mysqli $conn): array
{
    $stats = [
        'servicios'    => 0,
        'vehiculos'    => 0,
        'ingresos_mes' => 0.0,
        'proximos'     => 0,
    ];

    if (!$conn) {
        return $stats;
    }

    try {
        $res = $conn->query('SELECT COUNT(*) AS n FROM servicios');
        if ($res) {
            $stats['servicios'] = (int)($res->fetch_assoc()['n'] ?? 0);
        }

        $res = $conn->query('SELECT COUNT(*) AS n FROM vehiculos');
        if ($res) {
            $stats['vehiculos'] = (int)($res->fetch_assoc()['n'] ?? 0);
        }

        $stmt = $conn->prepare("SELECT COALESCE(SUM(total), 0) AS t FROM servicios WHERE DATE_FORMAT(fecha, '%Y-%m') = ?");
        if ($stmt) {
            $mes = date('Y-m');
            $stmt->bind_param('s', $mes);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stats['ingresos_mes'] = (float)($row['t'] ?? 0);
            $stmt->close();
        }

        $res = $conn->query(
            "SELECT COUNT(*) AS n
               FROM servicios s
              WHERE s.id = (SELECT MAX(id) FROM servicios WHERE vehiculo_id = s.vehiculo_id)
                AND s.prox_fecha IS NOT NULL
                AND s.prox_fecha <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)"
        );
        if ($res) {
            $stats['proximos'] = (int)($res->fetch_assoc()['n'] ?? 0);
        }
    } catch (Throwable $e) {
        // Se mantienen los valores por defecto.
    }

    return $stats;
}

function landing_products(?mysqli $conn): array
{
    $fallback = [
        [
            'id' => 1, 'nombre' => 'Sintético 5W-30', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Sintético', 'presentacion' => 'Botella', 'litros' => 1,
            'precio' => 90, 'imagen' => 'img/landing/prod-botella.svg', 'destacado' => 1,
        ],
        [
            'id' => 2, 'nombre' => 'Sintético 5W-30', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Sintético', 'presentacion' => 'Galón', 'litros' => 4,
            'precio' => 330, 'imagen' => 'img/landing/prod-galon.svg', 'destacado' => 1,
        ],
        [
            'id' => 3, 'nombre' => 'Sintético 0W-20', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Sintético', 'presentacion' => 'Botella', 'litros' => 1,
            'precio' => 105, 'imagen' => 'img/landing/prod-botella.svg', 'destacado' => 0,
        ],
        [
            'id' => 4, 'nombre' => 'Semisintético 10W-40', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Semisintético', 'presentacion' => 'Galón', 'litros' => 4,
            'precio' => 250, 'imagen' => 'img/landing/prod-galon.svg', 'destacado' => 1,
        ],
        [
            'id' => 5, 'nombre' => 'Semisintético 15W-40', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Semisintético', 'presentacion' => 'Balde', 'litros' => 5,
            'precio' => 300, 'imagen' => 'img/landing/prod-balde.svg', 'destacado' => 0,
        ],
        [
            'id' => 6, 'nombre' => 'Mineral 20W-50', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Mineral', 'presentacion' => 'Galón', 'litros' => 4,
            'precio' => 195, 'imagen' => 'img/landing/prod-galon.svg', 'destacado' => 0,
        ],
        [
            'id' => 7, 'nombre' => 'Alto kilometraje 10W-40', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Alto kilometraje', 'presentacion' => 'Galón', 'litros' => 4,
            'precio' => 270, 'imagen' => 'img/landing/prod-galon.svg', 'destacado' => 0,
        ],
        [
            'id' => 8, 'nombre' => 'Flota diésel 15W-40', 'marca' => 'Lubricantes Sapahaqueño',
            'tipo' => 'Mineral', 'presentacion' => 'Bidón', 'litros' => 20,
            'precio' => 1450, 'imagen' => 'img/landing/prod-bidon.svg', 'destacado' => 1,
        ],
    ];

    if (!$conn) {
        return $fallback;
    }

    try {
        $res = $conn->query(
            'SELECT id, nombre, marca, tipo, presentacion, litros, precio, imagen, destacado
               FROM productos_aceite
              WHERE activo = 1
              ORDER BY destacado DESC, precio ASC'
        );
        if ($res && $res->num_rows > 0) {
            return $res->fetch_all(MYSQLI_ASSOC);
        }
    } catch (Throwable $e) {
        // Se usa el catálogo de respaldo.
    }

    return $fallback;
}

function landing_testimonials(): array
{
    return [
        [
            'nombre' => 'María Fernández',
            'auto'   => 'Toyota Corolla 2019',
            'texto'  => 'Me atendieron rápido y me explicaron qué aceite le convenía a mi auto. El cambio quedó impecable y el precio fue justo.',
        ],
        [
            'nombre' => 'Javier Quispe',
            'auto'   => 'Nissan Frontier 4x4',
            'texto'  => 'Uso la camioneta para trabajo y siempre vengo aquí. Tienen bidones de 20 litros y filtros para todo tipo de motor.',
        ],
        [
            'nombre' => 'Carla Mendoza',
            'auto'   => 'Suzuki Swift 2021',
            'texto'  => 'Me encantó que revisen todo antes de entregar. Me avisaron por WhatsApp cuando le tocaba su próximo cambio.',
        ],
    ];
}

function landing_credits(): array
{
    return [
        [
            'titulo' => 'Pouring engine oil to motor',
            'autor'  => 'Santeri Viinamäki',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Pouring_engine_oil_to_motor.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'Car mechanic checking oil levels',
            'autor'  => 'Shixart1985',
            'licencia' => 'CC BY 2.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Car_mechanic_checking_oil_levels.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by/2.0/',
        ],
        [
            'titulo' => 'Motor oil for cars and motorcycles',
            'autor'  => 'Pittigrilli',
            'licencia' => 'CC0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Motor_oil_for_cars_and_motorcycles_from_various_producers_in_German_hardware_store.jpg',
            'lic_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
        ],
        [
            'titulo' => 'Petro-Canada oil bottle products',
            'autor'  => 'Myke2020',
            'licencia' => 'Dominio público',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Petro-canada_oil_bottle_products_7355.jpg',
            'lic_url' => 'https://creativecommons.org/publicdomain/mark/1.0/',
        ],
        [
            'titulo' => 'Audi RS3 8Y Sedan',
            'autor'  => 'Alexander-93',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Audi_RS3_8Y_Sedan_1X7A7298.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'Mercedes-Maybach EQS680 SUV',
            'autor'  => 'Alexander Migl',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Mercedes-Maybach_EQS680_SUV_IMG_8820.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'Chevy Pickup 1956',
            'autor'  => 'Palauenc05',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Chevy_Pickup_1956.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'Nissan Primera (P11) sedan',
            'autor'  => 'Alexander-93',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Nissan_Primera_(P11)_sedan_IMG_0492_(cropped).jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'Auto Skills Center mechanic',
            'autor'  => 'Fort Rucker',
            'licencia' => 'CC BY 2.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:130509-A-WF509-007_(8805066640).jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by/2.0/',
        ],
        [
            'titulo' => 'CALEPH Truck Air Filters',
            'autor'  => 'Caleph Auto Parts',
            'licencia' => 'CC BY 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:CALEPH_Truck_Air_Filters.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by/4.0/',
        ],
        [
            'titulo' => 'Soucastka 01 (air filter element)',
            'autor'  => 'Filipograf',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Soucastka_01.JPG',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'A dirty cabin filter',
            'autor'  => 'UnifiedFunctionality',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:A_dirty_cabin_filter.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'Fram oil filter assortment',
            'autor'  => 'Greasywheel',
            'licencia' => 'Dominio público',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Framoilfilterassortment.JPG',
            'lic_url' => 'https://creativecommons.org/publicdomain/mark/1.0/',
        ],
        [
            'titulo' => 'Bosch Oil Filter',
            'autor'  => 'Schumi4ever',
            'licencia' => 'CC BY-SA 4.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Bosch_Oil_Filter.JPG',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        [
            'titulo' => 'Oilfilter01',
            'autor'  => 'Wikimedia Commons',
            'licencia' => 'CC BY-SA 3.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Oilfilter01.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/3.0/',
        ],
        [
            'titulo' => 'Car fuel pre-filter',
            'autor'  => 'Shixart1985',
            'licencia' => 'CC BY 2.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Car_fuel_pre-filter.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by/2.0/',
        ],
        [
            'titulo' => 'Fuel filter',
            'autor'  => 'Phasmatisnox',
            'licencia' => 'CC BY 3.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Fuel_filter.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by/3.0/',
        ],
        [
            'titulo' => 'Dieselfilter PKW VAG',
            'autor'  => 'Johann H. Addicks',
            'licencia' => 'CC BY-SA 3.0',
            'url'    => 'https://commons.wikimedia.org/wiki/File:Dieselfilter_PKW_VAG.jpg',
            'lic_url' => 'https://creativecommons.org/licenses/by-sa/3.0/',
        ],
    ];
}

function landing_whatsapp_url(array $config, string $mensaje): string
{
    $numero = preg_replace('/\D+/', '', (string)($config['whatsapp'] ?? ''));
    if ($numero === '') {
        return '#contacto';
    }
    return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
}

function landing_money(float $valor, string $moneda = 'Bs'): string
{
    return $moneda . ' ' . number_format($valor, 0, ',', '.');
}

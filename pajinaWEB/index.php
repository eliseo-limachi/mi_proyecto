<?php
declare(strict_types=1);

require __DIR__ . '/landing-bootstrap.php';

$config      = landing_config();
$conn        = landing_db();
$stats       = landing_stats($conn);
$productos   = landing_products($conn);
$testimonios = landing_testimonials();
$creditos    = landing_credits();
$flash       = landing_take_flash();
$csrf        = landing_csrf_token();
$anios       = max(1, (int)date('Y') - (int)$config['fundacion']);

$waGeneral = landing_whatsapp_url($config, 'Hola, quiero agendar un cambio de aceite para mi vehículo.');
$waFlota   = landing_whatsapp_url($config, 'Hola, quisiera información sobre planes para flotas y empresas.');
$waFiltros = landing_whatsapp_url($config, 'Hola, necesito filtros de aire, aceite o combustible. ¿Me ayudan a identificar los correctos?');
$waFiltroAire = landing_whatsapp_url($config, 'Hola, necesito un filtro de aire para mi vehículo. ¿Me ayudan a identificar el correcto?');
$waFiltroAceite = landing_whatsapp_url($config, 'Hola, necesito un filtro de aceite para mi vehículo. ¿Me ayudan a identificar el correcto?');
$waFiltroCombustible = landing_whatsapp_url($config, 'Hola, necesito un filtro de combustible para mi vehículo. ¿Me ayudan a identificar el correcto?');
$telHref   = preg_replace('/[^0-9+]/', '', (string)$config['telefono']);

$actividad = $stats['servicios'] > 0
    ? 'Llevamos <b>' . number_format((float)$stats['servicios'], 0, ',', '.') . '</b> servicios registrados y <b>'
      . number_format((float)$stats['vehiculos'], 0, ',', '.') . '</b> vehículos atendidos en nuestro sistema.'
    : 'Cada servicio queda registrado para avisarte a tiempo de tu próximo cambio.';

$servicios = [
    [
        'icono' => 'i-drop',
        'titulo' => 'Cambio de aceite',
        'texto' => 'Drenaje completo, llenado con la viscosidad recomendada por el fabricante y verificación de fugas.',
    ],
    [
        'icono' => 'i-filter',
        'titulo' => 'Filtros nuevos',
        'texto' => 'Filtro de aceite, aire, combustible y habitáculo con repuestos de calidad para cada modelo.',
    ],
    [
        'icono' => 'i-shield',
        'titulo' => 'Revisión preventiva',
        'texto' => 'Chequeo de niveles, batería, luces, neumáticos y puntos clave para evitar fallas costosas.',
    ],
    [
        'icono' => 'i-brake',
        'titulo' => 'Frenos y suspensión',
        'texto' => 'Inspección de pastillas, discos, amortiguadores y dirección para que manejes con seguridad.',
    ],
    [
        'icono' => 'i-scan',
        'titulo' => 'Diagnóstico básico',
        'texto' => 'Lectura de testigos, revisión de sensores y diagnóstico visual del estado general del motor.',
    ],
    [
        'icono' => 'i-fleet',
        'titulo' => 'Flotas y empresas',
        'texto' => 'Planes de mantenimiento por kilometraje para camionetas, utilitarios y flotas de trabajo.',
    ],
];

$pasos = [
    ['titulo' => 'Agenda tu cita', 'texto' => 'Escríbenos por WhatsApp o completa el formulario con el modelo de tu vehículo.'],
    ['titulo' => 'Diagnóstico', 'texto' => 'Revisamos el manual, el kilometraje y el estado del motor para elegir el aceite correcto.'],
    ['titulo' => 'Cambio profesional', 'texto' => 'Drenamos, cambiamos el filtro, llenamos con aceite nuevo y verificamos que no haya fugas.'],
    ['titulo' => 'Próximo aviso', 'texto' => 'Registramos el servicio y te recordamos por WhatsApp la fecha o el kilometraje del próximo cambio.'],
];

$tipos = ['Todos', 'Sintético', 'Semisintético', 'Mineral', 'Alto kilometraje'];

$autos = [
    [
        'img' => 'img/landing/auto-sedan.jpg',
        'alt' => 'Automóvil sedán moderno en un taller',
        'etiqueta' => 'Sedán y hatchback',
        'titulo' => 'Autos de ciudad',
        'texto' => 'Aceites sintéticos de baja viscosidad para motores modernos y recorridos urbanos.',
    ],
    [
        'img' => 'img/landing/auto-familiar.jpg',
        'alt' => 'Automóvil familiar sedán',
        'etiqueta' => 'Familiar',
        'titulo' => 'Uso diario',
        'texto' => 'Protección para el tráfico, arranques frecuentes y mantenimiento por kilometraje.',
    ],
    [
        'img' => 'img/landing/auto-suv.jpg',
        'alt' => 'Camioneta SUV moderna',
        'etiqueta' => 'SUV',
        'titulo' => 'SUV y camionetas',
        'texto' => 'Lubricantes semisintéticos y sintéticos para motores más exigentes.',
    ],
    [
        'img' => 'img/landing/auto-pickup.jpg',
        'alt' => 'Camioneta pickup clásica',
        'etiqueta' => 'Pickup y 4x4',
        'titulo' => 'Trabajo y aventura',
        'texto' => 'Aceites para carga, altas temperaturas y recorridos largos fuera de la ciudad.',
    ],
];

$serviciosForm = ['Cambio de aceite', 'Filtros', 'Revisión preventiva', 'Frenos y suspensión', 'Diagnóstico', 'Flotas y empresas'];

$whatsappIcon = '<svg class="icon" aria-hidden="true"><use href="#i-whatsapp"/></svg>';
$arrowIcon    = '<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg>';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= landing_e($config['marca']) ?> — Cambio de aceite y mantenimiento en <?= landing_e($config['ciudad']) ?></title>
    <meta name="description" content="<?= landing_e($config['marca'] . ': cambio de aceite, filtros y mantenimiento preventivo para autos, SUV, pickups y flotas. Aceites sintéticos, semisintéticos y minerales en botellas, galones, baldes y bidones.') ?>">
    <meta name="theme-color" content="#08131f">
    <meta property="og:title" content="<?= landing_e($config['marca']) ?> — Cambio de aceite profesional">
    <meta property="og:description" content="Aceites de todas las viscosidades y litrajes, revisión preventiva y seguimiento del próximo cambio.">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/svg+xml" href="img/logo-auto.svg">
    <link rel="preload" href="img/landing/hero-aceite.jpg" as="image">
    <link rel="stylesheet" href="assets/landing.css">
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>

<svg class="svg-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <symbol id="i-drop" viewBox="0 0 24 24"><path d="M12 3s6.2 6.4 6.2 10.2a6.2 6.2 0 0 1-12.4 0C5.8 9.4 12 3 12 3Z"/><path d="M9.2 14.2c.2 1.7 1.3 2.8 3 3.1"/></symbol>
    <symbol id="i-filter" viewBox="0 0 24 24"><path d="M4 5h16l-6.2 7.2V19l-3.6 1.8v-8.6L4 5Z"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 19 6v5.2c0 4.8-2.9 8-7 9.8-4.1-1.8-7-5-7-9.8V6l7-3Z"/><path d="m8.8 12.2 2.1 2.1 4.4-4.5"/></symbol>
    <symbol id="i-brake" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.2"/><circle cx="12" cy="12" r="3.2"/><path d="M12 3.8v4M12 16.2v4M3.8 12h4M16.2 12h4"/></symbol>
    <symbol id="i-scan" viewBox="0 0 24 24"><path d="M4 8V5.5A1.5 1.5 0 0 1 5.5 4H8M16 4h2.5A1.5 1.5 0 0 1 20 5.5V8M20 16v2.5a1.5 1.5 0 0 1-1.5 1.5H16M8 20H5.5A1.5 1.5 0 0 1 4 18.5V16"/><path d="M7 13h2.4l1.4-3 2.3 6 1.5-3H17"/></symbol>
    <symbol id="i-fleet" viewBox="0 0 24 24"><path d="M3 16V8h9v8M3 12h9M12 10h4l3 3v3h-7"/><circle cx="6.5" cy="18" r="1.6"/><circle cx="16.5" cy="18" r="1.6"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 13 4.2 4.2L19 7"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M4.5 12h15M13.5 6l6 6-6 6"/></symbol>
    <symbol id="i-phone" viewBox="0 0 24 24"><path d="M6.2 3.5h3l1.4 4.2-2 1.3a12.5 12.5 0 0 0 6.4 6.4l1.3-2 4.2 1.4v3a2 2 0 0 1-2.2 2A17.5 17.5 0 0 1 4.2 5.7a2 2 0 0 1 2-2.2Z"/></symbol>
    <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.4"/><path d="M12 7.5V12l3 1.8"/></symbol>
    <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4.5 7 7.5 5.5L19.5 7"/></symbol>
    <symbol id="i-star" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="m12 3.6 2.6 5.3 5.9.9-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9L3.5 9.8l5.9-.9L12 3.6Z"/></symbol>
    <symbol id="i-car" viewBox="0 0 24 24"><path d="M4 15.5h16l-1.8-4.6a3 3 0 0 0-2.8-1.9H8.6a3 3 0 0 0-2.8 1.9L4 15.5Z"/><path d="M3.5 15.5h17v3h-17z"/><circle cx="7.5" cy="18.5" r="1.6"/><circle cx="16.5" cy="18.5" r="1.6"/></symbol>
    <symbol id="i-whatsapp" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M12 2.2a9.7 9.7 0 0 0-8.3 14.7L2.4 21.6l4.8-1.3A9.7 9.7 0 1 0 12 2.2Zm5.1 13.7c-.2.6-1.2 1.2-1.7 1.2-.5.1-1 .1-1.7-.1-.4-.1-.9-.3-1.6-.6-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9 0-1.4.7-2 1-2.3.2-.3.5-.4.7-.4h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .6l-.4.6c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.2.1.4.1.6-.1l.8-1c.2-.2.4-.2.6-.1l2 1c.3.1.5.2.5.3.1.2.1.9-.2 1.3Z"/></symbol>
</svg>

<header class="site-header" id="header">
    <nav class="nav container" aria-label="Navegación principal">
        <a class="brand" href="#inicio" aria-label="<?= landing_e($config['marca']) ?> — inicio">
            <img src="img/logo-auto.svg" alt="" width="44" height="44">
            <span class="brand-text">
                <?= landing_e($config['marca']) ?>
                <small><?= landing_e($config['eslogan_corto']) ?></small>
            </span>
        </a>

        <button class="nav-toggle" id="navToggle" type="button" aria-expanded="false" aria-controls="navMenu" aria-label="Abrir menú">
            <span></span><span></span><span></span>
        </button>

        <ul class="nav-menu" id="navMenu">
            <li><a href="#servicios">Servicios</a></li>
            <li><a href="#aceites">Aceites</a></li>
            <li><a href="#filtros">Filtros</a></li>
            <li><a href="#autos">Autos</a></li>
            <li><a href="#proceso">Proceso</a></li>
            <li><a href="#contacto">Contacto</a></li>
            <li><a class="btn btn-gold btn-sm" href="#contacto">Agendar cita</a></li>
        </ul>
    </nav>
</header>

<main id="contenido">

    <!-- ================= HERO ================= -->
    <section class="hero" id="inicio">
        <div class="hero-media" aria-hidden="true">
            <img src="img/landing/hero-aceite.jpg" alt="" width="1280" height="960" fetchpriority="high">
        </div>
        <div class="hero-overlay" aria-hidden="true"></div>
        <div class="hero-glow" aria-hidden="true"></div>

        <div class="container hero-inner">
            <div class="hero-copy reveal">
                <span class="eyebrow"><span class="pulse"></span> Taller de confianza · <?= landing_e($config['ciudad']) ?></span>
                <h1>Tu motor merece el <span class="gold-text">mejor aceite</span>.</h1>
                <p class="lead">Cambio de aceite, filtros y revisión preventiva para autos, SUV, pickups y flotas. Aceites sintéticos, semisintéticos y minerales en todos los litrajes.</p>
                <div class="hero-actions">
                    <a class="btn btn-gold" href="#contacto">Agendar mi cambio <?= $arrowIcon ?></a>
                    <a class="btn btn-ghost" href="<?= landing_e($waGeneral) ?>" target="_blank" rel="noopener"><?= $whatsappIcon ?> WhatsApp</a>
                </div>
                <ul class="hero-checks">
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Aceites originales</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Revisión de 21 puntos</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Entrega el mismo día</li>
                </ul>
            </div>

            <aside class="hero-card reveal">
                <div class="hero-card-top">
                    <span class="tag">Servicio express</span>
                    <span class="hero-price">Desde <b><?= landing_e(landing_money(90, $config['moneda'])) ?></b></span>
                </div>
                <h2>Cambio de aceite completo</h2>
                <ul class="check-list">
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Drenaje y llenado con aceite nuevo</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Cambio de filtro de aceite</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Revisión de niveles y fugas</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Etiqueta con el próximo cambio</li>
                </ul>
                <div class="hero-card-foot">
                    <span class="clock"><?= '<svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>' ?> ≈ 30 min</span>
                    <a href="#contacto">Reservar <?= $arrowIcon ?></a>
                </div>
            </aside>
        </div>

        <div class="container hero-stats">
            <div class="stat"><b data-count="<?= $anios ?>"><?= $anios ?></b><span>años de experiencia</span></div>
            <div class="stat"><b data-count="30">30</b><span>minutos promedio</span></div>
            <div class="stat"><b data-count="20">20</b><span>litros en bidones</span></div>
            <div class="stat"><b data-count="100">100</b><span>% aceites originales</span></div>
        </div>
    </section>

    <div class="brand-bar">
        <div class="container brand-bar-inner">
            <span><?= '<svg class="icon" aria-hidden="true"><use href="#i-drop"/></svg>' ?> Sintético</span>
            <span><?= '<svg class="icon" aria-hidden="true"><use href="#i-drop"/></svg>' ?> Semisintético</span>
            <span><?= '<svg class="icon" aria-hidden="true"><use href="#i-drop"/></svg>' ?> Mineral</span>
            <span><?= '<svg class="icon" aria-hidden="true"><use href="#i-drop"/></svg>' ?> Alto kilometraje</span>
            <span><?= '<svg class="icon" aria-hidden="true"><use href="#i-drop"/></svg>' ?> Diésel y flotas</span>
        </div>
    </div>

    <!-- ================= SERVICIOS ================= -->
    <section class="section" id="servicios">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Nuestros servicios</span>
                <h2>Todo lo que tu auto necesita, en un solo lugar</h2>
                <p>Mantenimiento honesto, repuestos de calidad y un equipo que te explica qué se hace y por qué.</p>
            </div>

            <div class="services-grid">
                <?php foreach ($servicios as $s): ?>
                <article class="service-card reveal">
                    <span class="service-icon">
                        <svg class="icon" aria-hidden="true"><use href="#<?= landing_e($s['icono']) ?>"/></svg>
                    </span>
                    <h3><?= landing_e($s['titulo']) ?></h3>
                    <p><?= landing_e($s['texto']) ?></p>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================= ACEITES ================= -->
    <section class="section section-dark products-section" id="aceites">
        <div class="container">
            <div class="section-head section-head-light reveal">
                <span class="eyebrow">Aceites, lubricantes y filtros</span>
                <h2>Del litro al bidón, tenemos tu aceite</h2>
                <p>Botellas de 1 L, galones de 4 L, baldes de 5 L y bidones de 20 L. Elegimos la viscosidad correcta según tu motor y tu forma de manejar.</p>
            </div>

            <div class="filter-bar" role="group" aria-label="Filtrar aceites por tipo">
                <?php foreach ($tipos as $i => $tipo): ?>
                <button class="filter-btn<?= $i === 0 ? ' is-active' : '' ?>" type="button" data-filter="<?= landing_e($tipo) ?>"><?= landing_e($tipo) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="product-grid" id="productGrid">
                <?php foreach ($productos as $p):
                    $litros = (float)$p['litros'];
                    $waProducto = landing_whatsapp_url(
                        $config,
                        'Hola, me interesa el aceite ' . $p['nombre'] . ' ' . $p['presentacion'] . ' de ' . sprintf('%g', $litros) . ' L.'
                    );
                ?>
                <article class="product-card reveal" data-tipo="<?= landing_e($p['tipo']) ?>">
                    <div class="product-media">
                        <?php if (!empty($p['destacado'])): ?><span class="product-flag">Destacado</span><?php endif; ?>
                        <img src="<?= landing_e($p['imagen']) ?>" alt="Envase de aceite <?= landing_e($p['nombre']) ?> <?= landing_e($p['presentacion']) ?> de <?= sprintf('%g', $litros) ?> litros" loading="lazy" width="400" height="400">
                    </div>
                    <div class="product-body">
                        <span class="product-type"><?= landing_e($p['tipo']) ?></span>
                        <h3><?= landing_e($p['nombre']) ?></h3>
                        <p class="product-meta"><?= landing_e($p['presentacion']) ?> · <?= sprintf('%g', $litros) ?> L</p>
                        <div class="product-foot">
                            <span class="price"><?= landing_e(landing_money((float)$p['precio'], $config['moneda'])) ?></span>
                            <a class="link-arrow" href="<?= landing_e($waProducto) ?>" target="_blank" rel="noopener">Consultar <?= $arrowIcon ?></a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <p class="note-light reveal">Precios referenciales. El costo final depende del modelo, la capacidad del motor y el filtro. Te cotizamos sin compromiso.</p>

            <!-- ================= FILTROS ================= -->
            <div class="filters-block" id="filtros">
                <div class="filters-head reveal">
                    <div>
                        <span class="eyebrow">Filtros y repuestos</span>
                        <h3>Filtros de aire, aceite y combustible</h3>
                        <p>Tenemos filtros para autos, SUV, pickups, camiones, motos y motores diésel. Si no ves el tuyo, lo conseguimos.</p>
                    </div>
                    <a class="btn btn-gold btn-sm" href="<?= landing_e($waFiltros) ?>" target="_blank" rel="noopener">Consultar disponibilidad <?= $arrowIcon ?></a>
                </div>

                <div class="filters-grid">
                    <article class="filter-card reveal">
                        <div class="filter-media">
                            <img class="is-main" src="img/landing/filtros/filtro-aire-1.jpg" alt="Filtros de aire para camión y automóvil" loading="lazy" width="960" height="960">
                            <img src="img/landing/filtros/filtro-aire-2.jpg" alt="Filtro de aire cilíndrico" loading="lazy" width="960" height="640">
                            <img src="img/landing/filtros/filtro-aire-3.jpg" alt="Filtro de cabina para automóvil" loading="lazy" width="960" height="960">
                        </div>
                        <div class="filter-body">
                            <span class="filter-type">Aire</span>
                            <h4>Filtro de aire</h4>
                            <p>Retiene polvo y partículas para que el motor respire limpio y mantenga su potencia.</p>
                            <ul class="filter-tags">
                                <li>Panel</li><li>Cilíndrico</li><li>Cabina</li><li>Alto flujo</li>
                            </ul>
                            <a class="link-arrow" href="<?= landing_e($waFiltroAire) ?>" target="_blank" rel="noopener">Consultar mi filtro <?= $arrowIcon ?></a>
                        </div>
                    </article>

                    <article class="filter-card reveal">
                        <div class="filter-media">
                            <img class="is-main" src="img/landing/filtros/filtro-aceite-1.jpg" alt="Surtido de filtros de aceite para automóvil" loading="lazy" width="960" height="584">
                            <img src="img/landing/filtros/filtro-aceite-2.jpg" alt="Filtro de aceite de rosca" loading="lazy" width="960" height="617">
                            <img src="img/landing/filtros/filtro-aceite-3.jpg" alt="Filtro de aceite metálico" loading="lazy" width="960" height="640">
                        </div>
                        <div class="filter-body">
                            <span class="filter-type">Aceite</span>
                            <h4>Filtro de aceite</h4>
                            <p>Atrapa impurezas y partículas metálicas para proteger el motor y mantener la presión del aceite.</p>
                            <ul class="filter-tags">
                                <li>Rosca</li><li>Cartucho</li><li>Alto flujo</li><li>Original</li>
                            </ul>
                            <a class="link-arrow" href="<?= landing_e($waFiltroAceite) ?>" target="_blank" rel="noopener">Consultar mi filtro <?= $arrowIcon ?></a>
                        </div>
                    </article>

                    <article class="filter-card reveal">
                        <div class="filter-media">
                            <img class="is-main" src="img/landing/filtros/filtro-combustible-1.jpg" alt="Filtro de combustible para automóvil" loading="lazy" width="960" height="641">
                            <img src="img/landing/filtros/filtro-combustible-2.jpg" alt="Filtro de combustible metálico" loading="lazy" width="960" height="720">
                            <img src="img/landing/filtros/filtro-combustible-3.jpg" alt="Filtro de combustible diésel" loading="lazy" width="960" height="575">
                        </div>
                        <div class="filter-body">
                            <span class="filter-type">Combustible</span>
                            <h4>Filtro de combustible</h4>
                            <p>Protege la bomba e inyectores de agua, óxido y sedimentos. Ideal para gasolina y diésel.</p>
                            <ul class="filter-tags">
                                <li>En línea</li><li>Separador de agua</li><li>Diésel</li><li>Inyección</li>
                            </ul>
                            <a class="link-arrow" href="<?= landing_e($waFiltroCombustible) ?>" target="_blank" rel="noopener">Consultar mi filtro <?= $arrowIcon ?></a>
                        </div>
                    </article>
                </div>

                <p class="note-light reveal">Trabajamos filtros originales y alternativos de marcas reconocidas. Dinos modelo, año y motor para darte el código exacto.</p>
            </div>
        </div>
    </section>

    <!-- ================= LUBRICANTES / FORMATOS ================= -->
    <section class="section" id="lubricantes">
        <div class="container split">
            <div class="split-media reveal">
                <img src="img/landing/aceites-linea.jpg" alt="Variedad de aceites para autos y motos en diferentes envases" loading="lazy" width="1280" height="915">
                <div class="media-badge">
                    <b>+40</b>
                    <span>viscosidades y marcas</span>
                </div>
            </div>
            <div class="split-copy reveal">
                <span class="eyebrow">El aceite correcto</span>
                <h2>No es solo cambiar el aceite. Es elegir el indicado.</h2>
                <p>Un aceite con la viscosidad equivocada puede aumentar el consumo, desgastar el motor antes de tiempo o afectar el rendimiento. En <?= landing_e($config['marca']) ?> revisamos el manual y el kilometraje antes de recomendarte.</p>

                <ul class="format-list">
                    <li><img src="img/landing/prod-botella.svg" alt="" width="60" height="60" loading="lazy"><span><b>1 litro</b>Botella</span></li>
                    <li><img src="img/landing/prod-galon.svg" alt="" width="60" height="60" loading="lazy"><span><b>4 litros</b>Galón</span></li>
                    <li><img src="img/landing/prod-balde.svg" alt="" width="60" height="60" loading="lazy"><span><b>5 litros</b>Balde</span></li>
                    <li><img src="img/landing/prod-bidon.svg" alt="" width="60" height="60" loading="lazy"><span><b>20 litros</b>Bidón</span></li>
                </ul>

                <ul class="feature-list">
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Sintéticos para motores modernos y turbo</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Semisintéticos para uso diario y ciudad</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Minerales y alto kilometraje para motores con desgaste</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Bidones de 20 L para flotas y vehículos de trabajo</li>
                </ul>

                <a class="btn btn-navy" href="#contacto">Cotizar mi cambio <?= $arrowIcon ?></a>
            </div>
        </div>
    </section>

    <!-- ================= AUTOS ================= -->
    <section class="section section-dark" id="autos">
        <div class="container">
            <div class="section-head section-head-light reveal">
                <span class="eyebrow">Para todo tipo de vehículo</span>
                <h2>Tu auto, tu camioneta o tu flota</h2>
                <p>Atendemos vehículos de uso diario, SUV, pickups 4x4, utilitarios y flotas de empresa.</p>
            </div>

            <div class="car-grid">
                <?php foreach ($autos as $a): ?>
                <article class="car-card reveal">
                    <div class="car-media">
                        <img src="<?= landing_e($a['img']) ?>" alt="<?= landing_e($a['alt']) ?>" loading="lazy" width="1280" height="853">
                        <span class="car-tag"><?= landing_e($a['etiqueta']) ?></span>
                    </div>
                    <div class="car-info">
                        <h3><?= landing_e($a['titulo']) ?></h3>
                        <p><?= landing_e($a['texto']) ?></p>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <p class="note-light reveal">¿Tu vehículo es una moto o un motor diésel? También tenemos lubricantes para esos casos. Consúltanos por WhatsApp.</p>
        </div>
    </section>

    <!-- ================= PROCESO ================= -->
    <section class="section" id="proceso">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Así trabajamos</span>
                <h2>Cuatro pasos, cero complicaciones</h2>
                <p>Un proceso claro para que sepas qué pasa con tu vehículo en todo momento.</p>
            </div>

            <ol class="steps">
                <?php foreach ($pasos as $i => $paso): ?>
                <li class="step reveal">
                    <span class="step-num"><?= $i + 1 ?></span>
                    <h3><?= landing_e($paso['titulo']) ?></h3>
                    <p><?= landing_e($paso['texto']) ?></p>
                </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <!-- ================= NOSOTROS ================= -->
    <section class="section about" id="nosotros">
        <div class="container split split-reverse">
            <div class="split-copy reveal">
                <span class="eyebrow">Sobre nosotros</span>
                <h2>Un taller donde tu auto sí importa</h2>
                <p>En <?= landing_e($config['marca']) ?> combinamos experiencia técnica con un sistema de control que registra cada servicio. Así sabemos exactamente qué aceite usa tu motor, cuándo fue el último cambio y cuándo toca el siguiente.</p>

                <ul class="feature-list">
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Técnicos capacitados y trato transparente</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Aceites y filtros de calidad comprobada</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Precios claros antes de empezar</li>
                    <li><?= '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>' ?> Seguimiento del próximo cambio por WhatsApp</li>
                </ul>

                <p class="about-stat"><?= $actividad ?></p>

                <div class="about-actions">
                    <a class="btn btn-gold" href="#contacto">Agendar una visita <?= $arrowIcon ?></a>
                    <a class="btn btn-outline" href="<?= landing_e($waGeneral) ?>" target="_blank" rel="noopener"><?= $whatsappIcon ?> Escríbenos</a>
                </div>
            </div>

            <div class="split-media reveal">
                <img src="img/landing/taller-mecanico.jpg" alt="Mecánico revisando el nivel de aceite de un vehículo" loading="lazy" width="1280" height="854">
                <div class="media-badge media-badge-left">
                    <b><?= $anios ?> años</b>
                    <span>cuidando motores</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= TESTIMONIOS ================= -->
    <section class="section section-dark" id="opiniones">
        <div class="container">
            <div class="section-head section-head-light reveal">
                <span class="eyebrow">Opiniones</span>
                <h2>Clientes que vuelven</h2>
                <p>La confianza se gana con cada cambio de aceite bien hecho.</p>
            </div>

            <div class="testimonial-grid">
                <?php foreach ($testimonios as $t): ?>
                <blockquote class="testimonial reveal">
                    <div class="stars" aria-label="5 de 5 estrellas">
                        <?= str_repeat('<svg class="icon" aria-hidden="true"><use href="#i-star"/></svg>', 5) ?>
                    </div>
                    <p>“<?= landing_e($t['texto']) ?>”</p>
                    <footer>
                        <span class="avatar"><?= landing_e(function_exists('mb_substr') ? mb_substr($t['nombre'], 0, 1, 'UTF-8') : substr($t['nombre'], 0, 1)) ?></span>
                        <span><b><?= landing_e($t['nombre']) ?></b><small><?= landing_e($t['auto']) ?></small></span>
                    </footer>
                </blockquote>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================= CONTACTO ================= -->
    <section class="section contact" id="contacto">
        <div class="container contact-grid">
            <div class="contact-info reveal">
                <span class="eyebrow">Agenda tu cita</span>
                <h2>Tu próximo cambio empieza aquí</h2>
                <p>Completa el formulario o escríbenos directamente. Te respondemos con la cotización y el horario disponible.</p>

                <ul class="contact-list">
                    <li>
                        <span class="contact-icon"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg></span>
                        <span><small>Teléfono</small><a href="tel:<?= landing_e($telHref) ?>"><?= landing_e($config['telefono']) ?></a></span>
                    </li>
                    <li>
                        <span class="contact-icon"><svg class="icon" aria-hidden="true"><use href="#i-whatsapp"/></svg></span>
                        <span><small>WhatsApp</small><a href="<?= landing_e($waGeneral) ?>" target="_blank" rel="noopener">Escribir ahora</a></span>
                    </li>
                    <li>
                        <span class="contact-icon"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span>
                        <span><small>Dirección</small><b><?= landing_e($config['direccion']) ?></b></span>
                    </li>
                    <li>
                        <span class="contact-icon"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg></span>
                        <span><small>Horario</small><b><?= landing_e($config['horario']) ?></b></span>
                    </li>
                    <li>
                        <span class="contact-icon"><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg></span>
                        <span><small>Correo</small><a href="mailto:<?= landing_e($config['email']) ?>"><?= landing_e($config['email']) ?></a></span>
                    </li>
                </ul>

                <div class="fleet-box">
                    <div>
                        <b>¿Tienes una flota?</b>
                        <p>Armamos un plan por kilometraje y llevamos el control de cada vehículo.</p>
                    </div>
                    <a class="btn btn-gold btn-sm" href="<?= landing_e($waFlota) ?>" target="_blank" rel="noopener">Consultar</a>
                </div>
            </div>

            <div class="contact-form-wrap reveal">
                <?php if ($flash): ?>
                <div class="flash flash-<?= landing_e($flash['tipo']) ?>" role="status">
                    <?= landing_e($flash['mensaje']) ?>
                </div>
                <?php endif; ?>

                <form class="contact-form" method="post" action="contacto.php" id="contactForm" novalidate>
                    <input type="hidden" name="csrf" value="<?= landing_e($csrf) ?>">

                    <div class="hp-field" aria-hidden="true">
                        <label>No completar este campo
                            <input type="text" name="website" tabindex="-1" autocomplete="off">
                        </label>
                    </div>

                    <div class="form-head">
                        <h3>Solicita tu cotización</h3>
                        <span>Respuesta el mismo día hábil</span>
                    </div>

                    <div class="form-row">
                        <label>Nombre completo
                            <input type="text" name="nombre" minlength="2" maxlength="100" required autocomplete="name" placeholder="Ej: Ana Pérez">
                        </label>
                        <label>Teléfono / WhatsApp
                            <input type="tel" name="telefono" minlength="6" maxlength="30" pattern="[0-9+\s().-]{6,30}" required autocomplete="tel" inputmode="tel" placeholder="Ej: 700 00000">
                        </label>
                    </div>

                    <div class="form-row">
                        <label>Correo electrónico <span class="optional">(opcional)</span>
                            <input type="email" name="email" maxlength="120" autocomplete="email" placeholder="tucorreo@ejemplo.com">
                        </label>
                        <label>Servicio de interés
                            <select name="servicio">
                                <?php foreach ($serviciosForm as $sf): ?>
                                <option value="<?= landing_e($sf) ?>"><?= landing_e($sf) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <label>Cuéntanos sobre tu vehículo
                        <textarea name="mensaje" rows="4" minlength="5" maxlength="1000" required placeholder="Marca, modelo, año, kilometraje y qué necesitas..."></textarea>
                    </label>

                    <button class="btn btn-gold btn-block" type="submit">Enviar solicitud <?= $arrowIcon ?></button>
                    <p class="form-legal">Al enviar aceptas que te contactemos por teléfono, correo o WhatsApp para responder tu solicitud. No compartimos tus datos.</p>
                </form>
            </div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand" href="#inicio">
                <img src="img/logo-auto.svg" alt="" width="44" height="44">
                <span class="brand-text"><?= landing_e($config['marca']) ?><small><?= landing_e($config['eslogan_corto']) ?></small></span>
            </a>
            <p><?= landing_e($config['eslogan']) ?>. Atendemos en <?= landing_e($config['ciudad']) ?> con aceites para todo tipo de motor y litraje.</p>
        </div>

        <div class="footer-col">
            <h3>Enlaces</h3>
            <ul>
                <li><a href="#servicios">Servicios</a></li>
                <li><a href="#aceites">Aceites</a></li>
                <li><a href="#filtros">Filtros</a></li>
                <li><a href="#autos">Vehículos</a></li>
                <li><a href="#contacto">Contacto</a></li>
                <li><a href="../index.html">Sistema interno</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Contacto</h3>
            <ul>
                <li><a href="tel:<?= landing_e($telHref) ?>"><?= landing_e($config['telefono']) ?></a></li>
                <li><a href="mailto:<?= landing_e($config['email']) ?>"><?= landing_e($config['email']) ?></a></li>
                <li><?= landing_e($config['direccion']) ?></li>
                <li><?= landing_e($config['horario']) ?></li>
            </ul>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>© <?= date('Y') ?> <?= landing_e($config['marca']) ?>. Todos los derechos reservados.</p>
        <details class="credits">
            <summary>Créditos de imágenes</summary>
            <ul>
                <?php foreach ($creditos as $c): ?>
                <li>
                    <a href="<?= landing_e($c['url']) ?>" target="_blank" rel="noopener"><?= landing_e($c['titulo']) ?></a>
                    — <?= landing_e($c['autor']) ?> ·
                    <a href="<?= landing_e($c['lic_url']) ?>" target="_blank" rel="noopener"><?= landing_e($c['licencia']) ?></a>
                </li>
                <?php endforeach; ?>
                <li>Ilustraciones de envases y logo: creación propia para este proyecto.</li>
            </ul>
        </details>
    </div>
</footer>

<a class="wa-float" href="<?= landing_e($waGeneral) ?>" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp">
    <?= $whatsappIcon ?>
</a>

<script src="assets/landing.js" defer></script>
</body>
</html>

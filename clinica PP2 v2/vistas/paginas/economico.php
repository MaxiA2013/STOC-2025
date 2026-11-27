
<?php
// ======================================================
// MODULO ECONOMICO
// Vista Doctor / Administrador
// ======================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ------------------------------------------------------
// Identificar perfil del usuario
// ------------------------------------------------------
$perfilUsuario = strtolower(trim($_SESSION['nombre_perfil'] ?? ''));
$nombreUsuario = $_SESSION['nombre_usuario'] ?? 'Usuario';

// Detectar administrador
$esAdministrador = (
    $perfilUsuario === 'administrador' ||
    $perfilUsuario === 'admin'
);

// Datos de demostracion.
// Posteriormente se reemplazaran por datos del modelo.
$datosDoctor = [
    'ingresos'       => 1284500,
    'cobrado'        => 986000,
    'pendiente'      => 198500,
    'gastos'         => 324800,
    'consultas'      => 42
];

$datosAdministrador = [
    'ingresos'       => 4864500,
    'cobrado'        => 4378000,
    'pendiente'      => 486500,
    'gastos'         => 864800,
    'consultas'      => 156
];

// Datos correspondientes a la vista
$datosEconomicos = $esAdministrador
    ? $datosAdministrador
    : $datosDoctor;

// ------------------------------------------------------
// Formateo monetario
// ------------------------------------------------------
function economicoFormatoMoneda($valor) {
    return '$' . number_format((float)$valor, 0, ',', '.');
}

// ------------------------------------------------------
// Datos de demostracion para movimientos
// ------------------------------------------------------
$movimientos = [
    [
        'tipo' => 'ingreso',
        'descripcion' => 'Consulta médica',
        'detalle' => 'Turno #10482',
        'persona' => 'María González',
        'medio' => 'Mercado Pago',
        'fecha' => '26/11/2026',
        'importe' => 25000,
        'estado' => 'Aprobado'
    ],
    [
        'tipo' => 'ingreso',
        'descripcion' => 'Consulta médica',
        'detalle' => 'Turno #10479',
        'persona' => 'Juan Fernández',
        'medio' => 'Transferencia',
        'fecha' => '26/11/2026',
        'importe' => 22000,
        'estado' => 'Aprobado'
    ],
    [
        'tipo' => 'gasto',
        'descripcion' => 'Insumos médicos',
        'detalle' => 'Compra de materiales',
        'persona' => 'Proveedor',
        'medio' => 'Efectivo',
        'fecha' => '25/11/2026',
        'importe' => 48500,
        'estado' => 'Registrado'
    ],
    [
        'tipo' => 'pendiente',
        'descripcion' => 'Seña de consulta',
        'detalle' => 'Turno #10491',
        'persona' => 'Laura Benítez',
        'medio' => 'Transferencia',
        'fecha' => '25/11/2026',
        'importe' => 10000,
        'estado' => 'Pendiente'
    ],
    [
        'tipo' => 'ingreso',
        'descripcion' => 'Consulta médica',
        'detalle' => 'Turno #10471',
        'persona' => 'Carlos Ramírez',
        'medio' => 'Mercado Pago',
        'fecha' => '24/11/2026',
        'importe' => 25000,
        'estado' => 'Aprobado'
    ]
];

// ------------------------------------------------------
// Datos ficticios de rendimiento por doctor (Administrador)
// ------------------------------------------------------
$doctores = [
    [
        'nombre' => 'Dr. Martín López',
        'consultas' => 42,
        'ingresos' => 465000,
        'honorarios' => 325500,
        'porcentaje' => 70
    ],
    [
        'nombre' => 'Dra. Paula Gómez',
        'consultas' => 36,
        'ingresos' => 384000,
        'honorarios' => 268800,
        'porcentaje' => 70
    ],
    [
        'nombre' => 'Dr. Nicolás Ruiz',
        'consultas' => 28,
        'ingresos' => 435500,
        'honorarios' => 147700,
        'porcentaje' => 65
    ]
];
?>

<link rel="stylesheet" href="assets/css/economico.css">

<div class="economico-container"
     data-rol="<?php echo $esAdministrador ? 'administrador' : 'doctor'; ?>">

    <!-- ENCABEZADO -->
    <div class="eco-header">

        <div class="eco-header-info">
            <div class="eco-header-icon">
                <i class="fas fa-wallet"></i>
            </div>

            <div>
                <h2>Resumen económico</h2>
                <p>
                    <?php if ($esAdministrador): ?>
                        Gestión financiera general de la clínica.
                    <?php else: ?>
                        Control y seguimiento de tus movimientos económicos.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="eco-header-actions">
            <select class="eco-periodo" id="ecoPeriodo">
                <option value="mes">Este mes</option>
                <option value="mes_anterior">Mes anterior</option>
                <option value="anio">Este año</option>
            </select>

            <button class="eco-btn-primary" id="btnExportarEconomico">
                <i class="fas fa-download"></i>
                Exportar
            </button>
        </div>
    </div>

    <!-- NAVEGACION -->
    <div class="eco-nav-container">
        <div class="eco-nav" id="ecoNav">

            <button class="eco-nav-item active" data-seccion="resumen">
                <i class="fas fa-chart-pie"></i>
                Resumen
            </button>

            <button class="eco-nav-item" data-seccion="ingresos">
                <i class="fas fa-arrow-down"></i>
                Ingresos
            </button>

            <button class="eco-nav-item" data-seccion="gastos">
                <i class="fas fa-arrow-up"></i>
                Gastos
            </button>

            <button class="eco-nav-item" data-seccion="pagos">
                <i class="fas fa-credit-card"></i>
                Pagos
            </button>

            <button class="eco-nav-item" data-seccion="facturacion">
                <i class="fas fa-file-invoice"></i>
                Facturación
            </button>

            <?php if ($esAdministrador): ?>

                <button class="eco-nav-item" data-seccion="doctores">
                    <i class="fas fa-user-md"></i>
                    Doctores
                </button>

                <button class="eco-nav-item" data-seccion="liquidaciones">
                    <i class="fas fa-hand-holding-usd"></i>
                    Liquidaciones
                </button>

                <button class="eco-nav-item" data-seccion="conciliacion">
                    <i class="fas fa-balance-scale"></i>
                    Conciliación
                </button>

            <?php endif; ?>

            <button class="eco-nav-item" data-seccion="reportes">
                <i class="fas fa-file-chart-line"></i>
                Reportes
            </button>

        </div>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div id="ecoContenido">

        <!-- ==========================================
             SECCION RESUMEN
        =========================================== -->
        <section class="eco-seccion active" id="seccion-resumen">

            <!-- TARJETAS KPI -->
            <div class="eco-kpi-grid">

                <div class="eco-kpi-card eco-kpi-ingresos">
                    <div class="eco-kpi-top">
                        <span class="eco-kpi-label">
                            <?php echo $esAdministrador
                                ? 'Ingresos de la clínica'
                                : 'Ingresos del período'; ?>
                        </span>

                        <span class="eco-kpi-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </span>
                    </div>

                    <h3>
                        <?php echo economicoFormatoMoneda($datosEconomicos['ingresos']); ?>
                    </h3>

                    <div class="eco-kpi-footer">
                        <span class="eco-kpi-trend positive">
                            <i class="fas fa-arrow-up"></i> 12,8%
                        </span>
                        <span>vs. período anterior</span>
                    </div>
                </div>

                <div class="eco-kpi-card eco-kpi-cobrado">
                    <div class="eco-kpi-top">
                        <span class="eco-kpi-label">Pagos confirmados</span>
                        <span class="eco-kpi-icon">
                            <i class="fas fa-check-circle"></i>
                        </span>
                    </div>

                    <h3>
                        <?php echo economicoFormatoMoneda($datosEconomicos['cobrado']); ?>
                    </h3>

                    <div class="eco-kpi-footer">
                        <span class="eco-kpi-neutral">
                            <i class="fas fa-check"></i>
                            Registrados
                        </span>
                        <span>en el período</span>
                    </div>
                </div>

                <div class="eco-kpi-card eco-kpi-pendiente">
                    <div class="eco-kpi-top">
                        <span class="eco-kpi-label">Pagos pendientes</span>
                        <span class="eco-kpi-icon">
                            <i class="fas fa-clock"></i>
                        </span>
                    </div>

                    <h3>
                        <?php echo economicoFormatoMoneda($datosEconomicos['pendiente']); ?>
                    </h3>

                    <div class="eco-kpi-footer">
                        <span class="eco-kpi-warning">
                            <i class="fas fa-exclamation-circle"></i>
                            Requieren seguimiento
                        </span>
                    </div>
                </div>

                <div class="eco-kpi-card eco-kpi-gastos">
                    <div class="eco-kpi-top">
                        <span class="eco-kpi-label">Gastos registrados</span>
                        <span class="eco-kpi-icon">
                            <i class="fas fa-receipt"></i>
                        </span>
                    </div>

                    <h3>
                        <?php echo economicoFormatoMoneda($datosEconomicos['gastos']); ?>
                    </h3>

                    <div class="eco-kpi-footer">
                        <span class="eco-kpi-neutral">
                            <i class="fas fa-list"></i>
                            Gastos contabilizados
                        </span>
                    </div>
                </div>

            </div>

            <!-- GRAFICOS -->
            <div class="eco-dashboard-grid">

                <!-- EVOLUCION -->
                <div class="eco-card eco-chart-card">
                    <div class="eco-card-header">
                        <div>
                            <h4>Ingresos y gastos</h4>
                            <p>Comportamiento financiero del período</p>
                        </div>

                        <div class="eco-chart-legend">
                            <span><i class="legend-ingresos"></i>Ingresos</span>
                            <span><i class="legend-gastos"></i>Gastos</span>
                        </div>
                    </div>

                    <div class="eco-chart-area">
                        <div class="eco-chart-y">
                            <span>$1.5M</span>
                            <span>$1.0M</span>
                            <span>$500K</span>
                            <span>$0</span>
                        </div>

                        <div class="eco-chart">
                            <div class="eco-chart-gridlines">
                                <span></span><span></span><span></span><span></span>
                            </div>

                            <svg viewBox="0 0 700 240"
                                 preserveAspectRatio="none"
                                 class="eco-chart-svg">

                                <polyline
                                    class="eco-line-ingresos"
                                    points="0,170 100,130 200,145 300,85 400,105 500,50 600,65 700,20"/>

                                <polyline
                                    class="eco-line-gastos"
                                    points="0,210 100,195 200,200 300,185 400,180 500,165 600,175 700,155"/>

                                <circle cx="700" cy="20" r="4" class="eco-dot-ingresos"/>
                                <circle cx="700" cy="155" r="4" class="eco-dot-gastos"/>
                            </svg>

                            <div class="eco-chart-x">
                                <span>01</span>
                                <span>05</span>
                                <span>10</span>
                                <span>15</span>
                                <span>20</span>
                                <span>25</span>
                                <span>30</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MEDIOS DE PAGO -->
                <div class="eco-card eco-payment-card">
                    <div class="eco-card-header">
                        <div>
                            <h4>Medios de pago</h4>
                            <p>Distribución de cobros</p>
                        </div>
                    </div>

                    <div class="eco-payment-total">
                        <?php echo economicoFormatoMoneda($datosEconomicos['cobrado']); ?>
                    </div>

                    <div class="eco-payment-list">

                        <div class="eco-payment-item">
                            <div class="eco-payment-info">
                                <span class="eco-payment-dot mp"></span>
                                <span>Mercado Pago</span>
                                <strong>43%</strong>
                            </div>

                            <div class="eco-payment-progress">
                                <div style="width:43%" class="mp"></div>
                            </div>
                        </div>

                        <div class="eco-payment-item">
                            <div class="eco-payment-info">
                                <span class="eco-payment-dot transfer"></span>
                                <span>Transferencias</span>
                                <strong>29%</strong>
                            </div>

                            <div class="eco-payment-progress">
                                <div style="width:29%" class="transfer"></div>
                            </div>
                        </div>

                        <div class="eco-payment-item">
                            <div class="eco-payment-info">
                                <span class="eco-payment-dot efectivo"></span>
                                <span>Efectivo</span>
                                <strong>28%</strong>
                            </div>

                            <div class="eco-payment-progress">
                                <div style="width:28%" class="efectivo"></div>
                            </div>
                        </div>

                    </div>

                    <button class="eco-link-button" data-ir="pagos">
                        Ver detalle de pagos
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>

            </div>

            <?php if ($esAdministrador): ?>

                <!-- RENDIMIENTO DOCTORES -->
                <div class="eco-card eco-doctores-card">

                    <div class="eco-card-header">
                        <div>
                            <h4>Rendimiento de doctores</h4>
                            <p>Resumen de actividad profesional</p>
                        </div>

                        <button class="eco-btn-light" data-ir="doctores">
                            Ver todos
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>

                    <div class="eco-table-responsive">
                        <table class="eco-table">
                            <thead>
                                <tr>
                                    <th>Profesional</th>
                                    <th>Consultas</th>
                                    <th>Ingresos</th>
                                    <th>Honorarios</th>
                                    <th>Participación</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($doctores as $doctor): ?>
                                    <tr>
                                        <td>
                                            <div class="eco-doctor-name">
                                                <div class="eco-avatar">
                                                    <i class="fas fa-user-md"></i>
                                                </div>
                                                <strong><?php echo htmlspecialchars($doctor['nombre']); ?></strong>
                                            </div>
                                        </td>

                                        <td><?php echo $doctor['consultas']; ?></td>

                                        <td class="eco-text-income">
                                            <?php echo economicoFormatoMoneda($doctor['ingresos']); ?>
                                        </td>

                                        <td>
                                            <?php echo economicoFormatoMoneda($doctor['honorarios']); ?>
                                        </td>

                                        <td>
                                            <div class="eco-participacion">
                                                <div class="eco-participacion-bar">
                                                    <span style="width:<?php echo $doctor['porcentaje']; ?>%"></span>
                                                </div>
                                                <small><?php echo $doctor['porcentaje']; ?>%</small>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>

            <?php endif; ?>

            <!-- MOVIMIENTOS RECIENTES -->
            <div class="eco-card eco-movimientos-card">

                <div class="eco-card-header">
                    <div>
                        <h4>Movimientos recientes</h4>
                        <p>Últimas operaciones registradas</p>
                    </div>

                    <button class="eco-btn-light" data-ir="ingresos">
                        Ver movimientos
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>

                <div class="eco-table-responsive">
                    <table class="eco-table" id="ecoTablaMovimientos">
                        <thead>
                            <tr>
                                <th>Movimiento</th>
                                <th>Paciente / Referencia</th>
                                <th>Medio de pago</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th class="text-end">Importe</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($movimientos as $movimiento): ?>
                                <tr>
                                    <td>
                                        <div class="eco-movimiento-tipo">
                                            <span class="eco-movimiento-icon
                                                <?php echo $movimiento['tipo']; ?>">
                                                <i class="fas <?php
                                                    echo $movimiento['tipo'] === 'gasto'
                                                        ? 'fa-arrow-up'
                                                        : 'fa-arrow-down';
                                                ?>"></i>
                                            </span>

                                            <div>
                                                <strong><?php echo htmlspecialchars($movimiento['descripcion']); ?></strong>
                                                <small><?php echo htmlspecialchars($movimiento['detalle']); ?></small>
                                            </div>
                                        </div>
                                    </td>

                                    <td><?php echo htmlspecialchars($movimiento['persona']); ?></td>
                                    <td><?php echo htmlspecialchars($movimiento['medio']); ?></td>
                                    <td><?php echo htmlspecialchars($movimiento['fecha']); ?></td>

                                    <td>
                                        <span class="eco-badge
                                            <?php echo strtolower($movimiento['estado']) === 'aprobado'
                                                ? 'success'
                                                : (strtolower($movimiento['estado']) === 'pendiente'
                                                    ? 'warning'
                                                    : 'neutral'); ?>">
                                            <?php echo htmlspecialchars($movimiento['estado']); ?>
                                        </span>
                                    </td>

                                    <td class="text-end
                                        <?php echo $movimiento['tipo'] === 'gasto'
                                            ? 'eco-text-expense'
                                            : 'eco-text-income'; ?>">
                                        <?php echo $movimiento['tipo'] === 'gasto' ? '-' : '+'; ?>
                                        <?php echo economicoFormatoMoneda($movimiento['importe']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ACCIONES RAPIDAS -->
            <div class="eco-acciones-grid">

                <button class="eco-action-card" data-accion="gasto">
                    <span class="eco-action-icon expense">
                        <i class="fas fa-plus-circle"></i>
                    </span>
                    <span class="eco-action-content">
                        <strong>Registrar gasto</strong>
                        <small>Agregar un nuevo egreso</small>
                    </span>
                    <i class="fas fa-chevron-right eco-action-arrow"></i>
                </button>

                <button class="eco-action-card" data-accion="factura">
                    <span class="eco-action-icon invoice">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </span>
                    <span class="eco-action-content">
                        <strong>Facturación</strong>
                        <small>Consultar comprobantes</small>
                    </span>
                    <i class="fas fa-chevron-right eco-action-arrow"></i>
                </button>

                <button class="eco-action-card" data-accion="pagos">
                    <span class="eco-action-icon payment">
                        <i class="fas fa-credit-card"></i>
                    </span>
                    <span class="eco-action-content">
                        <strong>Revisar pagos</strong>
                        <small>Gestionar pagos pendientes</small>
                    </span>
                    <i class="fas fa-chevron-right eco-action-arrow"></i>
                </button>

            </div>

        </section>

        <!-- ==========================================
             SECCIONES SECUNDARIAS
        =========================================== -->
        <section class="eco-seccion eco-seccion-placeholder" id="seccion-ingresos">
            <div class="eco-card eco-placeholder-card">
                <i class="fas fa-arrow-down"></i>
                <h3>Gestión de ingresos</h3>
                <p>En esta sección se visualizarán los ingresos, consultas, cobros y su estado de acreditación.</p>
                <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
            </div>
        </section>

        <section class="eco-seccion eco-seccion-placeholder" id="seccion-gastos">
            <div class="eco-card eco-placeholder-card">
                <i class="fas fa-arrow-up"></i>
                <h3>Gestión de gastos</h3>
                <p>Registro, clasificación y seguimiento de gastos profesionales o de la clínica.</p>
                <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
            </div>
        </section>

        <section class="eco-seccion eco-seccion-placeholder" id="seccion-pagos">
            <div class="eco-card eco-placeholder-card">
                <i class="fas fa-credit-card"></i>
                <h3>Gestión de pagos</h3>
                <p>Control de pagos recibidos, pendientes, rechazados y reembolsos.</p>
                <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
            </div>
        </section>

        <section class="eco-seccion eco-seccion-placeholder" id="seccion-facturacion">
            <div class="eco-card eco-placeholder-card">
                <i class="fas fa-file-invoice"></i>
                <h3>Facturación y comprobantes</h3>
                <p>Registro y consulta de facturas, recibos, notas de crédito y documentos relacionados.</p>
                <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
            </div>
        </section>

        <?php if ($esAdministrador): ?>

            <section class="eco-seccion eco-seccion-placeholder" id="seccion-doctores">
                <div class="eco-card eco-placeholder-card">
                    <i class="fas fa-user-md"></i>
                    <h3>Gestión económica de doctores</h3>
                    <p>Información financiera, actividad, ingresos y honorarios por profesional.</p>
                    <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
                </div>
            </section>

            <section class="eco-seccion eco-seccion-placeholder" id="seccion-liquidaciones">
                <div class="eco-card eco-placeholder-card">
                    <i class="fas fa-hand-holding-usd"></i>
                    <h3>Liquidaciones</h3>
                    <p>Seguimiento de honorarios, períodos pendientes y pagos a profesionales.</p>
                    <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
                </div>
            </section>

            <section class="eco-seccion eco-seccion-placeholder" id="seccion-conciliacion">
                <div class="eco-card eco-placeholder-card">
                    <i class="fas fa-balance-scale"></i>
                    <h3>Conciliación económica</h3>
                    <p>Comparación de movimientos registrados con los movimientos de plataformas y bancos.</p>
                    <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
                </div>
            </section>

        <?php endif; ?>

        <section class="eco-seccion eco-seccion-placeholder" id="seccion-reportes">
            <div class="eco-card eco-placeholder-card">
                <i class="fas fa-chart-bar"></i>
                <h3>Reportes económicos</h3>
                <p>Informes de ingresos, gastos, pagos, rentabilidad y evolución económica.</p>
                <button class="eco-btn-primary eco-volver-resumen">Volver al resumen</button>
            </div>
        </section>

    </div>

</div>

<!-- NOTIFICACION -->
<div class="eco-toast" id="ecoToast">
    <i class="fas fa-info-circle"></i>
    <span id="ecoToastMensaje">Acción seleccionada</span>
</div>

<script>

/* =========================================================
   MODULO ECONOMICO
   Interacciones de la interfaz
========================================================= */

document.addEventListener('DOMContentLoaded', function () {

    const contenedor = document.querySelector('.economico-container');

    if (!contenedor) return;

    const nav = contenedor.querySelector('#ecoNav');
    const secciones = contenedor.querySelectorAll('.eco-seccion');
    const toast = document.getElementById('ecoToast');
    const toastMensaje = document.getElementById('ecoToastMensaje');

    let toastTimer = null;

    // -----------------------------------------------------
    // NOTIFICACIONES VISUALES
    // -----------------------------------------------------
    function mostrarToast(mensaje) {

        if (!toast || !toastMensaje) return;

        toastMensaje.textContent = mensaje;
        toast.classList.add('show');

        clearTimeout(toastTimer);

        toastTimer = setTimeout(function () {
            toast.classList.remove('show');
        }, 3000);
    }

    // -----------------------------------------------------
    // CAMBIO DE SECCION
    // -----------------------------------------------------
    function cambiarSeccion(nombreSeccion) {

        const seccionDestino = document.getElementById(
            'seccion-' + nombreSeccion
        );

        if (!seccionDestino) {
            mostrarToast('Esta sección todavía no está disponible.');
            return;
        }

        // Ocultar todas las secciones
        secciones.forEach(function (seccion) {
            seccion.classList.remove('active');
        });

        // Mostrar sección seleccionada
        seccionDestino.classList.add('active');

        // Actualizar navegación
        if (nav) {
            nav.querySelectorAll('.eco-nav-item').forEach(function (boton) {
                boton.classList.remove('active');

                if (boton.dataset.seccion === nombreSeccion) {
                    boton.classList.add('active');
                }
            });
        }

        // Scroll al inicio del módulo
        contenedor.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    // -----------------------------------------------------
    // NAVEGACION PRINCIPAL
    // -----------------------------------------------------
    if (nav) {
        nav.addEventListener('click', function (e) {

            const boton = e.target.closest('.eco-nav-item');

            if (!boton) return;

            const seccion = boton.dataset.seccion;

            if (seccion) {
                cambiarSeccion(seccion);
            }
        });
    }

    // -----------------------------------------------------
    // BOTONES DATA-IR
    // -----------------------------------------------------
    contenedor.querySelectorAll('[data-ir]').forEach(function (boton) {

        boton.addEventListener('click', function () {

            const destino = boton.dataset.ir;

            if (destino) {
                cambiarSeccion(destino);
            }
        });
    });

    // -----------------------------------------------------
    // VOLVER AL RESUMEN
    // -----------------------------------------------------
    contenedor.querySelectorAll('.eco-volver-resumen').forEach(function (boton) {

        boton.addEventListener('click', function () {
            cambiarSeccion('resumen');
        });
    });

    // -----------------------------------------------------
    // ACCIONES RAPIDAS
    // -----------------------------------------------------
    contenedor.querySelectorAll('[data-accion]').forEach(function (boton) {

        boton.addEventListener('click', function () {

            const accion = boton.dataset.accion;

            switch (accion) {

                case 'gasto':
                    cambiarSeccion('gastos');
                    mostrarToast('Próximamente: formulario de registro de gastos.');
                    break;

                case 'factura':
                    cambiarSeccion('facturacion');
                    mostrarToast('Próximamente: gestión de comprobantes.');
                    break;

                case 'pagos':
                    cambiarSeccion('pagos');
                    mostrarToast('Próximamente: gestión de pagos.');
                    break;

                default:
                    mostrarToast('Acción no disponible.');
            }
        });
    });

    // -----------------------------------------------------
    // CAMBIO DE PERIODO
    // -----------------------------------------------------
    const periodo = document.getElementById('ecoPeriodo');

    if (periodo) {

        periodo.addEventListener('change', function () {

            const textos = {
                mes: 'Este mes',
                mes_anterior: 'Mes anterior',
                anio: 'Este año'
            };

            mostrarToast(
                'Período seleccionado: ' +
                (textos[periodo.value] || periodo.value) +
                '. Los datos son demostrativos.'
            );

            // En la futura integración se solicitarán los datos
            // correspondientes al período mediante AJAX.
        });
    }

    // -----------------------------------------------------
    // EXPORTAR MOVIMIENTOS A CSV
    // -----------------------------------------------------
    const btnExportar = document.getElementById('btnExportarEconomico');

    if (btnExportar) {

        btnExportar.addEventListener('click', function () {

            const tabla = document.getElementById('ecoTablaMovimientos');

            if (!tabla) {
                mostrarToast('No se encontró la tabla para exportar.');
                return;
            }

            const filas = tabla.querySelectorAll('tr');
            let csv = [];

            filas.forEach(function (fila) {

                const celdas = fila.querySelectorAll('th, td');

                const filaCSV = Array.from(celdas).map(function (celda) {

                    let texto = celda.innerText
                        .replace(/\s+/g, ' ')
                        .trim();

                    // Escapar comillas para formato CSV
                    texto = texto.replace(/"/g, '""');

                    return '"' + texto + '"';
                });

                csv.push(filaCSV.join(';'));
            });

            const contenido = '\uFEFF' + csv.join('\r\n');

            const archivo = new Blob(
                [contenido],
                { type: 'text/csv;charset=utf-8;' }
            );

            const enlace = document.createElement('a');
            const url = URL.createObjectURL(archivo);

            enlace.href = url;
            enlace.download = 'movimientos_economicos.csv';

            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();

            URL.revokeObjectURL(url);

            mostrarToast('Se exportaron los movimientos de ejemplo.');
        });
    }

});

</script>

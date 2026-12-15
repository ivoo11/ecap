<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/config/database.php';


/* =========================================================
   EDICIÓN
   ========================================================= */

$edicionId = (int) ($_GET['edicion'] ?? 0);

if ($edicionId <= 0) {
    http_response_code(400);
    exit('Edición inválida.');
}


$stmt = $pdo->prepare("
    SELECT
        e.id,
        e.fecha_inicio,
        e.modalidad,
        a.titulo,
        a.slug
    FROM ediciones e
    INNER JOIN actividades a
        ON a.id = e.actividad_id
    WHERE e.id = :id
    LIMIT 1
");

$stmt->execute([
    'id' => $edicionId
]);

$edicion = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$edicion) {
    http_response_code(404);
    exit('Actividad no encontrada.');
}


$inicio = !empty($edicion['fecha_inicio']) ? strtotime($edicion['fecha_inicio']) : false;
$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
          'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$modalidad = match ($edicion['modalidad']) {
    'online' => 'Online',
    'presencial' => 'Presencial',
    'hibrida' => 'Híbrida',
    default => '',
};

$actividadUrl =
    '../actividades/?slug=' .
    rawurlencode((string) $edicion['slug']);

?>
<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Inscripción confirmada | ECAP</title>

    <link
        rel="stylesheet"
        href="../assets/css/styles.css"
    >

    <link rel="stylesheet" href="../assets/css/confirmacion.css">
</head>

<body>

<header class="site-header">

    <div class="container header-inner">

        <a href="../" class="brand">

            <img
                src="../assets/img/logoaz.png"
                alt="ECAP"
            >

        </a>

    </div>

</header>


<main class="confirmation">
    <svg aria-hidden="true" width="56" height="56" viewBox="0 0 56 56">
        <circle cx="28" cy="28" r="28" fill="#e2effc"/>
        <path d="M16 28l8 8 16-17" fill="none" stroke="currentColor"
              stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <h1>Inscripción confirmada</h1>
    <section aria-label="Datos de la actividad">
        <h2><?= htmlspecialchars((string) $edicion['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($inicio !== false): ?>
            <time datetime="<?= date('Y-m-d\TH:i', $inicio) ?>">
                <?= date('j', $inicio) ?> de <?= $meses[(int) date('n', $inicio) - 1] ?> de <?= date('Y', $inicio) ?>
                <span>· <?= date('H:i', $inicio) ?> hs</span>
            </time>
        <?php endif; ?>
        <?php if ($modalidad): ?>
            <span><?= $inicio !== false ? '· ' : '' ?><?= $modalidad ?></span>
        <?php endif; ?>
    </section>
    <p>Te vamos a enviar por correo los datos para participar.</p>
    <a class="form-submit" href="<?= htmlspecialchars($actividadUrl, ENT_QUOTES, 'UTF-8') ?>">Volver a la actividad</a>
</main>

</body>
</html>

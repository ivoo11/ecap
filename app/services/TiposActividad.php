<?php
declare(strict_types=1);

// Actualización aditiva del catálogo para instalaciones ya existentes.
// Se ejecuta desde formularios administrativos autenticados; no altera tipos existentes.
final class TiposActividad
{
    public static function asegurarConversatorio(PDO $db): void
    {
        if ($db->query("SELECT id FROM tipos_actividad WHERE slug = 'conversatorio'")->fetchColumn() !== false) {
            return;
        }
        $db->exec("INSERT INTO tipos_actividad (nombre, slug, activo) VALUES ('Conversatorio', 'conversatorio', 1) ON DUPLICATE KEY UPDATE slug = VALUES(slug)");
    }
}

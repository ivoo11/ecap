INSERT INTO tipos_actividad (nombre, slug, activo)
SELECT 'Conversatorio', 'conversatorio', 1
WHERE NOT EXISTS (SELECT 1 FROM tipos_actividad WHERE slug = 'conversatorio');

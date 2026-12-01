<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../app/services/Novedades.php';
$db=new PDO('sqlite::memory:');$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE novedades_destinatarios(id INTEGER,campana_id INTEGER,estado TEXT,motivo TEXT); CREATE TABLE novedades_campanas(id INTEGER,estado TEXT); INSERT INTO novedades_campanas VALUES(1,'completada'); INSERT INTO novedades_destinatarios VALUES(1,1,'revision','Sin respuesta'),(2,1,'enviado',NULL),(3,1,'error','Rechazado')");
$s=new Novedades($db);
function expectBlocked(callable $fn):void {try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Se permitió una operación no válida');}
expectBlocked(fn()=>$s->reintentar(1,1));
$s->reintentar(1,1,true);
if($db->query('SELECT estado FROM novedades_destinatarios WHERE id=1')->fetchColumn()!=='pendiente')throw new RuntimeException('No se preparó el reintento');
if($db->query('SELECT estado FROM novedades_campanas WHERE id=1')->fetchColumn()!=='en_cola')throw new RuntimeException('No se reabrió la campaña');
expectBlocked(fn()=>$s->reintentar(1,1,true));
expectBlocked(fn()=>$s->reintentar(1,2,true));
expectBlocked(fn()=>$s->reintentar(2,3,true));
$s->reintentar(1,3);
echo "OK: confirmación obligatoria, reintento individual, campaña reabierta, enviados protegidos y repetición bloqueada.\n";

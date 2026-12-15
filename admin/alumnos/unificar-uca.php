<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../../app/services/AdminForm.php';
header('Cache-Control: no-store');
if(!Auth::hasRole('superadmin')){http_response_code(403);exit;}
$nombre='Pontificia Universidad Católica Argentina (UCA)';
$antes='Pontificia Universidad Católica Argentina';
$largo=$antes.' Santa María de los Buenos Aires';
if($_SERVER['REQUEST_METHOD']==='POST'){
    AdminForm::csrf();
    $pdo->beginTransaction();
    try{
        $u=$pdo->query("SELECT id,nombre FROM universidades WHERE id IN (35,69) AND activa=1 AND nombre_corto='UCA' ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_KEY_PAIR);
        if($u!==[35=>$antes,69=>$largo])throw new RuntimeException();
        $pdo->prepare('UPDATE universidades SET nombre=? WHERE id=35')->execute([$nombre]);
        $pdo->exec('UPDATE personas SET universidad_id=35 WHERE universidad_id=69');
        $pdo->exec('UPDATE universidades SET activa=0 WHERE id=69');
        $pdo->commit();
        header('Location: unificar-uca.php');exit;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();exit('No se aplicó la unificación.');}
}
$rows=$pdo->query('SELECT u.id,u.nombre,u.provincia,u.activa,COUNT(p.id) AS cantidad FROM universidades u LEFT JOIN personas p ON p.universidad_id=u.id WHERE u.id IN (35,69) GROUP BY u.id,u.nombre,u.provincia,u.activa ORDER BY u.id')->fetchAll();
?>
<meta charset="utf-8"><title>UCA · ECAP</title><h1>Unificación de la UCA</h1>
<?php foreach($rows as $row):?><p><?= AdminForm::escape($row['nombre'].' · '.$row['provincia'].' · '.$row['cantidad'].' personas · '.($row['activa']?'Activa':'Inactiva')) ?></p><?php endforeach;?>
<?php if(!empty($rows[1]['activa'])):?><form method="post"><?= Csrf::field() ?><button>Unificar egresados de la UCA</button></form><?php endif;?>

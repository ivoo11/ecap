<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../app/services/Novedades.php';
function verify(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);echo "OK $message\n";}
$db=new PDO('sqlite::memory:');
$db->exec('CREATE TABLE novedades_intentos(id INTEGER PRIMARY KEY,fase TEXT,codigo INTEGER); INSERT INTO novedades_intentos(id) VALUES(1),(2)');
$smtp=new NovedadSMTP($db,1);
$smtp->fase='aceptado';$smtp->codigo=250;$smtp->aceptado=true;
$smtp->iniciarIntento(2);
verify(!$smtp->aceptado&&$smtp->codigo===null&&$smtp->fase==='conectando','Una aceptación anterior no se hereda al siguiente intento');
$property=new ReflectionProperty($smtp,'intento');
verify($property->getValue($smtp)===2,'El registro cambia al intento del destinatario actual');
$mail=new PHPMailer\PHPMailer\PHPMailer(true);
$mail->setFrom('ecap@example.test');$mail->Subject='Prueba';$mail->Body='Mensaje individual';
foreach(['primera@example.test','segunda@example.test'] as $i=>$address){
 $mail->clearAllRecipients();$mail->MessageID='<prueba-'.$i.'@example.test>';$mail->addAddress($address);$mail->preSend();
 $mime=$mail->getSentMIMEMessage();
 verify(count($mail->getAllRecipientAddresses())===1&&str_contains($mime,$address),'Un único destinatario en cada mensaje');
 if($i===1)verify(!str_contains($mime,'primera@example.test')&&!str_contains($mime,'<prueba-0@'),'Sin dirección ni identificador del mensaje anterior');
}


<?php




function enviaMail($receptor, $asunto, $cuerpo){



   
$config=getConfig();


require_once($GLOBALS['path'].'/sistema/email/PHPMailerAutoload.php');


$mail = new PHPMailer;
//$mail->SMTPDebug = 3;                               // Enable verbose debug output
$mail->isSMTP();                                      // Set mailer to use SMTP
$mail->Host = $config['smtp'];  // Specify main and backup SMTP servers
$mail->SMTPAuth = true;                               // Enable SMTP authentication
$mail->Username = $config['direccion_email_automatizados'];                 // SMTP username
$mail->Password = $config['password_email'];                           // SMTP password
$mail->SMTPSecure = 'ssl';                         // Enable TLS encryption, `ssl` also accepted
$mail->Port = 465;                                    // TCP port to connect to
$mail->Helo = $config['email_helo']; //Muy importante para que llegue a hotmail y otros
$mail->From = $config['direccion_email_automatizados'];
$mail->FromName = $config['email_fromName'];
// Activo condificacción utf-8
$mail->CharSet = 'UTF-8';
$mail->addAddress($receptor);     // Add a recipient
$mail->addBCC($config['direccion_email_automatizados']);     // Add a recipient
$mail->isHTML(true);                                  // Set email format to HTML
$mail->Subject = $asunto;
$mail->Body    = $cuerpo;
//$mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

if(!$mail->send()) {
    return 'El mensaje no se pudo enviar.'.'Envie este error al programador: ' . $mail->ErrorInfo;

} else {
    return 'Mensaje enviado correctamente';
}



}

function enviaMailVenta($receptor, $asunto, $cuerpo){
   
$config=getConfig();
require_once($GLOBALS['path'].'/sistema/email/PHPMailerAutoload.php');
$emails=explode(",", $config['destinatarios_email_venta']);


$mail = new PHPMailer;
//$mail->SMTPDebug = 3;                               // Enable verbose debug output
$mail->isSMTP();                                      // Set mailer to use SMTP
$mail->Host = $config['smtp'];  // Specify main and backup SMTP servers
$mail->SMTPAuth = true;                               // Enable SMTP authentication
$mail->Username = $config['direccion_email_automatizados'];                 // SMTP username
$mail->Password = $config['password_email'];                           // SMTP password
$mail->SMTPSecure = 'ssl';                         // Enable TLS encryption, `ssl` also accepted
$mail->Port = 465;                                    // TCP port to connect to
$mail->Helo = $config['email_helo']; //Muy importante para que llegue a hotmail y otros
$mail->From = $config['direccion_email_automatizados'];
$mail->FromName = $config['email_fromName'];
// Activo condificacción utf-8
$mail->CharSet = 'UTF-8';
foreach ($emails as $key => $value) {
  $mail->addAddress($value);   
}

$mail->addBCC($config['direccion_email_automatizados']);     // Add a recipient
$mail->isHTML(true);                                  // Set email format to HTML
$mail->Subject = $asunto;
$mail->Body    = $cuerpo;
//$mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

if(!$mail->send()) {
    return 'El mensaje no se pudo enviar.'.'Envie este error al programador: ' . $mail->ErrorInfo;

} else {
    return 'Mensaje enviado correctamente';
}



}


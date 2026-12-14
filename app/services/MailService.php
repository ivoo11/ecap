<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/MailTransport.php';

class MailService
{
    private ?CorreoTraza $traza = null;
    public function observar(CorreoTraza $traza): void { $this->traza = $traza; }
    private function crearMailer(): PHPMailer
    {
        $mail = MailTransport::create();
        $mail->Timeout = 15;
        if ($this->traza) {
            $mail->MessageID = $this->traza->messageId;
            if (!Environment::isLocal()) {
                $smtp = new CorreoSMTP($this->traza);
                $smtp->Timeout = 15;
                $smtp->Timelimit = 20;
                $mail->setSMTPInstance($smtp);
            }
        }
        return $mail;
    }

        public function enviarConfirmacionInscripcion(
            string $email,
            string $nombre,
            string $titulo,
            string $fechaInicio,
            string $modalidad,
            string $zoomUrl = '',
            string $zoomMeetingId = '',
            string $zoomPasscode = ''
        ): void {

        $mail = $this->crearMailer();

        $headerPath = __DIR__ . '/../../assets/img/headermail.png';

        if (is_file($headerPath)) {
            $mail->addEmbeddedImage(
                $headerPath,
                'ecap_header',
                'headermail.png'
            );
        }

        $fecha = new DateTime($fechaInicio);

        $meses = [
            1 => 'enero',
            2 => 'febrero',
            3 => 'marzo',
            4 => 'abril',
            5 => 'mayo',
            6 => 'junio',
            7 => 'julio',
            8 => 'agosto',
            9 => 'septiembre',
            10 => 'octubre',
            11 => 'noviembre',
            12 => 'diciembre'
        ];

        $fechaTexto =
            $fecha->format('j') .
            ' de ' .
            $meses[(int) $fecha->format('n')] .
            ' de ' .
            $fecha->format('Y');

        $horaTexto = $fecha->format('H:i') . ' h';

        $modalidadTexto = match ($modalidad) {
            'online' => 'Virtual',
            'presencial' => 'Presencial',
            'hibrida' => 'Híbrida',
            default => ucfirst($modalidad)
        };


        /*
         * Escapamos contenido que viene de la base
         * antes de utilizarlo en el HTML.
         */

        $nombreHtml = htmlspecialchars(
            $nombre,
            ENT_QUOTES,
            'UTF-8'
        );

        $tituloHtml = htmlspecialchars(
            $titulo,
            ENT_QUOTES,
            'UTF-8'
        );

        $fechaHtml = htmlspecialchars(
            $fechaTexto,
            ENT_QUOTES,
            'UTF-8'
        );

        $horaHtml = htmlspecialchars(
            $horaTexto,
            ENT_QUOTES,
            'UTF-8'
        );

        $modalidadHtml = htmlspecialchars(
            $modalidadTexto,
            ENT_QUOTES,
            'UTF-8'
        );

        $zoomUrlHtml = htmlspecialchars(
            $zoomUrl,
            ENT_QUOTES,
            'UTF-8'
        );

        $zoomMeetingIdHtml = htmlspecialchars(
            $zoomMeetingId,
            ENT_QUOTES,
            'UTF-8'
        );

        $zoomPasscodeHtml = htmlspecialchars(
            $zoomPasscode,
            ENT_QUOTES,
            'UTF-8'
        );

        $zoomBlockHtml = '';

        if ($zoomUrl !== '') {

            $zoomBlockHtml = <<<HTML
            <div style="
                margin: 30px 0;
                padding: 28px 0;
                border-top: 1px solid #e3e5e8;
                border-bottom: 1px solid #e3e5e8;
            ">

                <p style="
                    margin: 0 0 22px;
                    font-size: 15px;
                    line-height: 1.65;
                    color: #555b64;
                ">
                    Te recomendamos conectarte
                    <strong>15 minutos antes del horario de inicio</strong>
                    para verificar tu conexión.
                </p>

                <a
                    href="{$zoomUrlHtml}"
                    style="
                        display: inline-block;
                        padding: 14px 24px;
                        background: #101d30;
                        color: #ffffff;
                        text-decoration: none;
                        font-size: 14px;
                        font-weight: 700;
                        letter-spacing: .4px;
                        border-radius: 6px;
                    "
                >
                    ACCEDER A LA CLASE
                </a>

                <div style="
                    margin-top: 24px;
                    font-size: 14px;
                    line-height: 1.7;
                    color: #555b64;
                ">

                    <div>
                        <strong>ID de reunión:</strong>
                        {$zoomMeetingIdHtml}
                    </div>

                    <div>
                        <strong>Clave de acceso:</strong>
                        {$zoomPasscodeHtml}
                    </div>

                </div>

            </div>
            HTML;
        }

        /* =================================================
           DESTINATARIO
           ================================================= */

        $mail->addAddress(
            $email,
            $nombre
        );

        $mail->isHTML(true);

        $mail->Subject =
            'Inscripción confirmada | ECAP';


        /* =================================================
           EMAIL HTML
           ================================================= */

        $condicionesHtml = self::condicionesCertificadoHtml();
        $mail->Body = <<<HTML
        <div style="
            max-width: 600px;
            margin: 0 auto;
            padding: 40px 24px;
            font-family: Arial, Helvetica, sans-serif;
            color: #101d30;
        ">

        <div style="
            margin: 0 0 32px;
            text-align: center;
        ">
            <img
                src="cid:ecap_header"
                alt="ECAP"
                width="600"
                style="
                    display: block;
                    width: 100%;
                    max-width: 600px;
                    height: auto;
                    margin: 0 auto;
                    border: 0;
                    border-radius: 8px;
                "
            >
        </div>

            <h1 style="
                margin: 0 0 18px;
                font-size: 30px;
                line-height: 1.2;
                color: #101d30;
            ">
                Inscripción confirmada
            </h1>

            <p style="
                margin: 0 0 28px;
                font-size: 16px;
                line-height: 1.6;
                color: #555b64;
            ">
                Hola {$nombreHtml}, tu inscripción fue registrada
                correctamente.
            </p>

            <div style="
                margin: 0 0 30px;
                padding: 24px 0;
                border-top: 1px solid #e3e5e8;
                border-bottom: 1px solid #e3e5e8;
            ">

                <h2 style="
                    margin: 0 0 22px;
                    font-size: 21px;
                    line-height: 1.35;
                    color: #101d30;
                ">
                    {$tituloHtml}
                </h2>

                <p style="
                    margin: 0 0 8px;
                    font-size: 15px;
                    line-height: 1.5;
                ">
                    <strong>Fecha:</strong>
                    {$fechaHtml}
                </p>

                <p style="
                    margin: 0 0 8px;
                    font-size: 15px;
                    line-height: 1.5;
                ">
                    <strong>Hora:</strong>
                    {$horaHtml}
                </p>

                <p style="
                    margin: 0;
                    font-size: 15px;
                    line-height: 1.5;
                ">
                    <strong>Modalidad:</strong>
                    {$modalidadHtml}
                </p>

            </div>

            {$zoomBlockHtml}

            {$condicionesHtml}

            <p style="
                margin: 0;
                font-size: 13px;
                line-height: 1.6;
                color: #858a91;
            ">
                ECAP<br>
                Escuela de Capacitación de la Abogacía Pública
            </p>

        </div>
        HTML;


        /* =================================================
           VERSIÓN TEXTO
           ================================================= */

        $altBody = "INSCRIPCIÓN CONFIRMADA | ECAP\n\n";

        $altBody .= "Hola {$nombre}, tu inscripción fue registrada correctamente.\n\n";

        $altBody .= "{$titulo}\n\n";

        $altBody .= "Fecha: {$fechaTexto}\n";
        $altBody .= "Hora: {$horaTexto} h\n";
        $altBody .= "Modalidad: {$modalidadTexto}\n";

        if ($zoomUrl !== '') {

            $altBody .= "\n";
            $altBody .= "ACCESO A LA CLASE\n\n";

            $altBody .= "Te recomendamos conectarte 15 minutos antes del horario de inicio para verificar tu conexión.\n\n";

            $altBody .= "Acceder a la clase:\n";
            $altBody .= "{$zoomUrl}\n";

            if ($zoomMeetingId !== '') {
                $altBody .= "\nID de reunión: {$zoomMeetingId}\n";
            }

            if ($zoomPasscode !== '') {
                $altBody .= "Clave de acceso: {$zoomPasscode}\n";
            }
        }

        $altBody .= "\n";
        $altBody .= "ECAP\n";
        $altBody .= "Escuela de Capacitación de la Abogacía Pública";

        $altBody .= self::condicionesCertificadoTexto();
        $mail->AltBody = $altBody;


        if (!$mail->send()) throw new RuntimeException('El transporte no confirmó el envío.');
    }


    public function enviarRecordatorioClase(
        string $email,
        string $nombre,
        string $titulo,
        string $fechaInicio,
        string $modalidad,
        string $zoomUrl = '',
        string $zoomMeetingId = '',
        string $zoomPasscode = '',
        int $claseNumero = 1,
        string $claseTitulo = '',
        int $totalClases = 1
    ): void {

        $mail = $this->crearMailer();

        /*
         * Header institucional ECAP.
         */
        $headerPath = __DIR__ . '/../../assets/img/headermail.png';

        if (is_file($headerPath)) {
            $mail->addEmbeddedImage(
                $headerPath,
                'ecap_header',
                'headermail.png'
            );
        }

        /*
         * Fecha y hora.
         */
        $fecha = new DateTime($fechaInicio);

        $meses = [
            1 => 'enero',
            2 => 'febrero',
            3 => 'marzo',
            4 => 'abril',
            5 => 'mayo',
            6 => 'junio',
            7 => 'julio',
            8 => 'agosto',
            9 => 'septiembre',
            10 => 'octubre',
            11 => 'noviembre',
            12 => 'diciembre'
        ];

        $fechaTexto =
            $fecha->format('j') .
            ' de ' .
            $meses[(int) $fecha->format('n')] .
            ' de ' .
            $fecha->format('Y');

        $horaTexto = $fecha->format('H:i') . ' h';

        $modalidadTexto = match ($modalidad) {
            'online' => 'Virtual',
            'presencial' => 'Presencial',
            'hibrida' => 'Híbrida',
            default => ucfirst($modalidad)
        };

        /*
         * Escapamos todo contenido dinámico antes de
         * incorporarlo al HTML del correo.
         */
        $nombreHtml = htmlspecialchars(
            $nombre,
            ENT_QUOTES,
            'UTF-8'
        );

        $tituloHtml = htmlspecialchars(
            $titulo,
            ENT_QUOTES,
            'UTF-8'
        );

        $claseTituloHtml = htmlspecialchars(
            $claseTitulo,
            ENT_QUOTES,
            'UTF-8'
        );

        /*
        * En actividades de una sola clase no mostramos
        * información redundante.
        *
        * En actividades multiclase identificamos claramente
        * qué clase corresponde al recordatorio.
        */
        $claseBlockHtml = '';

        if ($totalClases > 1) {

            $claseEtiqueta = 'Clase ' . $claseNumero;

            if ($claseTitulo !== '') {
                $claseEtiqueta .= ' · ' . $claseTituloHtml;
            }

            $claseBlockHtml = <<<HTML
            <p style="
                margin: -10px 0 22px;
                font-size: 15px;
                line-height: 1.5;
                color: #555b64;
                font-weight: 600;
            ">
                {$claseEtiqueta}
            </p>
            HTML;
        }

        $fechaHtml = htmlspecialchars(
            $fechaTexto,
            ENT_QUOTES,
            'UTF-8'
        );

        $horaHtml = htmlspecialchars(
            $horaTexto,
            ENT_QUOTES,
            'UTF-8'
        );

        $modalidadHtml = htmlspecialchars(
            $modalidadTexto,
            ENT_QUOTES,
            'UTF-8'
        );

        $zoomUrlHtml = htmlspecialchars(
            $zoomUrl,
            ENT_QUOTES,
            'UTF-8'
        );

        $zoomMeetingIdHtml = htmlspecialchars(
            $zoomMeetingId,
            ENT_QUOTES,
            'UTF-8'
        );

        $zoomPasscodeHtml = htmlspecialchars(
            $zoomPasscode,
            ENT_QUOTES,
            'UTF-8'
        );

        /*
         * Bloque de acceso.
         *
         * Sólo aparece cuando la clase tiene URL de Zoom.
         */
        $zoomBlockHtml = '';

        if ($zoomUrl !== '') {

            $datosZoomHtml = '';

            if ($zoomMeetingId !== '') {
                $datosZoomHtml .= <<<HTML
                <div>
                    <strong>ID de reunión:</strong>
                    {$zoomMeetingIdHtml}
                </div>
                HTML;
            }

            if ($zoomPasscode !== '') {
                $datosZoomHtml .= <<<HTML
                <div>
                    <strong>Clave de acceso:</strong>
                    {$zoomPasscodeHtml}
                </div>
                HTML;
            }

            $zoomBlockHtml = <<<HTML
            <div style="
                margin: 30px 0;
                padding: 28px 0;
                border-top: 1px solid #e3e5e8;
                border-bottom: 1px solid #e3e5e8;
            ">

                <p style="
                    margin: 0 0 22px;
                    font-size: 15px;
                    line-height: 1.65;
                    color: #555b64;
                ">
                    Te recomendamos conectarte
                    <strong>15 minutos antes del horario de inicio</strong>
                    para verificar tu conexión.
                </p>

                <a
                    href="{$zoomUrlHtml}"
                    style="
                        display: inline-block;
                        padding: 14px 24px;
                        background: #101d30;
                        color: #ffffff;
                        text-decoration: none;
                        font-size: 14px;
                        font-weight: 700;
                        letter-spacing: .4px;
                        border-radius: 6px;
                    "
                >
                    ACCEDER A LA CLASE
                </a>

                <div style="
                    margin-top: 24px;
                    font-size: 14px;
                    line-height: 1.7;
                    color: #555b64;
                ">
                    {$datosZoomHtml}
                </div>

            </div>
            HTML;
        }

        /*
         * Destinatario.
         */
        $mail->addAddress(
            $email,
            $nombre
        );

        $mail->isHTML(true);

        $mail->Subject = 'Hoy tenés una actividad en ECAP';

        /*
         * Email HTML.
         */
        $condicionesHtml = self::condicionesCertificadoHtml();
        $mail->Body = <<<HTML
        <div style="
            max-width: 600px;
            margin: 0 auto;
            padding: 40px 24px;
            font-family: Arial, Helvetica, sans-serif;
            color: #101d30;
        ">

            <div style="
                margin: 0 0 32px;
                text-align: center;
            ">
                <img
                    src="cid:ecap_header"
                    alt="ECAP"
                    width="600"
                    style="
                        display: block;
                        width: 100%;
                        max-width: 600px;
                        height: auto;
                        margin: 0 auto;
                        border: 0;
                        border-radius: 8px;
                    "
                >
            </div>

            <h1 style="
                margin: 0 0 18px;
                font-size: 30px;
                line-height: 1.2;
                color: #101d30;
            ">
                ¡Llegó el día!
            </h1>

            <p style="
                margin: 0 0 28px;
                font-size: 16px;
                line-height: 1.6;
                color: #555b64;
            ">
                Hola {$nombreHtml}, hoy te esperamos en ECAP.
            </p>

            <div style="
                margin: 0 0 30px;
                padding: 24px 0;
                border-top: 1px solid #e3e5e8;
                border-bottom: 1px solid #e3e5e8;
            ">

                <h2 style="
                    margin: 0 0 22px;
                    font-size: 21px;
                    line-height: 1.35;
                    color: #101d30;
                ">
                    {$tituloHtml}
                </h2>

                {$claseBlockHtml}

                <p style="
                    margin: 0 0 8px;
                    font-size: 15px;
                    line-height: 1.5;
                ">
                    <strong>Fecha:</strong>
                    {$fechaHtml}
                </p>

                <p style="
                    margin: 0 0 8px;
                    font-size: 15px;
                    line-height: 1.5;
                ">
                    <strong>Hora:</strong>
                    {$horaHtml}
                </p>

                <p style="
                    margin: 0;
                    font-size: 15px;
                    line-height: 1.5;
                ">
                    <strong>Modalidad:</strong>
                    {$modalidadHtml}
                </p>

            </div>

            {$zoomBlockHtml}

            {$condicionesHtml}

            <p style="
                margin: 0 0 28px;
                font-size: 16px;
                line-height: 1.6;
                color: #555b64;
            ">
                Nos vemos en ECAP.
            </p>

            <p style="
                margin: 0;
                font-size: 13px;
                line-height: 1.6;
                color: #858a91;
            ">
                ECAP<br>
                Escuela de Capacitación de la Abogacía Pública
            </p>

        </div>
        HTML;

        /*
         * Versión texto.
         */
        $altBody = "HOY TENÉS UNA ACTIVIDAD EN ECAP\n\n";

        $altBody .= "Llegó el día.\n\n";

        $altBody .= "Hola {$nombre}, hoy te esperamos en ECAP.\n\n";

        $altBody .= "{$titulo}\n\n";

        if ($totalClases > 1) {

            $claseTexto = 'Clase ' . $claseNumero;

            if ($claseTitulo !== '') {
                $claseTexto .= ' · ' . $claseTitulo;
            }

            $altBody .= "{$claseTexto}\n\n";
        }

        $altBody .= "Fecha: {$fechaTexto}\n";
        $altBody .= "Hora: {$horaTexto}\n";
        $altBody .= "Modalidad: {$modalidadTexto}\n";

        if ($zoomUrl !== '') {

            $altBody .= "\n";
            $altBody .= "ACCESO A LA CLASE\n\n";

            $altBody .=
                "Te recomendamos conectarte 15 minutos antes " .
                "del horario de inicio para verificar tu conexión.\n\n";

            $altBody .= "Acceder a la clase:\n";
            $altBody .= "{$zoomUrl}\n";

            if ($zoomMeetingId !== '') {
                $altBody .= "\nID de reunión: {$zoomMeetingId}\n";
            }

            if ($zoomPasscode !== '') {
                $altBody .= "Clave de acceso: {$zoomPasscode}\n";
            }
        }

        $altBody .= "\nNos vemos en ECAP.\n\n";
        $altBody .= "ECAP\n";
        $altBody .= "Escuela de Capacitación de la Abogacía Pública";

        $altBody .= self::condicionesCertificadoTexto();
        $mail->AltBody = $altBody;

        if (!$mail->send()) throw new RuntimeException('El transporte no confirmó el envío.');
    }
    private static function condicionesCertificadoHtml(): string
    {
        return '<div style="margin:0 0 28px;font-size:15px;line-height:1.6;color:#555b64;">'
            . '<h2 style="margin:0 0 8px;font-size:18px;color:#101d30;">Certificado de participación</h2>'
            . '<p style="margin:0 0 12px;">Ingresá con el nombre y apellido utilizados al inscribirte. La emisión del certificado está sujeta a la verificación de tu asistencia y permanencia efectiva.</p>'
            . '<a href="https://ecap.com.ar/condiciones-certificados/" style="color:#101d30;text-decoration:underline;">Consultar condiciones para la emisión de certificados</a></div>';
    }

    private static function condicionesCertificadoTexto(): string
    {
        return "\n\nCertificado de participación\nIngresá con el nombre y apellido utilizados al inscribirte. La emisión del certificado está sujeta a la verificación de tu asistencia y permanencia efectiva.\nConsultar condiciones para la emisión de certificados: https://ecap.com.ar/condiciones-certificados/\n";
    }

    public function enviarCertificado(string $email,string $nombre,string $titulo,string $archivo): void
    {
        $this->certificadoMensaje($email,$nombre,$titulo,$archivo);
    }

    public function enviarCertificadoDocente(string $email,string $nombre,string $titulo,string $archivo,string $rol): void
    {
        if(!in_array($rol,['expositor','expositora','expositor/a'],true))throw new DomainException('Rol inválido.');
        $this->certificadoMensaje($email,$nombre,$titulo,$archivo,$rol);
    }

    private ?PHPMailer $certMailer = null;
    private function certificadoMensaje(string $email,string $nombre,string $titulo,string $archivo,?string $rol=null): void
    {
        if(!is_file($archivo) || !is_readable($archivo))throw new RuntimeException('Certificado no disponible.');
        $mail=$this->certMailer ??= $this->crearMailer();
        $mail->SMTPKeepAlive=true;
        $mail->clearAllRecipients();
        $mail->clearAttachments();
        try {
        $mail->addEmbeddedImage(__DIR__.'/../../assets/img/headermail.png','ecap_header','headermail.png');
        $mail->addAddress($email,$nombre);
        $mail->addAttachment($archivo,'Certificado-ECAP.pdf','base64','application/pdf');
        $mail->isHTML(true);$mail->Subject='Tu certificado | ECAP';
        $n=htmlspecialchars($nombre,ENT_QUOTES,'UTF-8');$t=htmlspecialchars($titulo,ENT_QUOTES,'UTF-8');
        $agradecimiento=$rol?'Gracias por compartir tus conocimientos como '.$rol.' en:':'Gracias por participar en:';
        $entrega=$rol?'Te enviamos adjunto tu certificado en PDF, en reconocimiento a tu participación como '.$rol.'.':'Una vez verificada tu participación, te enviamos adjunto tu certificado en PDF para que puedas descargarlo y conservarlo.';
        $mail->Body=<<<HTML
        <div style="max-width:600px;margin:0 auto;padding:40px 24px;font-family:Arial,Helvetica,sans-serif;color:#101d30;">
          <img src="cid:ecap_header" alt="ECAP" width="600" style="display:block;width:100%;max-width:600px;height:auto;border:0;border-radius:8px;margin:0 0 32px;">
          <h1 style="margin:0 0 18px;font-size:30px;line-height:1.2;">Tu certificado</h1>
          <p style="font-size:16px;line-height:1.6;color:#555b64;">Hola {$n}:</p>
          <p style="font-size:16px;line-height:1.6;color:#555b64;">{$agradecimiento}</p>
          <div style="padding:24px 0;margin:24px 0;border-top:1px solid #e3e5e8;border-bottom:1px solid #e3e5e8;"><h2 style="margin:0;font-size:21px;line-height:1.4;">{$t}</h2></div>
          <p style="font-size:16px;line-height:1.6;color:#555b64;">{$entrega}</p>
          <p style="font-size:16px;line-height:1.6;color:#555b64;margin-bottom:32px;">Esperamos encontrarte en nuestras próximas actividades.</p>
          <p style="font-size:13px;line-height:1.6;color:#858a91;"><strong>Equipo ECAP</strong><br>Escuela de Capacitación de la Abogacía Pública</p>
        </div>
        HTML;
        $mail->AltBody="Hola {$nombre}:\n\n{$agradecimiento} {$titulo}.\n\n{$entrega}\n\nEsperamos encontrarte en nuestras próximas actividades.\n\nEquipo ECAP\nEscuela de Capacitación de la Abogacía Pública";
        if(!$mail->send())throw new RuntimeException('El servidor no confirmó el correo.');
        } catch (Throwable $e) {
            $this->certMailer=null;
            $mail->smtpClose();
            throw $e;
        }
    }
}

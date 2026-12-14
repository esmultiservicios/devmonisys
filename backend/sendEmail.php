<?php
require_once __DIR__ . '/../internal/runtime.php';
require_once __DIR__ . '/../phpmailer/Exception.php';
require_once __DIR__ . '/../phpmailer/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class sendEmail {
    private array $settings;

    public function __construct() {
        $this->settings = monisys_mail_settings('panel');
    }

    public function enviarCorreo($destinatarios, $asunto, $mensaje) {
        ini_set('max_execution_time', 300);
        $mail = new PHPMailer(true);

        try {
            monisys_configure_mail($mail, $this->settings);

            foreach ($destinatarios as $email => $nombre) {
                $mail->addAddress($email, $nombre);

                // Agregar destinatarios en copia oculta (Bcc)
                foreach ($this->settings['registration_bcc'] as $bccEmail => $bccNombre) {
                    $mail->addBCC($bccEmail, $bccNombre);
                }                
            
                // Asunto y cuerpo del correo con la plantilla HTML
                $mail->Subject = $asunto;

                // Cuerpo del mensaje utilizando la plantilla
                $htmlMensaje = $this->getCorreoPlantilla($asunto, $mensaje);

                $mail->Body = $htmlMensaje;
    
                // Envío del correo
                if (!$mail->send()) {                                    
                    error_log('MoniSys: no se pudo enviar un correo.');
                }
            
                // Limpiar los destinatarios y adjuntos para el siguiente correo
                $mail->clearAddresses();
                $mail->ClearAttachments();
            } 
        } catch (Exception $e) {
            error_log('MoniSys: no se pudo enviar un correo.');
        }
    }

    public function getCorreoPlantilla($asunto, $mensaje) {
        // Datos de tu empresa
        $nombreEmpresa = 'CLINICARE';
        $direccionEmpresa = 'Col. Monte Carlo, 6-7 , 22 AVENIDA B Casa #17 San Pedro Sula, Cortés';
        $telefonoEmpresa = '+504 2503-5517';
        $sitioWebEmpresa = 'https://clinicarehn.com';
        $urlLogoEmpresa = 'https://fayad.clinicarehn.com/vistas/plantilla/img/logo.png';
    
        // Encabezado del correo
        $encabezado = '
            <div style="background-color: #f2f2f2; padding: 20px; text-align: center;">
                <img src="'.$urlLogoEmpresa.'" alt="Logo de '.$nombreEmpresa.'" style="max-width: 70%;">
                <h1>'.$nombreEmpresa.'</h1>
                <p>'.$direccionEmpresa.'</p>
                <p>Teléfono: '.$telefonoEmpresa.'</p>
                <p>Sitio Web: '.$sitioWebEmpresa.'</p>
            </div>';
    
        // Pie de página del correo
        $pieDePagina = '<div style="background-color: #f2f2f2; padding: 20px; text-align: center;">
            <p><b>Este correo fue enviado por '.$nombreEmpresa.', por favor no respondas a este correo</b>.</p>
        </div>';
    
        // Cuerpo del mensaje
        $htmlMensaje = '<html>
        <head>
        <title>'.$asunto.'</title>
        </head>
        <body>
        '.$encabezado.'
        <div style="padding: 20px;">
            <h1>'.$asunto.'</h1>
            '.$mensaje.'
        </div>
        '.$pieDePagina.'
        </body>
        </html>';
    
        return $htmlMensaje;
    }
}
?>

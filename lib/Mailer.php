<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/../vendor/autoload.php';

class Mailer
{
    /** @var array */
    private $mailConfig;

    public function __construct(array $mailConfig)
    {
        $this->mailConfig = $mailConfig;
    }

    public function sendSolicitudNotification(array $solicitud): array
    {
        if (empty($this->mailConfig['smtp_pass']) || $this->mailConfig['smtp_pass'] === 'TU_CONTRASEÑA_DE_APLICACION_GMAIL') {
            return [
                'success' => false,
                'error' => 'Configura SMTP en .env (MAIL_SMTP_PASS) o config/config.local.php',
            ];
        }

        try {
            $mail = $this->createMailer();
            $notifyTo = $this->mailConfig['notify_to'];
            $mail->addAddress($notifyTo, 'La Estación del Dominó');
            $mail->addReplyTo($solicitud['correo'], $solicitud['nombre_contacto']);
            $mail->isHTML(true);
            $mail->Subject = '[Nueva solicitud] ' . $solicitud['codigo'] . ' - ' . $solicitud['nombre_empresa'];
            $mail->Body = $this->buildHtmlBody($solicitud);
            $mail->AltBody = $this->buildTextBody($solicitud);
            $mail->send();

            return ['success' => true];
        } catch (MailException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function sendOperadorNotification(
        string $toEmail,
        string $toName,
        string $subject,
        string $bodyText,
        string $adminUrl
    ): array {
        if (empty($this->mailConfig['smtp_pass']) || $this->mailConfig['smtp_pass'] === 'TU_CONTRASEÑA_DE_APLICACION_GMAIL') {
            return ['success' => false, 'error' => 'SMTP no configurado'];
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $this->buildOperadorHtml($subject, $bodyText, $adminUrl);
            $mail->AltBody = $subject . "\n\n" . $bodyText . "\n\n" . $adminUrl;
            $mail->send();

            return ['success' => true];
        } catch (MailException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function createMailer(): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = $this->mailConfig['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $this->mailConfig['smtp_user'];
        $mail->Password = $this->mailConfig['smtp_pass'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int) $this->mailConfig['smtp_port'];
        $mail->setFrom($this->mailConfig['from_email'], $this->mailConfig['from_name']);

        return $mail;
    }

    private function buildOperadorHtml(string $subject, string $bodyText, string $adminUrl): string
    {
        $bodyHtml = nl2br(htmlspecialchars($bodyText, ENT_QUOTES, 'UTF-8'));
        $urlHtml = htmlspecialchars($adminUrl, ENT_QUOTES, 'UTF-8');
        $subjectHtml = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');

        return "
        <div style='font-family:Arial,sans-serif;max-width:600px;color:#111'>
            <h2 style='color:#e11d48'>{$subjectHtml}</h2>
            <p>{$bodyHtml}</p>
            <hr>
            <p><a href='{$urlHtml}'>Abrir en panel de seguimiento</a></p>
        </div>";
    }

    private function buildHtmlBody(array $s): string
    {
        $comentarios = $s['comentarios']
            ? nl2br(htmlspecialchars($s['comentarios'], ENT_QUOTES, 'UTF-8'))
            : '<em>Sin comentarios adicionales</em>';

        $adminUrl = htmlspecialchars(($s['admin_url'] ?? ''), ENT_QUOTES, 'UTF-8');

        return "
        <div style='font-family:Arial,sans-serif;max-width:600px;color:#111'>
            <h2 style='color:#e11d48'>Nueva solicitud de cotización</h2>
            <p><strong>Código:</strong> {$s['codigo']}</p>
            <p><strong>Empresa:</strong> " . htmlspecialchars($s['nombre_empresa'], ENT_QUOTES, 'UTF-8') . "</p>
            <p><strong>Contacto:</strong> " . htmlspecialchars($s['nombre_contacto'], ENT_QUOTES, 'UTF-8') . "</p>
            <p><strong>Nómina:</strong> " . htmlspecialchars($s['tamano_nomina_label'], ENT_QUOTES, 'UTF-8') . "</p>
            <p><strong>Estado:</strong> " . htmlspecialchars($s['estado_nombre'] ?? 'No especificado', ENT_QUOTES, 'UTF-8') . "</p>
            <p><strong>Teléfono:</strong> " . htmlspecialchars($s['telefono'], ENT_QUOTES, 'UTF-8') . "</p>
            <p><strong>Correo:</strong> " . htmlspecialchars($s['correo'], ENT_QUOTES, 'UTF-8') . "</p>
            <p><strong>Comentarios:</strong><br>{$comentarios}</p>
            <hr>
            <p><a href='{$adminUrl}'>Abrir en panel de seguimiento</a></p>
        </div>";
    }

    private function buildTextBody(array $s): string
    {
        return implode("\n", [
            'Nueva solicitud de cotización',
            'Código: ' . $s['codigo'],
            'Empresa: ' . $s['nombre_empresa'],
            'Contacto: ' . $s['nombre_contacto'],
            'Nómina: ' . $s['tamano_nomina_label'],
            'Estado: ' . ($s['estado_nombre'] ?? 'No especificado'),
            'Teléfono: ' . $s['telefono'],
            'Correo: ' . $s['correo'],
            'Comentarios: ' . ($s['comentarios'] ?: 'Sin comentarios'),
        ]);
    }
}

<?php
/**
 * SMTP Email System for tarhely.hu hosting
 * Simple SMTP implementation without external dependencies
 */

require_once __DIR__ . '/../config.php';

class SMTPEmailer {
    private $conn;
    private $smtp_host;
    private $smtp_port;
    private $smtp_user;
    private $smtp_pass;
    private $from_email;
    private $from_name;

    public function __construct($conn) {
        $this->conn = $conn;

        // SMTP settings from .env
        $this->smtp_host = env('SMTP_HOST', 'smtp.tarhely.hu');
        $this->smtp_port = env('SMTP_PORT', '587');
        $this->smtp_user = env('SMTP_USER', env('ADMIN_EMAIL', 'info@szterszkykrisztian.hu'));
        $this->smtp_pass = env('SMTP_PASS', '');
        $this->from_email = env('ADMIN_EMAIL', 'info@szterszkykrisztian.hu');
        $this->from_name = 'Szterszky Krisztián';
    }

    /**
     * Send email via SMTP
     */
    private function sendSMTP($to, $subject, $body) {
        try {
            error_log("SMTP: Attempting to send email to $to with subject: $subject");

            // Create socket connection (SSL for port 465, plain for 587)
            if ($this->smtp_port == 465) {
                error_log("SMTP: Using SSL connection to {$this->smtp_host}:{$this->smtp_port}");
                $socket = @fsockopen("ssl://" . $this->smtp_host, $this->smtp_port, $errno, $errstr, 30);
            } else {
                error_log("SMTP: Using plain connection to {$this->smtp_host}:{$this->smtp_port}");
                $socket = @fsockopen($this->smtp_host, $this->smtp_port, $errno, $errstr, 30);
            }

            if (!$socket) {
                error_log("SMTP connection failed: $errstr ($errno)");
                return false;
            }

            // Read server response
            $response = fgets($socket, 515);
            error_log("SMTP: Server greeting: " . trim($response));

            // EHLO
            fputs($socket, "EHLO " . $_SERVER['SERVER_NAME'] . "\r\n");
            $response = fgets($socket, 515);

            // Start TLS if port 587 (STARTTLS)
            if ($this->smtp_port == 587) {
                fputs($socket, "STARTTLS\r\n");
                $response = fgets($socket, 515);
                stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

                fputs($socket, "EHLO " . $_SERVER['SERVER_NAME'] . "\r\n");
                $response = fgets($socket, 515);
            }
            // For port 465, SSL is already enabled from the connection

            // AUTH LOGIN
            if (!empty($this->smtp_pass)) {
                error_log("SMTP: Starting AUTH LOGIN");
                fputs($socket, "AUTH LOGIN\r\n");
                $response = fgets($socket, 515);
                error_log("SMTP: AUTH response: " . trim($response));

                fputs($socket, base64_encode($this->smtp_user) . "\r\n");
                $response = fgets($socket, 515);
                error_log("SMTP: Username response: " . trim($response));

                fputs($socket, base64_encode($this->smtp_pass) . "\r\n");
                $response = fgets($socket, 515);
                error_log("SMTP: Password response: " . trim($response));

                if (substr($response, 0, 3) != '235') {
                    error_log("SMTP AUTH failed: $response");
                    fclose($socket);
                    return false;
                }
                error_log("SMTP: AUTH successful");
            }

            // MAIL FROM
            fputs($socket, "MAIL FROM: <" . $this->from_email . ">\r\n");
            $response = fgets($socket, 515);

            // RCPT TO
            fputs($socket, "RCPT TO: <$to>\r\n");
            $response = fgets($socket, 515);

            // DATA
            fputs($socket, "DATA\r\n");
            $response = fgets($socket, 515);

            // Email headers and body
            $headers = "From: " . $this->from_name . " <" . $this->from_email . ">\r\n";
            $headers .= "Reply-To: " . $this->from_email . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "Subject: $subject\r\n";
            $headers .= "\r\n";

            fputs($socket, $headers . $body . "\r\n.\r\n");
            $response = fgets($socket, 515);

            // QUIT
            fputs($socket, "QUIT\r\n");
            fclose($socket);

            error_log("SMTP Email sent successfully to $to");
            return true;

        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fallback to PHP mail() if SMTP fails
     */
    private function sendViaMail($to, $subject, $body) {
        $headers = [];
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-type: text/html; charset=utf-8';
        $headers[] = 'From: ' . $this->from_name . ' <' . $this->from_email . '>';
        $headers[] = 'Reply-To: ' . $this->from_email;

        $success = mail($to, $subject, $body, implode("\r\n", $headers));

        if ($success) {
            error_log("PHP mail() sent successfully to $to");
        } else {
            error_log("PHP mail() failed to $to");
        }

        return $success;
    }

    /**
     * Send email with fallback
     */
    public function sendEmail($to, $subject, $body) {
        // Try SMTP first if credentials are set
        if (!empty($this->smtp_pass)) {
            $smtp_result = $this->sendSMTP($to, $subject, $body);
            if ($smtp_result) {
                return true;
            }
            error_log("SMTP failed, trying PHP mail() fallback");
        }

        // Fallback to PHP mail()
        return $this->sendViaMail($to, $subject, $body);
    }

    /**
     * Get email template from database
     */
    private function getTemplate($template_key) {
        $stmt = $this->conn->prepare("SELECT subject, body FROM appointment_email_templates WHERE template_key = ? AND is_active = 1");
        $stmt->bind_param("s", $template_key);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }

        $stmt->close();
        return null;
    }

    /**
     * Render template with variables
     */
    private function renderTemplate($template, $variables) {
        $output = $template;

        foreach ($variables as $key => $value) {
            $output = str_replace('{{' . $key . '}}', $value, $output);
        }

        foreach ($variables as $key => $value) {
            if (!empty($value)) {
                $output = preg_replace('/\{\{#' . $key . '\}\}(.*?)\{\{\/' . $key . '\}\}/s', '$1', $output);
            } else {
                $output = preg_replace('/\{\{#' . $key . '\}\}(.*?)\{\{\/' . $key . '\}\}/s', '', $output);
            }
        }

        $output = preg_replace('/\{\{#.*?\}\}.*?\{\{\/.*?\}\}/s', '', $output);
        $output = preg_replace('/\{\{.*?\}\}/', '', $output);

        return $output;
    }

    /**
     * Send booking confirmation to client
     */
    public function sendClientConfirmation($appointment_id) {
        error_log("sendClientConfirmation: Starting for appointment ID $appointment_id");

        $stmt = $this->conn->prepare("
            SELECT a.*, s.name as service_name, s.price, s.duration_minutes
            FROM appointments a
            LEFT JOIN appointment_services s ON a.service_id = s.id
            WHERE a.id = ?
        ");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            error_log("sendClientConfirmation: Appointment not found");
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();
        error_log("sendClientConfirmation: Appointment loaded for " . $appointment['client_email']);

        $template = $this->getTemplate('booking_confirmation_client');
        if (!$template) {
            error_log("sendClientConfirmation: Template 'booking_confirmation_client' not found!");
            return false;
        }
        error_log("sendClientConfirmation: Template loaded successfully");

        // Show "waiting for confirmation" message ONLY if the appointment status is pending
        // This ensures admin-created "confirmed" appointments don't show the waiting message
        $is_pending = (isset($appointment['status']) && $appointment['status'] === 'pending');
        $confirmation_required = $is_pending;
        error_log("sendClientConfirmation: Appointment status = " . (isset($appointment['status']) ? $appointment['status'] : 'NULL') . ", confirmation_required = " . ($confirmation_required ? 'yes' : 'no'));

        $variables = [
            'client_name' => $appointment['client_name'],
            'service_name' => $appointment['service_name'],
            'appointment_date' => date('Y. m. d.', strtotime($appointment['appointment_date'])),
            'appointment_time' => date('H:i', strtotime($appointment['appointment_time'])),
            'duration' => $appointment['duration_minutes'],
            'price' => $appointment['price'] ? number_format($appointment['price'], 0, ',', ' ') : '',
            'message' => $appointment['client_message'] ? $appointment['client_message'] : '',
            'confirmation_required' => $confirmation_required ? '1' : ''
        ];

        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        return $this->sendEmail($appointment['client_email'], $subject, $body);
    }

    /**
     * Send notification to admin
     */
    public function sendAdminNotification($appointment_id) {
        error_log("sendAdminNotification: Starting for appointment ID $appointment_id");

        $stmt = $this->conn->prepare("
            SELECT a.*, s.name as service_name, s.duration_minutes
            FROM appointments a
            LEFT JOIN appointment_services s ON a.service_id = s.id
            WHERE a.id = ?
        ");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            error_log("sendAdminNotification: Appointment not found");
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();
        error_log("sendAdminNotification: Appointment loaded");

        $template = $this->getTemplate('booking_notification_admin');
        if (!$template) {
            error_log("sendAdminNotification: Template 'booking_notification_admin' not found!");
            return false;
        }
        error_log("sendAdminNotification: Template loaded successfully");

        $variables = [
            'client_name' => $appointment['client_name'],
            'client_email' => $appointment['client_email'],
            'client_phone' => $appointment['client_phone'] ? $appointment['client_phone'] : 'Nincs megadva',
            'service_name' => $appointment['service_name'],
            'appointment_date' => date('Y. m. d.', strtotime($appointment['appointment_date'])),
            'appointment_time' => date('H:i', strtotime($appointment['appointment_time'])),
            'duration' => $appointment['duration_minutes'],
            'message' => $appointment['client_message'] ? $appointment['client_message'] : 'Nincs üzenet'
        ];

        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        return $this->sendEmail($this->from_email, $subject, $body);
    }

    /**
     * Send booking confirmed email
     */
    public function sendBookingConfirmed($appointment_id) {
        error_log("sendBookingConfirmed: Starting for appointment ID $appointment_id");

        $stmt = $this->conn->prepare("
            SELECT a.*, s.name as service_name
            FROM appointments a
            LEFT JOIN appointment_services s ON a.service_id = s.id
            WHERE a.id = ?
        ");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            error_log("sendBookingConfirmed: Appointment not found");
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();
        error_log("sendBookingConfirmed: Appointment loaded for " . $appointment['client_email']);

        $template = $this->getTemplate('booking_confirmed');
        if (!$template) {
            error_log("sendBookingConfirmed: Template 'booking_confirmed' not found!");
            return false;
        }
        error_log("sendBookingConfirmed: Template loaded successfully");

        $variables = [
            'client_name' => $appointment['client_name'],
            'service_name' => $appointment['service_name'],
            'appointment_date' => date('Y. m. d.', strtotime($appointment['appointment_date'])),
            'appointment_time' => date('H:i', strtotime($appointment['appointment_time']))
        ];

        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        return $this->sendEmail($appointment['client_email'], $subject, $body);
    }

    /**
     * Send booking cancelled email
     */
    public function sendBookingCancelled($appointment_id, $reason = '') {
        error_log("sendBookingCancelled: Starting for appointment ID $appointment_id");

        $stmt = $this->conn->prepare("
            SELECT a.*, s.name as service_name
            FROM appointments a
            LEFT JOIN appointment_services s ON a.service_id = s.id
            WHERE a.id = ?
        ");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            error_log("sendBookingCancelled: Appointment not found");
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();
        error_log("sendBookingCancelled: Appointment loaded for " . $appointment['client_email']);

        $template = $this->getTemplate('booking_cancelled');
        if (!$template) {
            error_log("sendBookingCancelled: Template 'booking_cancelled' not found!");
            return false;
        }
        error_log("sendBookingCancelled: Template loaded successfully");

        $variables = [
            'client_name' => $appointment['client_name'],
            'service_name' => $appointment['service_name'],
            'appointment_date' => date('Y. m. d.', strtotime($appointment['appointment_date'])),
            'appointment_time' => date('H:i', strtotime($appointment['appointment_time'])),
            'reason' => $reason ? $reason : ''
        ];

        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        return $this->sendEmail($appointment['client_email'], $subject, $body);
    }
}
?>

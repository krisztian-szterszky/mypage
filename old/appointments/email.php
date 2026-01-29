<?php
/**
 * Email Notification System for Appointments
 */

require_once __DIR__ . '/../config.php';

class AppointmentEmailer {
    private $conn;
    private $from_email;
    private $from_name;
    private $admin_email;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->from_email = env('ADMIN_EMAIL', 'info@szterszkykrisztian.hu');
        $this->from_name = 'Szterszky Krisztián';
        $this->admin_email = env('ADMIN_EMAIL', 'info@szterszkykrisztian.hu');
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
     * Render template with variables (simple Mustache-like syntax)
     */
    private function renderTemplate($template, $variables) {
        $output = $template;

        // Replace simple variables {{variable}}
        foreach ($variables as $key => $value) {
            $output = str_replace('{{' . $key . '}}', $value, $output);
        }

        // Handle conditional blocks {{#variable}}...{{/variable}}
        foreach ($variables as $key => $value) {
            if (!empty($value)) {
                // Show block if variable exists
                $output = preg_replace('/\{\{#' . $key . '\}\}(.*?)\{\{\/' . $key . '\}\}/s', '$1', $output);
            } else {
                // Remove block if variable is empty
                $output = preg_replace('/\{\{#' . $key . '\}\}(.*?)\{\{\/' . $key . '\}\}/s', '', $output);
            }
        }

        // Clean up any remaining template tags
        $output = preg_replace('/\{\{#.*?\}\}.*?\{\{\/.*?\}\}/s', '', $output);
        $output = preg_replace('/\{\{.*?\}\}/', '', $output);

        return $output;
    }

    /**
     * Send email using PHP mail()
     */
    private function sendEmail($to, $subject, $body) {
        $headers = [];
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-type: text/html; charset=utf-8';
        $headers[] = 'From: ' . $this->from_name . ' <' . $this->from_email . '>';
        $headers[] = 'Reply-To: ' . $this->from_email;
        $headers[] = 'X-Mailer: PHP/' . phpversion();

        $success = mail($to, $subject, $body, implode("\r\n", $headers));

        // Log email attempt
        error_log("Email sent to $to: " . ($success ? 'SUCCESS' : 'FAILED') . " - Subject: $subject");

        return $success;
    }

    /**
     * Send booking confirmation to client
     */
    public function sendClientConfirmation($appointment_id) {
        // Get appointment details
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
            error_log("Appointment not found: $appointment_id");
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();

        // Get template
        $template = $this->getTemplate('booking_confirmation_client');
        if (!$template) {
            error_log("Email template 'booking_confirmation_client' not found");
            return false;
        }

        // Check if confirmation required
        $settings_stmt = $this->conn->prepare("SELECT setting_value FROM appointment_settings WHERE setting_key = 'confirmation_required'");
        $settings_stmt->execute();
        $settings_result = $settings_stmt->get_result();
        $confirmation_required = ($settings_result->num_rows > 0 && $settings_result->fetch_assoc()['setting_value'] === '1');
        $settings_stmt->close();

        // Prepare variables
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

        // Render template
        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        // Send email
        return $this->sendEmail($appointment['client_email'], $subject, $body);
    }

    /**
     * Send notification to admin about new booking
     */
    public function sendAdminNotification($appointment_id) {
        // Get appointment details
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
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();

        // Get template
        $template = $this->getTemplate('booking_notification_admin');
        if (!$template) {
            error_log("Email template 'booking_notification_admin' not found");
            return false;
        }

        // Prepare variables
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

        // Render template
        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        // Send email to admin
        return $this->sendEmail($this->admin_email, $subject, $body);
    }

    /**
     * Send confirmation email when admin confirms booking
     */
    public function sendBookingConfirmed($appointment_id) {
        // Get appointment details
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
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();

        // Get template
        $template = $this->getTemplate('booking_confirmed');
        if (!$template) {
            return false;
        }

        // Prepare variables
        $variables = [
            'client_name' => $appointment['client_name'],
            'service_name' => $appointment['service_name'],
            'appointment_date' => date('Y. m. d.', strtotime($appointment['appointment_date'])),
            'appointment_time' => date('H:i', strtotime($appointment['appointment_time']))
        ];

        // Render template
        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        // Send email
        return $this->sendEmail($appointment['client_email'], $subject, $body);
    }

    /**
     * Send cancellation email
     */
    public function sendBookingCancelled($appointment_id, $reason = '') {
        // Get appointment details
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
            return false;
        }

        $appointment = $result->fetch_assoc();
        $stmt->close();

        // Get template
        $template = $this->getTemplate('booking_cancelled');
        if (!$template) {
            return false;
        }

        // Prepare variables
        $variables = [
            'client_name' => $appointment['client_name'],
            'service_name' => $appointment['service_name'],
            'appointment_date' => date('Y. m. d.', strtotime($appointment['appointment_date'])),
            'appointment_time' => date('H:i', strtotime($appointment['appointment_time'])),
            'reason' => $reason ? $reason : ''
        ];

        // Render template
        $subject = $this->renderTemplate($template['subject'], $variables);
        $body = $this->renderTemplate($template['body'], $variables);

        // Send email
        return $this->sendEmail($appointment['client_email'], $subject, $body);
    }
}
?>

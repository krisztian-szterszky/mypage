<?php
// Secure session configuration
ini_set('session.cookie_httponly', 1);
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../config.php';
$conn = getDatabase();

$message = '';
$error = '';
$preview_html = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $template_id = (int)$_POST['template_id'];
        $subject = trim($_POST['subject'] ?? '');
        $body = $_POST['body'] ?? ''; // Don't trim body, preserve formatting

        if (empty($subject) || empty($body)) {
            $error = "A tárgy és a törzs mező nem lehet üres!";
        } else {
            $stmt = $conn->prepare("UPDATE appointment_email_templates SET subject = ?, body = ? WHERE id = ?");
            $stmt->bind_param("ssi", $subject, $body, $template_id);

            if ($stmt->execute()) {
                $message = "Email sablon sikeresen frissítve!";
            } else {
                $error = "Hiba történt a mentés során: " . $stmt->error;
            }
            $stmt->close();
        }
    } elseif ($action === 'preview') {
        $subject = trim($_POST['subject'] ?? '');
        $body = $_POST['body'] ?? '';
        $template_key = $_POST['template_key'] ?? '';

        // Sample data for preview
        $sample_data = [
            'client_name' => 'Kiss János',
            'client_email' => 'kissjanos@example.com',
            'client_phone' => '+36 20 123 4567',
            'service_name' => 'Online Konzultáció - Virtuális Asszisztens',
            'appointment_date' => date('Y. m. d.', strtotime('+7 days')),
            'appointment_time' => '14:00',
            'duration' => '60',
            'price' => '15 000',
            'message' => 'Ez egy minta üzenet az ügyféltől.',
            'reason' => 'Időpont ütközés miatt',
            'confirmation_required' => '1'
        ];

        // Simple template rendering
        $preview_subject = $subject;
        $preview_body = $body;

        foreach ($sample_data as $key => $value) {
            $preview_subject = str_replace('{{' . $key . '}}', $value, $preview_subject);
            $preview_body = str_replace('{{' . $key . '}}', $value, $preview_body);
        }

        // Handle conditional blocks {{#variable}}...{{/variable}}
        foreach ($sample_data as $key => $value) {
            if (!empty($value)) {
                $preview_body = preg_replace('/\{\{#' . $key . '\}\}(.*?)\{\{\/' . $key . '\}\}/s', '$1', $preview_body);
            } else {
                $preview_body = preg_replace('/\{\{#' . $key . '\}\}(.*?)\{\{\/' . $key . '\}\}/s', '', $preview_body);
            }
        }

        // Remove any remaining conditional blocks
        $preview_body = preg_replace('/\{\{#.*?\}\}.*?\{\{\/.*?\}\}/s', '', $preview_body);
        $preview_body = preg_replace('/\{\{.*?\}\}/', '', $preview_body);

        $preview_html = $preview_body;
    }
}

// Get edit template if requested
$edit_template = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM appointment_email_templates WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_template = $result->fetch_assoc();
    $stmt->close();
}

// Get all templates
$templates_result = $conn->query("SELECT * FROM appointment_email_templates ORDER BY template_key");
$templates = [];
while ($row = $templates_result->fetch_assoc()) {
    $templates[] = $row;
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Sablonok - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .templates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        .template-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        .template-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .template-card h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .template-card .template-key {
            color: #7f8c8d;
            font-size: 0.85rem;
            font-family: monospace;
            background: #ecf0f1;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 15px;
        }
        .template-card .btn-edit {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .template-card .btn-edit:hover {
            background: #2980b9;
        }
        .editor-container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin: 30px 0;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        .form-group input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1rem;
        }
        .form-group textarea {
            width: 100%;
            min-height: 400px;
            padding: 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        .variables-help {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .variables-help h4 {
            color: #1976d2;
            margin-bottom: 10px;
        }
        .variable-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        .variable-item {
            background: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.85rem;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #27ae60;
            color: white;
        }
        .btn-primary:hover {
            background: #229954;
        }
        .btn-secondary {
            background: #3498db;
            color: white;
        }
        .btn-secondary:hover {
            background: #2980b9;
        }
        .btn-back {
            background: #95a5a6;
            color: white;
        }
        .btn-back:hover {
            background: #7f8c8d;
        }
        .preview-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            overflow-y: auto;
        }
        .preview-modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }
        .preview-content {
            background: white;
            max-width: 900px;
            width: 100%;
            border-radius: 12px;
            padding: 30px;
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }
        .preview-close {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #e74c3c;
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
        }
        .preview-subject {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .preview-subject strong {
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-user-shield"></i>
            <h2>Admin Panel</h2>
        </div>

        <nav class="sidebar-nav">
            <a href="../dashboard.php" class="nav-item">
                <i class="fas fa-home"></i>
                Dashboard
            </a>
            <a href="list.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                Időpontfoglalások
            </a>
            <a href="create.php" class="nav-item">
                <i class="fas fa-plus-circle"></i>
                Új Foglalás
            </a>
            <a href="services.php" class="nav-item">
                <i class="fas fa-briefcase"></i>
                Szolgáltatások
            </a>
            <a href="settings.php" class="nav-item">
                <i class="fas fa-cog"></i>
                Beállítások
            </a>
            <a href="email_templates.php" class="nav-item active">
                <i class="fas fa-envelope"></i>
                Email Sablonok
            </a>
            <a href="test_email.php" class="nav-item">
                <i class="fas fa-envelope-open-text"></i>
                Email Teszt
            </a>
            <a href="../logout.php" class="nav-item">
                <i class="fas fa-sign-out-alt"></i>
                Kijelentkezés
            </a>
        </nav>

        <div class="sidebar-footer">
            <p>Bejelentkezve mint:</p>
            <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <header class="content-header">
            <h1>
                <i class="fas fa-envelope"></i>
                Email Sablonok Szerkesztése
            </h1>
            <p>Testre szabhatod az automatikus email értesítések tartalmát</p>
        </header>

        <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <?php if ($edit_template): ?>
        <!-- Edit Mode -->
        <div class="editor-container">
            <h2>
                <i class="fas fa-edit"></i>
                <?php echo htmlspecialchars($edit_template['template_name']); ?>
            </h2>
            <p style="color: #7f8c8d; margin-bottom: 20px;">
                <code><?php echo htmlspecialchars($edit_template['template_key']); ?></code>
            </p>

            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="template_id" value="<?php echo $edit_template['id']; ?>">
                <input type="hidden" name="template_key" value="<?php echo htmlspecialchars($edit_template['template_key']); ?>">

                <div class="form-group">
                    <label for="subject">
                        <i class="fas fa-heading"></i> Email Tárgy
                    </label>
                    <input type="text" id="subject" name="subject" required
                           value="<?php echo htmlspecialchars($edit_template['subject']); ?>">
                </div>

                <div class="variables-help">
                    <h4><i class="fas fa-code"></i> Használható Változók</h4>
                    <p>Ezeket a változókat használhatod a tárgy és törzs mezőben:</p>
                    <div class="variable-list">
                        <div class="variable-item">{{client_name}}</div>
                        <div class="variable-item">{{client_email}}</div>
                        <div class="variable-item">{{client_phone}}</div>
                        <div class="variable-item">{{service_name}}</div>
                        <div class="variable-item">{{appointment_date}}</div>
                        <div class="variable-item">{{appointment_time}}</div>
                        <div class="variable-item">{{duration}}</div>
                        <div class="variable-item">{{price}}</div>
                        <div class="variable-item">{{message}}</div>
                        <div class="variable-item">{{reason}}</div>
                    </div>
                    <p style="margin-top: 15px;"><strong>Feltételes blokkok:</strong></p>
                    <p><code>{{#price}}...{{/price}}</code> - Csak akkor jelenik meg, ha a price nem üres</p>
                    <p><code>{{#message}}...{{/message}}</code> - Csak akkor jelenik meg, ha van üzenet</p>
                </div>

                <div class="form-group">
                    <label for="body">
                        <i class="fas fa-file-code"></i> Email Törzs (HTML)
                    </label>
                    <textarea id="body" name="body" required><?php echo htmlspecialchars($edit_template['body']); ?></textarea>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Mentés
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="previewEmail()">
                        <i class="fas fa-eye"></i> Előnézet
                    </button>
                    <a href="email_templates.php" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Vissza
                    </a>
                </div>
            </form>
        </div>
        <?php else: ?>
        <!-- List Mode -->
        <div class="templates-grid">
            <?php foreach ($templates as $template): ?>
            <div class="template-card">
                <h3><?php echo htmlspecialchars($template['template_name']); ?></h3>
                <div class="template-key"><?php echo htmlspecialchars($template['template_key']); ?></div>
                <p style="color: #7f8c8d; font-size: 0.9rem; margin-bottom: 15px;">
                    <strong>Tárgy:</strong> <?php echo htmlspecialchars(substr($template['subject'], 0, 50)); ?>...
                </p>
                <a href="email_templates.php?edit=<?php echo $template['id']; ?>" class="btn-edit">
                    <i class="fas fa-edit"></i> Szerkesztés
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>

    <!-- Preview Modal -->
    <div id="previewModal" class="preview-modal">
        <div class="preview-content">
            <button class="preview-close" onclick="closePreview()">
                <i class="fas fa-times"></i>
            </button>
            <h2><i class="fas fa-eye"></i> Email Előnézet</h2>
            <div class="preview-subject" id="previewSubject"></div>
            <div id="previewBody"></div>
        </div>
    </div>

    <script>
        function previewEmail() {
            const form = document.getElementById('editForm');
            const formData = new FormData(form);
            formData.set('action', 'preview');

            fetch('email_templates.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(html => {
                // Parse the response to extract preview content
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                // Create preview content
                const subject = formData.get('subject');
                document.getElementById('previewSubject').innerHTML = '<strong>Tárgy:</strong> ' + subject;

                // For body, we'll use the current textarea content with sample data
                let body = formData.get('body');

                // Sample data
                const sampleData = {
                    'client_name': 'Kiss János',
                    'client_email': 'kissjanos@example.com',
                    'client_phone': '+36 20 123 4567',
                    'service_name': 'Online Konzultáció - Virtuális Asszisztens',
                    'appointment_date': new Date(Date.now() + 7*24*60*60*1000).toLocaleDateString('hu-HU'),
                    'appointment_time': '14:00',
                    'duration': '60',
                    'price': '15 000',
                    'message': 'Ez egy minta üzenet az ügyféltől.',
                    'reason': 'Időpont ütközés miatt'
                };

                // Replace variables
                for (let key in sampleData) {
                    body = body.replaceAll('{{' + key + '}}', sampleData[key]);
                }

                // Handle conditional blocks (simple version for preview)
                body = body.replace(/\{\{#price\}\}(.*?)\{\{\/price\}\}/gs, '$1');
                body = body.replace(/\{\{#message\}\}(.*?)\{\{\/message\}\}/gs, '$1');
                body = body.replace(/\{\{#reason\}\}(.*?)\{\{\/reason\}\}/gs, '$1');
                body = body.replace(/\{\{#confirmation_required\}\}(.*?)\{\{\/confirmation_required\}\}/gs, '');

                document.getElementById('previewBody').innerHTML = body;
                document.getElementById('previewModal').classList.add('active');
            });
        }

        function closePreview() {
            document.getElementById('previewModal').classList.remove('active');
        }

        // Close preview on outside click
        document.getElementById('previewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePreview();
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>

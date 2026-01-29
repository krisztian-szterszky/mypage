<?php
/**
 * Email Templates Installer
 * Futtatsd ezt a fájlt böngészőben: https://szterszkykrisztian.hu/install_templates.php
 */

require_once 'config.php';

function getDatabase() {
    $db_host = env('DB_HOST', 'localhost');
    $db_user = env('DB_USER', 'root');
    $db_pass = env('DB_PASS', '');
    $db_name = env('DB_NAME', 'szterszky_website');

    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
    return $conn;
}

$conn = getDatabase();
$messages = [];
$errors = [];

// Check if table exists
$table_check = $conn->query("SHOW TABLES LIKE 'appointment_email_templates'");

if ($table_check->num_rows == 0) {
    // Create table
    $create_sql = "CREATE TABLE appointment_email_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        template_key VARCHAR(100) NOT NULL UNIQUE,
        template_name VARCHAR(200) NOT NULL,
        subject VARCHAR(500) NOT NULL,
        body TEXT NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_template_key (template_key),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if ($conn->query($create_sql)) {
        $messages[] = "✓ Tábla létrehozva: appointment_email_templates";
    } else {
        $errors[] = "✗ Tábla létrehozási hiba: " . $conn->error;
    }
} else {
    $messages[] = "✓ Tábla már létezik: appointment_email_templates";

    // Clear existing templates
    $conn->query("DELETE FROM appointment_email_templates");
    $messages[] = "✓ Meglévő sablonok törölve";
}

// Insert templates
$templates = [
    [
        'key' => 'booking_confirmation_client',
        'name' => 'Ügyfél - Foglalás visszaigazolás',
        'subject' => 'Időpontfoglalás visszaigazolás - {{service_name}}',
        'body' => '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;line-height:1.6;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.header{background:#3498db;color:white;padding:20px;text-align:center;border-radius:10px 10px 0 0}.content{background:#f9f9f9;padding:30px;border-radius:0 0 10px 10px}.info-box{background:white;padding:20px;margin:20px 0;border-radius:8px;border-left:4px solid #3498db}.footer{text-align:center;margin-top:30px;color:#666;font-size:0.9em}.highlight{color:#3498db;font-weight:bold}</style></head>
<body><div class="container"><div class="header"><h1>Időpontfoglalás Rögzítve</h1></div><div class="content"><p>Kedves <strong>{{client_name}}</strong>!</p><p>Köszönjük az időpontfoglalást! Az alábbi foglalásod sikeresen rögzítettük:</p><div class="info-box"><p><strong>Szolgáltatás:</strong> {{service_name}}</p><p><strong>Időpont:</strong> <span class="highlight">{{appointment_date}} {{appointment_time}}</span></p><p><strong>Időtartam:</strong> {{duration}} perc</p>{{#price}}<p><strong>Díj:</strong> {{price}} Ft</p>{{/price}}{{#message}}<p><strong>Üzeneted:</strong> {{message}}</p>{{/message}}</div>{{#confirmation_required}}<p><strong>Fontos:</strong> Az időpontod még <span class="highlight">megerősítésre vár</span>. Hamarosan e-mailt kapsz a végleges visszaigazolásról.</p>{{/confirmation_required}}<p>Ha bármilyen kérdésed van, vagy változtatni szeretnél az időponton, keress minket bizalommal!</p><p>Üdvözlettel,<br><strong>Szterszky Krisztián</strong><br>Virtuális Asszisztens & Webfejlesztő</p></div><div class="footer"><p>Ez egy automatikus értesítő e-mail.</p></div></div></body></html>'
    ],
    [
        'key' => 'booking_notification_admin',
        'name' => 'Admin - Új foglalás értesítés',
        'subject' => 'Új időpontfoglalás: {{service_name}} - {{client_name}}',
        'body' => '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;line-height:1.6;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.header{background:#e74c3c;color:white;padding:20px;text-align:center;border-radius:10px 10px 0 0}.content{background:#f9f9f9;padding:30px;border-radius:0 0 10px 10px}.info-box{background:white;padding:20px;margin:20px 0;border-radius:8px;border-left:4px solid #e74c3c}.highlight{color:#e74c3c;font-weight:bold}</style></head>
<body><div class="container"><div class="header"><h1>Új Időpontfoglalás</h1></div><div class="content"><p>Új foglalás érkezett az időpontfoglalási rendszeren keresztül:</p><div class="info-box"><h3>Ügyfél adatai:</h3><p><strong>Név:</strong> {{client_name}}</p><p><strong>Email:</strong> {{client_email}}</p><p><strong>Telefon:</strong> {{client_phone}}</p><h3>Foglalás részletei:</h3><p><strong>Szolgáltatás:</strong> {{service_name}}</p><p><strong>Időpont:</strong> <span class="highlight">{{appointment_date}} {{appointment_time}}</span></p><p><strong>Időtartam:</strong> {{duration}} perc</p>{{#message}}<h3>Ügyfél üzenete:</h3><p style="background:#fff3cd;padding:15px;border-radius:5px;">{{message}}</p>{{/message}}</div><p><a href="https://szterszkykrisztian.hu/admin/appointments/list.php" style="display:inline-block;background:#e74c3c;color:white;padding:12px 30px;text-decoration:none;border-radius:5px;margin-top:10px;">Foglalások Kezelése</a></p></div></div></body></html>'
    ],
    [
        'key' => 'booking_confirmed',
        'name' => 'Foglalás megerősítve',
        'subject' => 'Időpontod megerősítve - {{service_name}}',
        'body' => '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;line-height:1.6;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.header{background:#27ae60;color:white;padding:20px;text-align:center;border-radius:10px 10px 0 0}.content{background:#f9f9f9;padding:30px;border-radius:0 0 10px 10px}.info-box{background:white;padding:20px;margin:20px 0;border-radius:8px;border-left:4px solid #27ae60}.highlight{color:#27ae60;font-weight:bold}</style></head>
<body><div class="container"><div class="header"><h1>Időpontod Megerősítve</h1></div><div class="content"><p>Kedves <strong>{{client_name}}</strong>!</p><p>Örömmel értesítünk, hogy az időpontod <span class="highlight">megerősítésre került</span>!</p><div class="info-box"><p><strong>Szolgáltatás:</strong> {{service_name}}</p><p><strong>Időpont:</strong> <span class="highlight">{{appointment_date}} {{appointment_time}}</span></p></div><p>Várunk szeretettel! Ha bármilyen kérdésed van, keress minket bizalommal.</p><p>Üdvözlettel,<br><strong>Szterszky Krisztián</strong></p></div></div></body></html>'
    ],
    [
        'key' => 'booking_cancelled',
        'name' => 'Foglalás lemondva',
        'subject' => 'Időpont lemondva - {{service_name}}',
        'body' => '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;line-height:1.6;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.header{background:#95a5a6;color:white;padding:20px;text-align:center;border-radius:10px 10px 0 0}.content{background:#f9f9f9;padding:30px;border-radius:0 0 10px 10px}.info-box{background:white;padding:20px;margin:20px 0;border-radius:8px;border-left:4px solid #95a5a6}</style></head>
<body><div class="container"><div class="header"><h1>Időpont Lemondva</h1></div><div class="content"><p>Kedves <strong>{{client_name}}</strong>!</p><p>Tájékoztatunk, hogy az alábbi időpontod lemondásra került:</p><div class="info-box"><p><strong>Szolgáltatás:</strong> {{service_name}}</p><p><strong>Időpont:</strong> {{appointment_date}} {{appointment_time}}</p>{{#reason}}<p><strong>Lemondás oka:</strong> {{reason}}</p>{{/reason}}</div><p>Ha szeretnél új időpontot foglalni, keress minket bizalommal!</p><p>Üdvözlettel,<br><strong>Szterszky Krisztián</strong></p></div></div></body></html>'
    ]
];

$stmt = $conn->prepare("INSERT INTO appointment_email_templates (template_key, template_name, subject, body, is_active) VALUES (?, ?, ?, ?, 1)");

foreach ($templates as $template) {
    $stmt->bind_param("ssss", $template['key'], $template['name'], $template['subject'], $template['body']);

    if ($stmt->execute()) {
        $messages[] = "✓ Sablon importálva: " . $template['name'];
    } else {
        $errors[] = "✗ Hiba: " . $template['name'] . " - " . $stmt->error;
    }
}

$stmt->close();

// Check final count
$count_result = $conn->query("SELECT COUNT(*) as count FROM appointment_email_templates");
$count = $count_result->fetch_assoc()['count'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>Email Sablonok Telepítése</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #3498db; padding-bottom: 10px; }
        .success { color: #27ae60; padding: 10px; margin: 5px 0; background: #d4edda; border-radius: 5px; }
        .error { color: #e74c3c; padding: 10px; margin: 5px 0; background: #f8d7da; border-radius: 5px; }
        .final { background: #3498db; color: white; padding: 20px; margin-top: 20px; border-radius: 8px; text-align: center; font-size: 1.2em; }
        a { color: #3498db; text-decoration: none; }
    </style>
</head>
<body>
    <div class="box">
        <h1>📧 Email Sablonok Telepítése</h1>

        <?php foreach ($messages as $msg): ?>
            <div class="success"><?php echo $msg; ?></div>
        <?php endforeach; ?>

        <?php foreach ($errors as $err): ?>
            <div class="error"><?php echo $err; ?></div>
        <?php endforeach; ?>

        <div class="final">
            🎉 Telepítés kész! <br>
            <strong><?php echo $count; ?> email sablon</strong> sikeresen importálva!
        </div>

        <p style="margin-top: 30px; text-align: center;">
            <a href="check_database.php">→ Adatbázis Ellenőrzése</a> |
            <a href="test_booking_email.php">→ Email Teszt</a>
        </p>
    </div>
</body>
</html>

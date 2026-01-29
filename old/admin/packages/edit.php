<?php
session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../auth.php';

checkAdminAuth();

$conn = getDatabase();

$package_id = isset($_GET['id']) ? intval($_GET['id']) : null;
$is_edit = $package_id !== null;

// Load package data if editing
$package = null;
$features = [];

if ($is_edit) {
    $stmt = $conn->prepare("SELECT * FROM service_packages WHERE id = ?");
    $stmt->bind_param("i", $package_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        header('Location: list.php');
        exit;
    }

    $package = $result->fetch_assoc();
    $stmt->close();

    // Load features
    $stmt = $conn->prepare("SELECT * FROM service_features WHERE package_id = ? ORDER BY sort_order ASC");
    $stmt->bind_param("i", $package_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $features[] = $row;
    }

    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_edit ? 'Csomag Szerkesztése' : 'Új Csomag' ?> - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-section h2 {
            color: #28313A;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #F4D740;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #28313A;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #F4D740;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
        }

        .features-section {
            margin-top: 30px;
        }

        .feature-item {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 2px solid #eee;
            position: relative;
        }

        .feature-item.removing {
            opacity: 0.5;
            pointer-events: none;
        }

        .feature-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .feature-header h4 {
            color: #28313A;
            margin: 0;
        }

        .btn-remove-feature {
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            transition: background 0.3s;
        }

        .btn-remove-feature:hover {
            background: #c0392b;
        }

        .btn-add-feature {
            background: #27ae60;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
        }

        .btn-add-feature:hover {
            background: #229954;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        .btn-primary, .btn-secondary {
            padding: 15px 30px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #28313A;
            color: #F4D740;
        }

        .btn-primary:hover {
            background: #1a1f25;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .help-text {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1>
                <i class="fas fa-<?= $is_edit ? 'edit' : 'plus' ?>"></i>
                <?= $is_edit ? 'Csomag Szerkesztése' : 'Új Csomag Létrehozása' ?>
            </h1>
            <a href="list.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Vissza a listához</a>
        </div>

        <form id="package-form" method="POST" action="save.php">
            <?php if ($is_edit): ?>
                <input type="hidden" name="package_id" value="<?= $package_id ?>">
            <?php endif; ?>

            <!-- Basic Information -->
            <div class="form-section">
                <h2><i class="fas fa-info-circle"></i> Alapadatok</h2>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="category">Kategória *</label>
                        <select name="category" id="category" required>
                            <option value="">-- Válassz kategóriát --</option>
                            <option value="VA" <?= ($package['category'] ?? '') === 'VA' ? 'selected' : '' ?>>Virtuális Asszisztencia</option>
                            <option value="WordPress_Website" <?= ($package['category'] ?? '') === 'WordPress_Website' ? 'selected' : '' ?>>WordPress Weboldal</option>
                            <option value="WordPress_Webshop" <?= ($package['category'] ?? '') === 'WordPress_Webshop' ? 'selected' : '' ?>>WordPress Webshop</option>
                            <option value="Landing_Page" <?= ($package['category'] ?? '') === 'Landing_Page' ? 'selected' : '' ?>>Landing Page</option>
                            <option value="Custom_Website" <?= ($package['category'] ?? '') === 'Custom_Website' ? 'selected' : '' ?>>Egyedi Weboldal</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="tier">Szint *</label>
                        <select name="tier" id="tier" required>
                            <option value="">-- Válassz szintet --</option>
                            <option value="light" <?= ($package['tier'] ?? '') === 'light' ? 'selected' : '' ?>>Light</option>
                            <option value="medium" <?= ($package['tier'] ?? '') === 'medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="premium" <?= ($package['tier'] ?? '') === 'premium' ? 'selected' : '' ?>>Premium</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sort_order">Sorrend</label>
                        <input type="number" name="sort_order" id="sort_order" value="<?= htmlspecialchars($package['sort_order'] ?? '0') ?>">
                        <div class="help-text">Alacsonyabb szám = előrébb jelenik meg</div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="title">Cím *</label>
                    <input type="text" name="title" id="title" required value="<?= htmlspecialchars($package['title'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="subtitle">Alcím</label>
                    <input type="text" name="subtitle" id="subtitle" value="<?= htmlspecialchars($package['subtitle'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="description">Leírás</label>
                    <textarea name="description" id="description"><?= htmlspecialchars($package['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="highlight_badge">Kiemelő Badge (opcionális)</label>
                    <input type="text" name="highlight_badge" id="highlight_badge" value="<?= htmlspecialchars($package['highlight_badge'] ?? '') ?>" placeholder="pl. Legnépszerűbb">
                </div>
            </div>

            <!-- Pricing -->
            <div class="form-section">
                <h2><i class="fas fa-dollar-sign"></i> Árazás</h2>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="price">Ár *</label>
                        <input type="number" step="0.01" name="price" id="price" required value="<?= htmlspecialchars($package['price'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="price_unit">Ár egység</label>
                        <input type="text" name="price_unit" id="price_unit" value="<?= htmlspecialchars($package['price_unit'] ?? 'Ft') ?>">
                        <div class="help-text">pl. Ft, Ft/hó, Ft/óra</div>
                    </div>

                    <div class="form-group">
                        <label for="price_period">Ár periódus</label>
                        <input type="text" name="price_period" id="price_period" value="<?= htmlspecialchars($package['price_period'] ?? '') ?>">
                        <div class="help-text">pl. havi, projekt, egyszeri</div>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="hours_included">Tartalmazott órák (VA csomagoknál)</label>
                        <input type="number" name="hours_included" id="hours_included" value="<?= htmlspecialchars($package['hours_included'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="project_duration">Projekt időtartam</label>
                        <input type="text" name="project_duration" id="project_duration" value="<?= htmlspecialchars($package['project_duration'] ?? '') ?>">
                        <div class="help-text">pl. 2-3 hét</div>
                    </div>
                </div>
            </div>

            <!-- Status and Featured -->
            <div class="form-section">
                <h2><i class="fas fa-cog"></i> Beállítások</h2>

                <div class="checkbox-group">
                    <input type="checkbox" name="is_active" id="is_active" value="1" <?= ($package['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <label for="is_active">Aktív (megjelenik a weboldalon)</label>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="is_featured" id="is_featured" value="1" <?= ($package['is_featured'] ?? 0) ? 'checked' : '' ?>>
                    <label for="is_featured">Kiemelt csomag</label>
                </div>
            </div>

            <!-- Features -->
            <div class="form-section features-section">
                <h2><i class="fas fa-list-check"></i> Funkciók / Jellemzők</h2>

                <div id="features-container">
                    <?php if (!empty($features)): ?>
                        <?php foreach ($features as $index => $feature): ?>
                            <div class="feature-item" data-index="<?= $index ?>">
                                <div class="feature-header">
                                    <h4>Funkció #<?= $index + 1 ?></h4>
                                    <button type="button" class="btn-remove-feature" onclick="removeFeature(this)">
                                        <i class="fas fa-trash"></i> Törlés
                                    </button>
                                </div>

                                <input type="hidden" name="features[<?= $index ?>][id]" value="<?= $feature['id'] ?>">

                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Szekció név</label>
                                        <input type="text" name="features[<?= $index ?>][section_name]" value="<?= htmlspecialchars($feature['section_name']) ?>">
                                        <div class="help-text">pl. ALAPSZOLGÁLTATÁSOK</div>
                                    </div>

                                    <div class="form-group">
                                        <label>Sorrend</label>
                                        <input type="number" name="features[<?= $index ?>][sort_order]" value="<?= htmlspecialchars($feature['sort_order']) ?>">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Funkció neve *</label>
                                    <input type="text" name="features[<?= $index ?>][feature_name]" required value="<?= htmlspecialchars($feature['feature_name']) ?>">
                                </div>

                                <div class="form-group">
                                    <label>Funkció értéke / részletei</label>
                                    <input type="text" name="features[<?= $index ?>][feature_value]" value="<?= htmlspecialchars($feature['feature_value']) ?>">
                                </div>

                                <div class="checkbox-group">
                                    <input type="checkbox" name="features[<?= $index ?>][is_included]" value="1" <?= $feature['is_included'] ? 'checked' : '' ?>>
                                    <label>Benne van a csomagban</label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <button type="button" class="btn-add-feature" onclick="addFeature()">
                    <i class="fas fa-plus"></i> Új Funkció Hozzáadása
                </button>
            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <a href="list.php" class="btn-secondary">
                    <i class="fas fa-times"></i> Mégse
                </a>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> <?= $is_edit ? 'Mentés' : 'Létrehozás' ?>
                </button>
            </div>
        </form>
    </div>

    <script>
        let featureIndex = <?= count($features) ?>;

        function addFeature() {
            const container = document.getElementById('features-container');

            const featureHtml = `
                <div class="feature-item" data-index="${featureIndex}">
                    <div class="feature-header">
                        <h4>Funkció #${featureIndex + 1}</h4>
                        <button type="button" class="btn-remove-feature" onclick="removeFeature(this)">
                            <i class="fas fa-trash"></i> Törlés
                        </button>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Szekció név</label>
                            <input type="text" name="features[${featureIndex}][section_name]" value="">
                            <div class="help-text">pl. ALAPSZOLGÁLTATÁSOK</div>
                        </div>

                        <div class="form-group">
                            <label>Sorrend</label>
                            <input type="number" name="features[${featureIndex}][sort_order]" value="0">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Funkció neve *</label>
                        <input type="text" name="features[${featureIndex}][feature_name]" required>
                    </div>

                    <div class="form-group">
                        <label>Funkció értéke / részletei</label>
                        <input type="text" name="features[${featureIndex}][feature_value]">
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" name="features[${featureIndex}][is_included]" value="1" checked>
                        <label>Benne van a csomagban</label>
                    </div>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', featureHtml);
            featureIndex++;
        }

        function removeFeature(button) {
            if (confirm('Biztosan törlöd ezt a funkciót?')) {
                const featureItem = button.closest('.feature-item');
                featureItem.classList.add('removing');
                setTimeout(() => {
                    featureItem.remove();
                }, 300);
            }
        }
    </script>
</body>
</html>

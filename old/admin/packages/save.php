<?php
session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../auth.php';

checkAdminAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: list.php');
    exit;
}

$conn = getDatabase();

try {
    // Begin transaction
    $conn->begin_transaction();

    $package_id = isset($_POST['package_id']) ? intval($_POST['package_id']) : null;
    $is_edit = $package_id !== null;

    // Sanitize and validate input
    $category = trim($_POST['category']);
    $tier = trim($_POST['tier']);
    $title = trim($_POST['title']);
    $subtitle = trim($_POST['subtitle'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price']);
    $price_unit = trim($_POST['price_unit'] ?? 'Ft');
    $price_period = trim($_POST['price_period'] ?? '');
    $hours_included = !empty($_POST['hours_included']) ? intval($_POST['hours_included']) : null;
    $project_duration = trim($_POST['project_duration'] ?? '');
    $highlight_badge = trim($_POST['highlight_badge'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $sort_order = intval($_POST['sort_order'] ?? 0);

    // Validation
    if (empty($category) || empty($tier) || empty($title) || $price <= 0) {
        throw new Exception('Kötelező mezők kitöltése szükséges!');
    }

    if ($is_edit) {
        // Update existing package
        $stmt = $conn->prepare("
            UPDATE service_packages SET
                category = ?,
                tier = ?,
                title = ?,
                subtitle = ?,
                price = ?,
                price_unit = ?,
                price_period = ?,
                hours_included = ?,
                project_duration = ?,
                description = ?,
                highlight_badge = ?,
                is_active = ?,
                is_featured = ?,
                sort_order = ?,
                updated_at = NOW()
            WHERE id = ?
        ");

        $stmt->bind_param(
            "ssssdssisssiiii",
            $category,
            $tier,
            $title,
            $subtitle,
            $price,
            $price_unit,
            $price_period,
            $hours_included,
            $project_duration,
            $description,
            $highlight_badge,
            $is_active,
            $is_featured,
            $sort_order,
            $package_id
        );

        $stmt->execute();
        $stmt->close();

        // Delete existing features
        $stmt = $conn->prepare("DELETE FROM service_features WHERE package_id = ?");
        $stmt->bind_param("i", $package_id);
        $stmt->execute();
        $stmt->close();

    } else {
        // Insert new package
        $stmt = $conn->prepare("
            INSERT INTO service_packages
            (category, tier, title, subtitle, price, price_unit, price_period,
             hours_included, project_duration, description, highlight_badge,
             is_active, is_featured, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssdssisssiii",
            $category,
            $tier,
            $title,
            $subtitle,
            $price,
            $price_unit,
            $price_period,
            $hours_included,
            $project_duration,
            $description,
            $highlight_badge,
            $is_active,
            $is_featured,
            $sort_order
        );

        $stmt->execute();
        $package_id = $conn->insert_id;
        $stmt->close();
    }

    // Insert features
    if (!empty($_POST['features']) && is_array($_POST['features'])) {
        $stmt = $conn->prepare("
            INSERT INTO service_features
            (package_id, section_name, feature_name, feature_value, is_included, sort_order)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($_POST['features'] as $feature) {
            if (empty($feature['feature_name'])) {
                continue;
            }

            $section_name = trim($feature['section_name'] ?? '');
            $feature_name = trim($feature['feature_name']);
            $feature_value = trim($feature['feature_value'] ?? '');
            $is_included = isset($feature['is_included']) ? 1 : 0;
            $feature_sort_order = intval($feature['sort_order'] ?? 0);

            $stmt->bind_param(
                "isssii",
                $package_id,
                $section_name,
                $feature_name,
                $feature_value,
                $is_included,
                $feature_sort_order
            );

            $stmt->execute();
        }

        $stmt->close();
    }

    // Commit transaction
    $conn->commit();
    $conn->close();

    // Redirect with success message
    header('Location: list.php?saved=1');
    exit;

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    $conn->close();

    error_log("Package save error: " . $e->getMessage());

    // Redirect with error
    $redirect = $is_edit ? "edit.php?id=$package_id" : "edit.php";
    header("Location: $redirect&error=" . urlencode($e->getMessage()));
    exit;
}
?>

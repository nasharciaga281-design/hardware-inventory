<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('hardware.manage');

try {
    $tag = trim($_POST['tag'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $serial = trim($_POST['serial'] ?? '');
    $purchaseDate = ($_POST['purchaseDate'] ?? '') ?: null;
    $purchaseCost = ($_POST['purchaseCost'] ?? '') ?: null;
    $condition = $_POST['condition'] ?? 'Good';
    $status = $_POST['status'] ?? 'Available';
    $description = trim($_POST['description'] ?? '');

    if ($tag === '' || $name === '' || $category === '' || $location === '') {
        throw new Exception('Please complete all required fields.');
    }

    $stmt = $pdo->prepare('SELECT category_id FROM categories WHERE category_name = ?');
    $stmt->execute([$category]);
    $categoryId = $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT location_id FROM locations WHERE location_name = ?');
    $stmt->execute([$location]);
    $locationId = $stmt->fetchColumn();

    if (!$categoryId || !$locationId) {
        throw new Exception('Invalid category or location.');
    }

    $pdo->beginTransaction();

    // Lock the row so the recorded old values match what is replaced.
    $stmt = $pdo->prepare(
        'SELECT h.hardware_id, h.hardware_name, c.category_name AS category,
                l.location_name AS location, b.brand_name AS brand, h.model, h.serial_number,
                h.purchase_date, h.purchase_cost, h.condition_status, h.status, h.description
         FROM hardware h
         INNER JOIN categories c ON c.category_id = h.category_id
         INNER JOIN locations l ON l.location_id = h.location_id
         LEFT JOIN brands b ON b.brand_id = h.brand_id
         WHERE h.asset_tag = ?
         FOR UPDATE'
    );
    $stmt->execute([$tag]);
    $before = $stmt->fetch();
    if (!$before) {
        throw new Exception('Hardware not found.');
    }

    $brandId = hardware_brand_id($pdo, $brand);

    $stmt = $pdo->prepare(
        'UPDATE hardware
         SET hardware_name = ?, category_id = ?, location_id = ?, brand_id = ?, model = ?,
             serial_number = ?, purchase_date = ?, purchase_cost = ?, condition_status = ?,
             status = ?, description = ?
         WHERE asset_tag = ?'
    );
    $stmt->execute([
        $name, $categoryId, $locationId, $brandId, $model ?: null, $serial ?: null,
        $purchaseDate, $purchaseCost, $condition, $status, $description ?: null, $tag
    ]);

    hardware_history_record($pdo, (int) $before['hardware_id'], $tag, 'updated', [
        'hardware_name' => $before['hardware_name'],
        'category' => $before['category'],
        'location' => $before['location'],
        'brand' => $before['brand'],
        'model' => $before['model'],
        'serial_number' => $before['serial_number'],
        'purchase_date' => $before['purchase_date'],
        'purchase_cost' => $before['purchase_cost'],
        'condition_status' => $before['condition_status'],
        'status' => $before['status'],
        'description' => $before['description'],
    ], [
        'hardware_name' => $name,
        'category' => $category,
        'location' => $location,
        'brand' => $brand !== '' ? $brand : null,
        'model' => $model ?: null,
        'serial_number' => $serial ?: null,
        'purchase_date' => $purchaseDate,
        'purchase_cost' => $purchaseCost,
        'condition_status' => $condition,
        'status' => $status,
        'description' => $description ?: null,
    ]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Hardware successfully updated!']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

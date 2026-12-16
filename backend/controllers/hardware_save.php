<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('hardware.manage');

try {
    // Receive form data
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
    $description = trim($_POST['description'] ?? '');

    // Basic validation
    if ($tag === '' || $name === '' || $category === '' || $location === '') {
        throw new Exception("Please complete all required fields.");
    }

    // Find category ID
    $stmt = $pdo->prepare(
        "SELECT category_id FROM categories WHERE category_name = ?"
    );
    $stmt->execute([$category]);
    $categoryId = $stmt->fetchColumn();

    // Find location ID
    $stmt = $pdo->prepare(
        "SELECT location_id FROM locations WHERE location_name = ?"
    );
    $stmt->execute([$location]);
    $locationId = $stmt->fetchColumn();

    if (!$categoryId || !$locationId) {
        throw new Exception("Invalid category or location.");
    }

    $pdo->beginTransaction();

    // Resolve the brand lookup row (created on first use).
    $brandId = hardware_brand_id($pdo, $brand);

    // Insert hardware record
    $sql = "INSERT INTO hardware (
                asset_tag,
                hardware_name,
                category_id,
                location_id,
                brand_id,
                model,
                serial_number,
                purchase_date,
                purchase_cost,
                condition_status,
                status,
                description
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available', ?)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $tag,
        $name,
        $categoryId,
        $locationId,
        $brandId,
        $model ?: null,
        $serial ?: null,
        $purchaseDate,
        $purchaseCost,
        $condition,
        $description ?: null
    ]);

    hardware_history_record($pdo, (int) $pdo->lastInsertId(), $tag, 'created', null, [
        'hardware_name' => $name,
        'category' => $category,
        'location' => $location,
        'brand' => $brand !== '' ? $brand : null,
        'model' => $model ?: null,
        'serial_number' => $serial ?: null,
        'purchase_date' => $purchaseDate,
        'purchase_cost' => $purchaseCost,
        'condition_status' => $condition,
        'status' => 'Available',
        'description' => $description ?: null,
    ]);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Hardware successfully saved!"
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() == '23000') {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "That asset tag already exists."
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Database error. Please try again."
        ]);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}

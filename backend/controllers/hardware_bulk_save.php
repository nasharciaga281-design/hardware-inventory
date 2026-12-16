<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('hardware.manage');

try {
    $category = trim($_POST['category'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $purchaseDate = ($_POST['purchaseDate'] ?? '') ?: null;
    $purchaseCost = ($_POST['purchaseCost'] ?? '') ?: null;
    $condition = $_POST['condition'] ?? 'Good';
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    $prefix = trim($_POST['prefix'] ?? '');
    $start = filter_var($_POST['start'] ?? null, FILTER_VALIDATE_INT);
    $serialsInput = $_POST['serials'] ?? [];

    if ($category === '' || $location === '' || $name === '') {
        throw new Exception('Please complete all required fields.');
    }
    if ($quantity === false || $quantity < 2 || $quantity > 100) {
        throw new Exception('Quantity must be between 2 and 100.');
    }
    if ($prefix === '') {
        throw new Exception('Enter an asset tag prefix.');
    }
    if ($start === false || $start < 1) {
        throw new Exception('Starting number must be 1 or more.');
    }
    if (mb_strlen($name) > 150 || mb_strlen($model) > 100 || mb_strlen($brand) > 100) {
        throw new Exception('One of the text fields is too long.');
    }
    if (!in_array($condition, ['New', 'Good', 'Fair', 'Poor'], true)) {
        $condition = 'Good';
    }
    if ($purchaseDate !== null) {
        $parsedDate = DateTime::createFromFormat('Y-m-d', $purchaseDate);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $purchaseDate) {
            throw new Exception('Please enter a valid purchase date.');
        }
    }
    if ($purchaseCost !== null && (!is_numeric($purchaseCost) || (float) $purchaseCost < 0 || (float) $purchaseCost > 99999999.99)) {
        throw new Exception('Purchase cost must be a number of 0 or more.');
    }

    // Generate one tag per unit: PREFIX-0001, PREFIX-0002, ...
    $basePrefix = rtrim($prefix, '-');
    if ($basePrefix === '') {
        throw new Exception('Enter an asset tag prefix.');
    }

    $tags = [];
    for ($index = 0; $index < $quantity; $index++) {
        $tag = $basePrefix . '-' . str_pad((string) ($start + $index), 4, '0', STR_PAD_LEFT);
        if (mb_strlen($tag) > 50) {
            throw new Exception('Asset tags cannot exceed 50 characters.');
        }
        $tags[] = $tag;
    }

    // Optional serials: one input per unit (array) or one per line (legacy string).
    $serials = [];
    if (is_array($serialsInput)) {
        $serials = array_map(static fn($serial) => trim((string) $serial), array_values($serialsInput));
        $serials = array_slice(array_pad($serials, $quantity, ''), 0, $quantity);
    } elseif (trim((string) $serialsInput) !== '') {
        $serials = array_values(array_filter(
            array_map('trim', preg_split('/\R/', (string) $serialsInput)),
            static fn($serial) => $serial !== ''
        ));

        if (count($serials) !== $quantity) {
            throw new Exception("Enter exactly {$quantity} serial numbers (one per line) or leave the field empty.");
        }
    }

    $providedSerials = array_values(array_filter($serials, static fn($serial) => $serial !== ''));

    if ($providedSerials) {
        $seen = [];
        $duplicates = [];
        foreach ($providedSerials as $serial) {
            if (mb_strlen($serial) > 100) {
                throw new Exception('Serial numbers cannot exceed 100 characters.');
            }
            if (isset($seen[$serial])) {
                $duplicates[$serial] = true;
            }
            $seen[$serial] = true;
        }
        if ($duplicates) {
            throw new Exception('Duplicate serial numbers in the list: ' . implode(', ', array_keys($duplicates)));
        }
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

    // Rule 2: refuse the whole batch when any generated tag already exists.
    $tagPlaceholders = implode(',', array_fill(0, count($tags), '?'));
    $stmt = $pdo->prepare("SELECT asset_tag FROM hardware WHERE asset_tag IN ($tagPlaceholders) ORDER BY asset_tag FOR UPDATE");
    $stmt->execute($tags);
    $tagConflicts = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if ($tagConflicts) {
        $pdo->rollBack();
        http_response_code(409);
        $shown = array_slice($tagConflicts, 0, 20);
        echo json_encode([
            'success' => false,
            'message' => 'These asset tags already exist: ' . implode(', ', $shown) . (count($tagConflicts) > 20 ? ' …' : ''),
            'conflicts' => $tagConflicts,
        ]);
        exit;
    }

    // Rule 3: serials must not already exist either.
    if ($providedSerials) {
        $serialPlaceholders = implode(',', array_fill(0, count($providedSerials), '?'));
        $stmt = $pdo->prepare("SELECT serial_number FROM hardware WHERE serial_number IN ($serialPlaceholders)");
        $stmt->execute($providedSerials);
        $serialConflicts = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if ($serialConflicts) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'These serial numbers already exist: ' . implode(', ', array_slice($serialConflicts, 0, 20)) . (count($serialConflicts) > 20 ? ' …' : ''),
                'conflicts' => $serialConflicts,
            ]);
            exit;
        }
    }

    // Reuse the existing find-or-create brand helper.
    $brandId = hardware_brand_id($pdo, $brand);

    $insert = $pdo->prepare(
        'INSERT INTO hardware
            (asset_tag, hardware_name, category_id, location_id, brand_id, model, serial_number,
             purchase_date, purchase_cost, condition_status, status, description)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    foreach ($tags as $index => $tag) {
        $serial = $serials[$index] ?? null;

        $insert->execute([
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
            'Available',
            $description ?: null,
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
            'note' => sprintf('Part of a bulk add of %d units (%d/%d)', $quantity, $index + 1, $quantity),
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => sprintf(
            '%d unit%s created: %s to %s',
            $quantity,
            $quantity === 1 ? '' : 's',
            $tags[0],
            $tags[count($tags) - 1]
        ),
        'first_tag' => $tags[0],
        'last_tag' => $tags[count($tags) - 1],
        'count' => $quantity,
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() == '23000') {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'One of the asset tags or serial numbers already exists. Refresh and try again.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

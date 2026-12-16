<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('hardware.manage');

try {
    $rawTags = $_POST['tags'] ?? null;
    if (!is_array($rawTags)) {
        $rawTags = [$_POST['tag'] ?? ''];
    }

    $tags = [];
    foreach ($rawTags as $rawTag) {
        if (!is_string($rawTag)) continue;
        $tag = trim($rawTag);
        if ($tag !== '' && !in_array($tag, $tags, true)) {
            $tags[] = $tag;
        }
    }

    if (!$tags) {
        throw new Exception('Asset tag is required.');
    }
    if (count($tags) > 100) {
        throw new Exception('Select at most 100 assets at a time.');
    }

    $deleted = [];
    $failed = [];

    foreach ($tags as $tag) {
        try {
            $pdo->beginTransaction();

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
            $record = $stmt->fetch();
            if (!$record) {
                throw new Exception('Asset not found.');
            }

            // The history row keeps the asset tag; hardware_id becomes NULL on delete.
            hardware_history_record($pdo, (int) $record['hardware_id'], $tag, 'deleted', [
                'hardware_name' => $record['hardware_name'],
                'category' => $record['category'],
                'location' => $record['location'],
                'brand' => $record['brand'],
                'model' => $record['model'],
                'serial_number' => $record['serial_number'],
                'purchase_date' => $record['purchase_date'],
                'purchase_cost' => $record['purchase_cost'],
                'condition_status' => $record['condition_status'],
                'status' => $record['status'],
                'description' => $record['description'],
            ], null);

            $pdo->prepare('DELETE FROM hardware WHERE hardware_id = ?')->execute([(int) $record['hardware_id']]);

            $pdo->commit();
            $deleted[] = $tag;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $failed[] = [
                'tag' => $tag,
                'message' => (int) ($e->errorInfo[1] ?? 0) === 1451
                    ? 'Still has assignment or maintenance records.'
                    : 'Database error.',
            ];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $failed[] = ['tag' => $tag, 'message' => $e->getMessage()];
        }
    }

    if (!$deleted) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'No assets were deleted.',
            'deleted' => [],
            'failed' => $failed,
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => count($tags) === 1
            ? 'Hardware successfully deleted!'
            : sprintf('%d of %d assets deleted.', count($deleted), count($tags)),
        'deleted' => $deleted,
        'failed' => $failed,
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

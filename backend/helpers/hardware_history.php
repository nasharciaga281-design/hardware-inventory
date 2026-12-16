<?php

// Shared audit and lookup helpers for hardware records.

function hardware_history_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function hardware_history_record(
    PDO $pdo,
    ?int $hardwareId,
    string $assetTag,
    string $action,
    ?array $oldValues = null,
    ?array $newValues = null
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO hardware_history (hardware_id, asset_tag, user_id, action, old_values, new_values)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    $stmt->execute([
        $hardwareId,
        $assetTag,
        hardware_history_user_id(),
        $action,
        $oldValues !== null ? json_encode($oldValues, $flags) : null,
        $newValues !== null ? json_encode($newValues, $flags) : null,
    ]);
}

// Finds a brand by name, creating it when it is new. Safe under concurrent requests.
function hardware_brand_id(PDO $pdo, string $brandName): ?int
{
    $brandName = trim($brandName);
    if ($brandName === '') {
        return null;
    }

    $stmt = $pdo->prepare('SELECT brand_id FROM brands WHERE brand_name = ? LIMIT 1');
    $stmt->execute([$brandName]);
    $brandId = $stmt->fetchColumn();
    if ($brandId !== false) {
        return (int) $brandId;
    }

    try {
        $pdo->prepare('INSERT INTO brands (brand_name) VALUES (?)')->execute([$brandName]);
        return (int) $pdo->lastInsertId();
    } catch (PDOException $exception) {
        // Another request created the same brand first: read it back.
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            $stmt->execute([$brandName]);
            return (int) $stmt->fetchColumn();
        }
        throw $exception;
    }
}

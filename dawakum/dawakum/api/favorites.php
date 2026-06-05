<?php
// api/favorites.php
// GET    /api/favorites.php          — list user's favourites
// POST   /api/favorites.php          — body: { pharmacy_id } — toggle favourite
// DELETE /api/favorites.php?id=N     — remove specific favourite

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
bootSession();
if (!isLoggedIn()) jsonError('Unauthorised.', 401);

$userId = currentUserId();
$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ─── GET — list favourites ────────────────────────────────────
if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT p.id, p.name, p.address, p.phone, p.latitude, p.longitude,
                p.open_time, p.close_time, p.rating,
                f.created_at AS added_at
         FROM favorites f
         JOIN pharmacies p ON p.id = f.pharmacy_id
         WHERE f.user_id = ? AND p.is_active = 1
         ORDER BY f.created_at DESC'
    );
    $stmt->execute([$userId]);
    $favs = $stmt->fetchAll();

    foreach ($favs as &$fav) {
        $fav['open_now']  = isPharmacyOpenSimple($fav['open_time'], $fav['close_time']);
        $fav['rating']    = (float)$fav['rating'];
        $fav['latitude']  = (float)$fav['latitude'];
        $fav['longitude'] = (float)$fav['longitude'];
        $fav['added_ago'] = timeAgo($fav['added_at']);
    }

    jsonSuccess(['favorites' => $favs, 'count' => count($favs)]);
}

// ─── POST — toggle favourite ──────────────────────────────────
if ($method === 'POST') {
    $body       = getJsonBody();
    $pharmacyId = sanitizeInt($body['pharmacy_id'] ?? null);
    if (!$pharmacyId) jsonError('pharmacy_id required.');

    // Verify pharmacy exists
    $check = $pdo->prepare('SELECT id FROM pharmacies WHERE id = ? AND is_active = 1');
    $check->execute([$pharmacyId]);
    if (!$check->fetch()) jsonError('Pharmacy not found.', 404);

    // Check if already favourited
    $exists = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND pharmacy_id = ?');
    $exists->execute([$userId, $pharmacyId]);

    if ($exists->fetch()) {
        // Remove
        $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND pharmacy_id = ?')
            ->execute([$userId, $pharmacyId]);
        jsonSuccess(['action' => 'removed'], 'Removed from favourites.');
    } else {
        // Add
        $pdo->prepare('INSERT INTO favorites (user_id, pharmacy_id) VALUES (?, ?)')
            ->execute([$userId, $pharmacyId]);
        jsonSuccess(['action' => 'added'], 'Added to favourites.');
    }
}

// ─── DELETE — remove by favourite id ─────────────────────────
if ($method === 'DELETE') {
    $pharmacyId = sanitizeInt($_GET['id'] ?? null);
    if (!$pharmacyId) jsonError('Pharmacy ID required.');

    $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND pharmacy_id = ?')
        ->execute([$userId, $pharmacyId]);

    jsonSuccess([], 'Favourite removed.');
}

function isPharmacyOpenSimple(?string $open, ?string $close): bool {
    if (!$open || !$close) return false;
    $now = date('H:i');
    if ($close <= $open) return $now >= $open || $now <= $close;
    return $now >= $open && $now <= $close;
}

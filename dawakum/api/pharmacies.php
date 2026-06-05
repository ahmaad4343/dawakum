<?php
// api/pharmacies.php — GET /api/pharmacies.php
// Query params: ?search=&open_now=1&medicine=&lat=&lng=&radius=
// Also handles:
//   POST   /api/pharmacies.php              (admin: create)
//   PUT    /api/pharmacies.php?id=N         (admin: update)
//   DELETE /api/pharmacies.php?id=N         (admin: delete)

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
bootSession();

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();

// ─────────────────────────────────────────────────────────────
// GET — list pharmacies (public endpoint with optional filters)
// ─────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $search   = sanitize($_GET['search']   ?? '');
    $openNow  = isset($_GET['open_now'])   && $_GET['open_now'] === '1';
    $medId    = sanitizeInt($_GET['medicine'] ?? null);
    $userLat  = sanitizeFloat($_GET['lat'] ?? null);
    $userLng  = sanitizeFloat($_GET['lng'] ?? null);
    $radius   = sanitizeFloat($_GET['radius'] ?? 10); // km

    // Build query
    $sql    = 'SELECT p.*, ';

    // Distance formula (Haversine approximation)
    if ($userLat !== null && $userLng !== null) {
        $sql .= '( 6371 * ACOS( COS(RADIANS(?)) * COS(RADIANS(p.latitude))
                  * COS(RADIANS(p.longitude) - RADIANS(?))
                  + SIN(RADIANS(?)) * SIN(RADIANS(p.latitude)) ) ) AS distance_km, ';
        $params = [$userLat, $userLng, $userLat];
    } else {
        $sql .= 'NULL AS distance_km, ';
        $params = [];
    }

    $sql .= 'GROUP_CONCAT(pm.medicine_id) AS medicine_ids,
             GROUP_CONCAT(m.name SEPARATOR "||") AS medicine_names
             FROM pharmacies p
             LEFT JOIN pharmacy_medicines pm ON pm.pharmacy_id = p.id AND pm.in_stock = 1
             LEFT JOIN medicines m ON m.id = pm.medicine_id
             WHERE p.is_active = 1 ';

    if ($search) {
        $sql      .= ' AND (p.name LIKE ? OR p.address LIKE ?) ';
        $params[]  = "%{$search}%";
        $params[]  = "%{$search}%";
    }

    if ($openNow) {
        $sql .= ' AND TIME(NOW()) BETWEEN p.open_time AND p.close_time ';
    }

    if ($medId) {
        $sql .= ' AND EXISTS (
            SELECT 1 FROM pharmacy_medicines pm2
            WHERE pm2.pharmacy_id = p.id AND pm2.medicine_id = ? AND pm2.in_stock = 1
        ) ';
        $params[] = $medId;
    }

    $sql .= ' GROUP BY p.id ';

    if ($userLat !== null && $userLng !== null) {
        $sql .= " HAVING distance_km IS NULL OR distance_km <= {$radius} ORDER BY distance_km ASC ";
    } else {
        $sql .= ' ORDER BY p.rating DESC ';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Clean up medicine data
    foreach ($rows as &$row) {
        $row['medicines'] = $row['medicine_ids']
            ? array_map(
                function ($id, $name) {
                    return ['id' => (int) $id, 'name' => $name];
                },
                explode(',', $row['medicine_ids']),
                explode('||', $row['medicine_names'])
            )
            : [];
        $row['open_now']     = isPharmacyOpen($row['open_time'], $row['close_time']);
        $row['rating']       = (float)$row['rating'];
        $row['latitude']     = (float)$row['latitude'];
        $row['longitude']    = (float)$row['longitude'];
        $row['distance_km']  = $row['distance_km'] !== null ? round((float)$row['distance_km'], 2) : null;
        unset($row['medicine_ids'], $row['medicine_names']);
    }

    jsonSuccess(['pharmacies' => $rows, 'count' => count($rows)]);
}

// ─────────────────────────────────────────────────────────────
// POST — create pharmacy (admin only)
// ─────────────────────────────────────────────────────────────
if ($method === 'POST') {
    if (($currentUser = currentUser())['role'] !== 'admin') {
        jsonError('Forbidden.', 403);
    }

    $body = getJsonBody();
    $name    = sanitize($body['name']    ?? '');
    $address = sanitize($body['address'] ?? '');
    $phone   = sanitize($body['phone']   ?? '');
    $lat     = sanitizeFloat($body['latitude']  ?? null);
    $lng     = sanitizeFloat($body['longitude'] ?? null);
    $open    = sanitize($body['open_time']  ?? '');
    $close   = sanitize($body['close_time'] ?? '');

    if (!$name || !$address || $lat === null || $lng === null) {
        jsonError('name, address, latitude, and longitude are required.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO pharmacies (name, address, phone, latitude, longitude, open_time, close_time)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $address, $phone, $lat, $lng, $open ?: null, $close ?: null]);
    $newId = (int)$pdo->lastInsertId();

    logAdminAction((int)$currentUser['id'], 'create_pharmacy', 'pharmacy', $newId, "Created pharmacy: {$name}");
    jsonSuccess(['id' => $newId], 'Pharmacy created successfully.', 201);
}

// ─────────────────────────────────────────────────────────────
// PUT — update pharmacy (admin only)
// ─────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    if (($currentUser = currentUser())['role'] !== 'admin') jsonError('Forbidden.', 403);

    $id   = sanitizeInt($_GET['id'] ?? null);
    $body = getJsonBody();
    if (!$id) jsonError('Pharmacy ID required.');

    $fields = [];
    $params = [];
    $allowed = ['name','address','phone','latitude','longitude','open_time','close_time','is_active','description'];
    foreach ($allowed as $field) {
        if (array_key_exists($field, $body)) {
            $fields[] = "{$field} = ?";
            $params[] = $body[$field] !== '' ? $body[$field] : null;
        }
    }

    if (!$fields) jsonError('No fields to update.');

    $params[] = $id;
    $pdo->prepare('UPDATE pharmacies SET ' . implode(', ', $fields) . ' WHERE id = ?')
        ->execute($params);

    logAdminAction((int)$currentUser['id'], 'update_pharmacy', 'pharmacy', $id);
    jsonSuccess([], 'Pharmacy updated.');
}

// ─────────────────────────────────────────────────────────────
// DELETE — soft delete (admin only)
// ─────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (($currentUser = currentUser())['role'] !== 'admin') jsonError('Forbidden.', 403);

    $id = sanitizeInt($_GET['id'] ?? null);
    if (!$id) jsonError('Pharmacy ID required.');

    $pdo->prepare('UPDATE pharmacies SET is_active = 0 WHERE id = ?')->execute([$id]);
    logAdminAction((int)$currentUser['id'], 'delete_pharmacy', 'pharmacy', $id);
    jsonSuccess([], 'Pharmacy removed.');
}

// ─────────────────────────────────────────────────────────────
// Helper: is pharmacy currently open?
// ─────────────────────────────────────────────────────────────
function isPharmacyOpen(?string $open, ?string $close): bool {
    if (!$open || !$close) return false;
    $now = date('H:i');
    // Handle midnight (close = 23:59 or 00:00)
    if ($close <= $open) {
        // crosses midnight
        return $now >= $open || $now <= $close;
    }
    return $now >= $open && $now <= $close;
}

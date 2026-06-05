<?php
// api/health.php
// GET  /api/health.php?type=physical&days=7   — chart data
// POST /api/health.php?type=physical           — save record
// GET  /api/health.php?type=mental&days=7      — mood history
// POST /api/health.php?type=mental             — save check-in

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
$type   = sanitize($_GET['type'] ?? 'physical');

// ═══════════════════════════════════════════════════════════════
// PHYSICAL HEALTH
// ═══════════════════════════════════════════════════════════════
if ($type === 'physical') {

    if ($method === 'GET') {
        $days = min((int)($_GET['days'] ?? 7), 90);
        $stmt = $pdo->prepare(
            'SELECT record_date, weight_kg, height_cm, bmi,
                    systolic_bp, diastolic_bp, heart_rate, blood_sugar, notes
             FROM health_records
             WHERE user_id = ? AND record_date >= CURDATE() - INTERVAL ? DAY
             ORDER BY record_date ASC'
        );
        $stmt->execute([$userId, $days]);
        $records = $stmt->fetchAll();

        // Latest record for summary cards
        $latest = end($records) ?: null;

        // BMI auto-calc if not set
        foreach ($records as &$r) {
            if (!$r['bmi'] && $r['weight_kg'] && $r['height_cm']) {
                $hm = $r['height_cm'] / 100;
                $r['bmi'] = round($r['weight_kg'] / ($hm * $hm), 1);
            }
        }

        jsonSuccess(['records' => $records, 'latest' => $latest]);
    }

    if ($method === 'POST') {
        $body = getJsonBody();

        $weight = sanitizeFloat($body['weight_kg']    ?? null);
        $height = sanitizeFloat($body['height_cm']    ?? null);
        $sys    = sanitizeInt($body['systolic_bp']    ?? null);
        $dia    = sanitizeInt($body['diastolic_bp']   ?? null);
        $hr     = sanitizeInt($body['heart_rate']     ?? null);
        $sugar  = sanitizeFloat($body['blood_sugar']  ?? null);
        $notes  = sanitize($body['notes']             ?? '');
        $date   = sanitize($body['record_date']       ?? date('Y-m-d'));

        // Auto BMI
        $bmi = null;
        if ($weight && $height) {
            $hm  = $height / 100;
            $bmi = round($weight / ($hm * $hm), 1);
        }

        // Upsert (one record per day per user)
        $stmt = $pdo->prepare(
            'INSERT INTO health_records
               (user_id, record_date, weight_kg, height_cm, bmi, systolic_bp, diastolic_bp, heart_rate, blood_sugar, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
               weight_kg=VALUES(weight_kg), height_cm=VALUES(height_cm), bmi=VALUES(bmi),
               systolic_bp=VALUES(systolic_bp), diastolic_bp=VALUES(diastolic_bp),
               heart_rate=VALUES(heart_rate), blood_sugar=VALUES(blood_sugar), notes=VALUES(notes)'
        );
        $stmt->execute([$userId, $date, $weight, $height, $bmi, $sys, $dia, $hr, $sugar, $notes]);

        jsonSuccess(['bmi' => $bmi, 'date' => $date], 'Health record saved.');
    }
}

// ═══════════════════════════════════════════════════════════════
// MENTAL HEALTH
// ═══════════════════════════════════════════════════════════════
if ($type === 'mental') {

    if ($method === 'GET') {
        $days = min((int)($_GET['days'] ?? 7), 90);
        $stmt = $pdo->prepare(
            'SELECT checkin_date, mood_score, anxiety, sleep_hours, notes
             FROM mental_checkins
             WHERE user_id = ? AND checkin_date >= CURDATE() - INTERVAL ? DAY
             ORDER BY checkin_date ASC'
        );
        $stmt->execute([$userId, $days]);
        $checkins = $stmt->fetchAll();

        // Averages for summary
        if ($checkins) {
            $avgMood    = round(array_sum(array_column($checkins, 'mood_score')) / count($checkins), 1);
            $avgAnxiety = round(array_sum(array_column($checkins, 'anxiety'))    / count($checkins), 1);
            $avgSleep   = round(array_sum(array_column($checkins, 'sleep_hours'))/ count($checkins), 1);
        } else {
            $avgMood = $avgAnxiety = $avgSleep = null;
        }

        jsonSuccess([
            'checkins'    => $checkins,
            'avg_mood'    => $avgMood,
            'avg_anxiety' => $avgAnxiety,
            'avg_sleep'   => $avgSleep,
        ]);
    }

    if ($method === 'POST') {
        $body = getJsonBody();

        $mood    = sanitizeInt($body['mood_score']   ?? null);
        $anxiety = sanitizeInt($body['anxiety']      ?? null);
        $sleep   = sanitizeFloat($body['sleep_hours']?? null);
        $notes   = sanitize($body['notes']           ?? '');
        $date    = sanitize($body['checkin_date']    ?? date('Y-m-d'));

        if ($mood === null || $mood < 1 || $mood > 10) {
            jsonError('mood_score must be 1–10.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO mental_checkins (user_id, mood_score, anxiety, sleep_hours, notes, checkin_date)
             VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
               mood_score=VALUES(mood_score), anxiety=VALUES(anxiety),
               sleep_hours=VALUES(sleep_hours), notes=VALUES(notes)'
        );
        $stmt->execute([$userId, $mood, $anxiety, $sleep, $notes, $date]);

        jsonSuccess(['date' => $date], 'Check-in saved.');
    }
}

jsonError('Invalid type parameter. Use type=physical or type=mental.');

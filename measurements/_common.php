<?php
/**
 * Shared helpers for the Measurements module.
 *
 * 1. ensureMeasurementSchema()  - makes sure the `measurements` table has the columns the
 *    code saves to (area_name, total_area, unit). Safe to run many times: it only changes
 *    what is missing. This is the fix for "measurement not saving".
 * 2. syncProjectArea()          - recalculates projects.total_area_sqft from all measurements.
 */

function ensureMeasurementSchema(mysqli $conn): bool {
    if (!empty($_SESSION['measurement_schema_ok'])) return true;

    $cols = [];
    $res = $conn->query(
        "SELECT COLUMN_NAME, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'measurements'"
    );
    if (!$res) return false;
    while ($r = $res->fetch_assoc()) $cols[$r['COLUMN_NAME']] = $r['IS_NULLABLE'];
    if (!$cols) return false;

    $ok = true;
    $addedTotal = false;

    if (!isset($cols['area_name'])) {
        $ok = $conn->query("ALTER TABLE measurements ADD COLUMN area_name VARCHAR(100) NULL AFTER room_name") && $ok;
    }
    if (!isset($cols['total_area'])) {
        $added = $conn->query("ALTER TABLE measurements ADD COLUMN total_area DECIMAL(10,2) NULL AFTER area_name");
        $ok = $added && $ok;
        $addedTotal = (bool)$added;
    }
    if (!isset($cols['unit'])) {
        $ok = $conn->query("ALTER TABLE measurements ADD COLUMN unit VARCHAR(10) NOT NULL DEFAULT 'sqft' AFTER total_area") && $ok;
    }

    // Old columns were NOT NULL with no default, which makes the new simple form's INSERT fail.
    foreach (['length_ft', 'width_ft', 'height_ft'] as $c) {
        if (isset($cols[$c]) && $cols[$c] === 'NO') {
            $ok = $conn->query("ALTER TABLE measurements MODIFY $c DECIMAL(8,2) NULL DEFAULT NULL") && $ok;
        }
    }

    // Older rows only had wall + ceiling areas: carry them over once so they show as a measurement.
    if ($addedTotal && $ok) {
        $conn->query(
            "UPDATE measurements
             SET total_area = COALESCE(wall_area_sqft,0) + COALESCE(ceiling_area_sqft,0), unit = 'sqft'
             WHERE total_area IS NULL AND (wall_area_sqft IS NOT NULL OR ceiling_area_sqft IS NOT NULL)"
        );
    }

    if ($ok) $_SESSION['measurement_schema_ok'] = true;
    return $ok;
}

function syncProjectArea(mysqli $conn, int $project_id): void {
    $sync = $conn->prepare(
        "UPDATE projects SET total_area_sqft = (
            SELECT COALESCE(SUM(
                CASE WHEN total_area IS NOT NULL
                     THEN CASE WHEN unit = 'sqm' THEN total_area * 10.7639 ELSE total_area END
                     ELSE COALESCE(wall_area_sqft,0) + COALESCE(ceiling_area_sqft,0)
                END), 0)
            FROM measurements WHERE project_id = ?
         ) WHERE project_id = ?"
    );
    $sync->bind_param("ii", $project_id, $project_id);
    $sync->execute();
}

/** Text shown in the Measurement column: "120.50 sq ft", or "-" when empty. */
function formatMeasurement($value, $unit): string {
    if ($value === null || $value === '' || (float)$value <= 0) return '-';
    return number_format((float)$value, 2) . ' ' . ($unit === 'sqm' ? 'sq m' : 'sq ft');
}

<?php
/**
 * ML Data Export - Export completed projects data for Python ML training
 * Exports to CSV format for easy import into pandas/scikit-learn
 */
require_once __DIR__ . "/../config/db.php";

// Query to get all necessary data for ML models
$sql = "
SELECT
    p.project_id,
    p.project_name,
    c.property_type,
    p.total_area_sqft,
    p.start_date,
    p.end_date,
    DATEDIFF(p.end_date, p.start_date) as duration_days,
    q.material_cost,
    q.labour_cost,
    q.transport_cost,
    q.misc_cost,
    q.profit_margin_pct,
    q.total_amount as quoted_amount,
    COALESCE(pay.total_paid, 0) as actual_received,
    COALESCE(exp.total_expense, 0) as actual_expense,
    (COALESCE(pay.total_paid, 0) - COALESCE(exp.total_expense, 0)) as actual_profit,
    (SELECT COUNT(*) FROM measurements m WHERE m.project_id = p.project_id) as num_rooms
FROM projects p
JOIN customers c ON p.customer_id = c.customer_id
LEFT JOIN quotations q ON p.project_id = q.project_id
LEFT JOIN (SELECT project_id, SUM(amount) as total_paid FROM payments GROUP BY project_id) pay
    ON p.project_id = pay.project_id
LEFT JOIN (SELECT project_id, SUM(amount) as total_expense FROM expenses GROUP BY project_id) exp
    ON p.project_id = exp.project_id
WHERE p.status IN ('Completed', 'Payment Completed')
  AND p.total_area_sqft > 0
ORDER BY p.start_date
";

$result = $conn->query($sql);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=paintpro_ml_data_' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Write CSV header
fputcsv($output, [
    'project_id',
    'project_name',
    'property_type',
    'total_area_sqft',
    'num_rooms',
    'duration_days',
    'material_cost',
    'labour_cost',
    'transport_cost',
    'misc_cost',
    'total_cost',
    'quoted_amount',
    'actual_received',
    'actual_expense',
    'actual_profit',
    'profit_margin_pct'
]);

// Write data rows
while ($row = $result->fetch_assoc()) {
    $total_cost = $row['material_cost'] + $row['labour_cost'] + $row['transport_cost'] + $row['misc_cost'];

    fputcsv($output, [
        $row['project_id'],
        $row['project_name'],
        $row['property_type'],
        $row['total_area_sqft'],
        $row['num_rooms'],
        $row['duration_days'],
        $row['material_cost'],
        $row['labour_cost'],
        $row['transport_cost'],
        $row['misc_cost'],
        $total_cost,
        $row['quoted_amount'],
        $row['actual_received'],
        $row['actual_expense'],
        $row['actual_profit'],
        $row['profit_margin_pct']
    ]);
}

fclose($output);
exit;

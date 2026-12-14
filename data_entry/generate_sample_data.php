<?php
/**
 * Sample Data Generator
 * Generates realistic sample projects for ML training
 * Run this ONCE to populate 15-20 sample projects
 */
require_once __DIR__ . "/../config/db.php";

// Sample customer names
$customers = [
    ['name' => 'Rajesh Kumar', 'phone' => '9876543210', 'property' => 'Residential'],
    ['name' => 'Priya Sharma', 'phone' => '9876543211', 'property' => 'Residential'],
    ['name' => 'Amit Patel', 'phone' => '9876543212', 'property' => 'Commercial'],
    ['name' => 'Sneha Desai', 'phone' => '9876543213', 'property' => 'Residential'],
    ['name' => 'Vikram Singh', 'phone' => '9876543214', 'property' => 'Residential'],
    ['name' => 'Neha Gupta', 'phone' => '9876543215', 'property' => 'Commercial'],
    ['name' => 'Karan Mehta', 'phone' => '9876543216', 'property' => 'Residential'],
    ['name' => 'Pooja Joshi', 'phone' => '9876543217', 'property' => 'Residential'],
    ['name' => 'Rohit Verma', 'phone' => '9876543218', 'property' => 'Commercial'],
    ['name' => 'Anjali Nair', 'phone' => '9876543219', 'property' => 'Residential'],
    ['name' => 'Suresh Reddy', 'phone' => '9876543220', 'property' => 'Residential'],
    ['name' => 'Kavita Iyer', 'phone' => '9876543221', 'property' => 'Residential'],
    ['name' => 'Manoj Rao', 'phone' => '9876543222', 'property' => 'Commercial'],
    ['name' => 'Deepa Kulkarni', 'phone' => '9876543223', 'property' => 'Residential'],
    ['name' => 'Arjun Pillai', 'phone' => '9876543224', 'property' => 'Residential'],
];

$locations = ['Pune', 'Mumbai', 'Nashik', 'Aurangabad', 'Nagpur', 'Kolhapur'];
$project_types = ['2BHK Flat', '3BHK Flat', '1BHK Flat', 'Bungalow', 'Office', 'Shop', 'Villa'];

$generated = 0;
$errors = [];

echo "<html><head><style>body{font-family:Arial;margin:40px;} .success{color:green;} .error{color:red;}</style></head><body>";
echo "<h1>PaintPro AI - Sample Data Generator</h1>";
echo "<p>Generating 15 sample completed projects...</p><hr>";

foreach ($customers as $i => $cust) {
    try {
        $conn->begin_transaction();

        // 1. Insert customer
        $stmt = $conn->prepare("INSERT INTO customers (name, phone, property_type) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $cust['name'], $cust['phone'], $cust['property']);
        $stmt->execute();
        $customer_id = $stmt->insert_id;

        // 2. Generate realistic project data
        $is_commercial = $cust['property'] === 'Commercial';
        $area = $is_commercial ? rand(800, 3000) : rand(400, 1800);
        $num_rooms = $is_commercial ? rand(2, 8) : rand(1, 5);

        // Cost calculation (realistic rates)
        $material_per_sqft = $is_commercial ? rand(18, 25) : rand(15, 22);
        $labour_per_sqft = $is_commercial ? rand(12, 18) : rand(10, 15);

        $material_cost = $area * $material_per_sqft;
        $labour_cost = $area * $labour_per_sqft;
        $transport_cost = rand(1500, 4000);
        $misc_cost = rand(1000, 3000);

        $total_cost = $material_cost + $labour_cost + $transport_cost + $misc_cost;
        $profit_margin = rand(15, 25);
        $total_amount = $total_cost * (1 + $profit_margin / 100);

        // Duration: roughly 1 day per 100 sqft + buffer
        $duration_days = ceil($area / 100) + rand(2, 5);

        $start_date = date('Y-m-d', strtotime('-' . rand(90, 365) . ' days'));
        $end_date = date('Y-m-d', strtotime($start_date . ' +' . $duration_days . ' days'));

        $project_name = $project_types[array_rand($project_types)] . ' Painting';
        $location = $locations[array_rand($locations)];

        // 3. Insert project
        $stmt = $conn->prepare("INSERT INTO projects (customer_id, project_name, location, start_date, end_date, status, total_area_sqft, quotation_amount) VALUES (?, ?, ?, ?, ?, 'Completed', ?, ?)");
        $stmt->bind_param("issssdd", $customer_id, $project_name, $location, $start_date, $end_date, $area, $total_amount);
        $stmt->execute();
        $project_id = $stmt->insert_id;

        // 4. Insert quotation
        $stmt = $conn->prepare("INSERT INTO quotations (project_id, material_cost, labour_cost, transport_cost, misc_cost, profit_margin_pct, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("idddddd", $project_id, $material_cost, $labour_cost, $transport_cost, $misc_cost, $profit_margin, $total_amount);
        $stmt->execute();

        // 5. Insert measurements (rooms)
        for ($r = 1; $r <= $num_rooms; $r++) {
            $length = rand(10, 18);
            $width = rand(10, 15);
            $height = rand(9, 12);
            $room_name = "Room $r";

            $wall_area = 2 * ($length + $width) * $height;
            $ceiling_area = $length * $width;

            $stmt = $conn->prepare("INSERT INTO measurements (project_id, room_name, length_ft, width_ft, height_ft, wall_area_sqft, ceiling_area_sqft) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isdddd", $project_id, $room_name, $length, $width, $height, $wall_area, $ceiling_area);
            $stmt->execute();
        }

        // 6. Insert expenses
        $stmt = $conn->prepare("INSERT INTO expenses (project_id, category, amount, date, description) VALUES (?, ?, ?, ?, ?)");

        $cat = "Material"; $desc = "Paint materials";
        $stmt->bind_param("isdss", $project_id, $cat, $material_cost, $end_date, $desc);
        $stmt->execute();

        $cat = "Labour"; $desc = "Labour wages";
        $stmt->bind_param("isdss", $project_id, $cat, $labour_cost, $end_date, $desc);
        $stmt->execute();

        $cat = "Transport"; $desc = "Transport costs";
        $stmt->bind_param("isdss", $project_id, $cat, $transport_cost, $end_date, $desc);
        $stmt->execute();

        $cat = "Other"; $desc = "Miscellaneous";
        $stmt->bind_param("isdss", $project_id, $cat, $misc_cost, $end_date, $desc);
        $stmt->execute();

        // 7. Insert payment
        $payment_type = "Final";
        $mode = "Cash";
        $stmt = $conn->prepare("INSERT INTO payments (project_id, amount, date, payment_type, mode) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idsss", $project_id, $total_amount, $end_date, $payment_type, $mode);
        $stmt->execute();

        $conn->commit();
        $generated++;

        echo "<div class='success'>✓ Project #$project_id: $project_name ($area sqft) - ₹" . number_format($total_amount, 0) . "</div>";

    } catch (Exception $e) {
        $conn->rollback();
        $errors[] = "Customer #{$i}: " . $e->getMessage();
        echo "<div class='error'>✗ Failed: " . $e->getMessage() . "</div>";
    }

    if ($generated >= 15) break;
}

echo "<hr>";
echo "<h2>Summary</h2>";
echo "<p class='success'>✓ Successfully generated <strong>$generated</strong> sample projects</p>";

if (count($errors) > 0) {
    echo "<p class='error'>Errors: " . count($errors) . "</p>";
    foreach ($errors as $err) {
        echo "<div class='error'>- $err</div>";
    }
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Go to <a href='../projects/list.php'>Projects List</a> to verify data</li>";
echo "<li>Visit <a href='../ml_prep/export_data.php'>Export Data</a> to download CSV</li>";
echo "<li>Train ML models with: <code>python ml_models/train_models.py</code></li>";
echo "<li>Test AI predictions at <a href='../ml_prep/predict.php'>AI Predictor</a></li>";
echo "</ol>";
echo "</body></html>";
?>

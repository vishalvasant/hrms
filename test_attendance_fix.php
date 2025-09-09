<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use Carbon\Carbon;

// Load Laravel application
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Attendance API Data Processing\n";
echo "=====================================\n\n";

// Test API call to see actual data structure
$apiBaseUrl = 'http://122.179.128.233:44308/api';
$credentials = [
    'UserName' => 'hr@shreejiquarry.com',
    'Password' => '1234',
    'authkey' => 'Shreeji@123'
];

echo "1. Testing API Authentication...\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . '/token');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($credentials));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json'
]);

$authResponse = curl_exec($ch);
$authHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($authHttpCode !== 200 || empty($authResponse)) {
    echo "❌ Authentication failed. HTTP Code: $authHttpCode\n";
    exit(1);
}

$token = trim($authResponse, '"');
echo "✅ Authentication successful\n\n";

echo "2. Fetching sample attendance data...\n";

$dataUrl = $apiBaseUrl . '/Timesheetpunchclocks/GetPunchData';
$payload = [
    'employeeId' => '0',
    'fromDate' => '2025-07-23T00:00:00',
    'toDate' => '2025-07-23T23:59:59'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $dataUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json',
    'Authorization: Bearer ' . $token
]);

$dataResponse = curl_exec($ch);
$dataHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($dataHttpCode !== 200) {
    echo "❌ Data fetch failed. HTTP Code: $dataHttpCode\n";
    echo "Response: $dataResponse\n";
    exit(1);
}

$responseData = json_decode($dataResponse, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo "❌ Failed to decode JSON response\n";
    exit(1);
}

echo "✅ Data fetch successful\n";
echo "Response structure:\n";
print_r(array_keys($responseData));

if (isset($responseData['punchData']) && is_array($responseData['punchData'])) {
    $punchData = $responseData['punchData'];
    echo "\nFound " . count($punchData) . " punch records\n";
    
    if (count($punchData) > 0) {
        echo "\nSample record structure:\n";
        print_r($punchData[0]);
        
        echo "\n3. Testing attendance processing logic...\n";
        
        // Test the processing logic with sample data
        $sampleRecord = $punchData[0];
        
        // Extract employee ID
        $empcode = $sampleRecord['empcode'] ?? null;
        echo "Employee Code: " . ($empcode ?? 'NULL') . "\n";
        
        // Extract punch data
        $punchDateTime = $sampleRecord['punchDateTime'] ?? $sampleRecord['PunchDateTime'] ?? null;
        $punchType = strtoupper($sampleRecord['punchType'] ?? $sampleRecord['PunchType'] ?? 'IN');
        
        echo "Punch DateTime: " . ($punchDateTime ?? 'NULL') . "\n";
        echo "Punch Type: $punchType\n";
        
        if ($punchDateTime) {
            try {
                // Test date parsing
                if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/', $punchDateTime, $matches)) {
                    $formattedDate = "{$matches[3]}-{$matches[2]}-{$matches[1]} {$matches[4]}:{$matches[5]}:{$matches[6]}";
                    $parsedTime = Carbon::createFromFormat('Y-m-d H:i:s', $formattedDate);
                    echo "✅ Successfully parsed time: " . $parsedTime->format('Y-m-d H:i:s') . "\n";
                } else {
                    $parsedTime = Carbon::parse($punchDateTime);
                    echo "✅ Parsed using Carbon::parse: " . $parsedTime->format('Y-m-d H:i:s') . "\n";
                }
            } catch (Exception $e) {
                echo "❌ Failed to parse datetime: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n4. Testing status determination...\n";
        
        // Simulate different scenarios
        $scenarios = [
            ['check_in' => '09:00:00', 'check_out' => '18:00:00', 'expected' => 'present'],
            ['check_in' => '09:00:00', 'check_out' => null, 'expected' => 'half_day'],
            ['check_in' => null, 'check_out' => null, 'expected' => 'absent'],
            ['check_in' => '09:00:00', 'check_out' => '12:00:00', 'expected' => 'half_day'], // 3 hours
        ];
        
        foreach ($scenarios as $i => $scenario) {
            $checkIn = $scenario['check_in'] ? Carbon::parse('2025-07-23 ' . $scenario['check_in']) : null;
            $checkOut = $scenario['check_out'] ? Carbon::parse('2025-07-23 ' . $scenario['check_out']) : null;
            
            $status = determineStatus($checkIn, $checkOut);
            $expected = $scenario['expected'];
            
            $result = $status === $expected ? '✅' : '❌';
            echo "$result Scenario " . ($i + 1) . ": $status (expected: $expected)\n";
        }
        
    } else {
        echo "❌ No punch data found in response\n";
    }
} else {
    echo "❌ No punchData array found in response\n";
    echo "Available keys: " . implode(', ', array_keys($responseData)) . "\n";
}

echo "\n5. Checking database status...\n";

try {
    $employeeCount = Employee::count();
    $attendanceCount = Attendance::count();
    
    echo "Current employees in database: $employeeCount\n";
    echo "Current attendance records: $attendanceCount\n";
    
    if ($attendanceCount > 0) {
        $presentCount = Attendance::where('status', 'present')->count();
        $absentCount = Attendance::where('status', 'absent')->count();
        $halfDayCount = Attendance::where('status', 'half_day')->count();
        
        echo "Present: $presentCount, Absent: $absentCount, Half Day: $halfDayCount\n";
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";

function determineStatus($checkIn, $checkOut)
{
    if (!$checkIn && !$checkOut) {
        return 'absent';
    }
    
    if ($checkIn && !$checkOut) {
        return 'half_day';
    }
    
    if (!$checkIn && $checkOut) {
        return 'half_day';
    }
    
    if ($checkIn && $checkOut) {
        $totalMinutes = $checkOut->diffInMinutes($checkIn);
        
        if ($totalMinutes < 240) { // Less than 4 hours
            return 'half_day';
        }
        
        return 'present';
    }
    
    return 'absent';
}

?>

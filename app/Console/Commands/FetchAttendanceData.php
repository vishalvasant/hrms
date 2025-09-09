<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Spatie\Permission\Models\Role;

class FetchAttendanceData extends Command
{
    protected $signature = 'attendance:fetch {--months=3 : Number of months to fetch}';
    protected $description = 'Fetch and process attendance data from external API';

    protected $apiBaseUrl = 'https://accueracloud.com:44308/api';
    protected $authToken = null;

    public function handle()
    {
        $this->info('Starting attendance data fetch...');

        try {
            // Authenticate with the API
            if (!$this->authenticate()) {
                $this->error('Authentication failed');
                return 1;
            }

            // Default to yesterday's date
            $date = now()->subDay();
            $fromDate = $date->copy()->startOfDay();
            $toDate = $date->copy()->endOfDay();

            $this->info("Fetching data for date: {$date->toDateString()}");

            // Fetch attendance data for a single day
            $response = $this->fetchAttendanceData($fromDate, $toDate);

            if (empty($response)) {
                return $this->info('No attendance data found for the specified date.');
            }

            // Log the raw response type and structure
            $this->info("Response type: " . gettype($response));
            
            // Convert response to array if it's an object
            if (is_object($response)) {
                $response = (array)$response;
            }
            
            // If it's not an array at this point, log an error and return
            if (!is_array($response)) {
                $this->error("Unexpected response type after conversion: " . gettype($response));
                return 1;
            }
            
            // If it's an associative array, convert it to a list
            if (!empty($response) && !is_numeric(array_key_first($response))) {
                $this->info("Converting associative array to list");
                $response = array_values($response);
            }
            
            $this->info("Processing " . count($response) . " records from API");
            
            // Log the structure of the first few records
            $sampleSize = min(3, count($response));
            for ($i = 0; $i < $sampleSize; $i++) {
                if (isset($response[$i])) {
                    $record = $response[$i];
                    $recordType = gettype($record);
                    $this->info("Record #$i type: $recordType");
                    
                    if (is_array($record) || is_object($record)) {
                        $recordArray = (array)$record;
                        $this->info("Record #$i keys: " . implode(', ', array_keys($recordArray)));
                        $this->info("Record #$i content: " . json_encode($recordArray));
                    } else {
                        $this->info("Record #$i value: " . $record);
                    }
                } else {
                    $this->warn("No data at index $i");
                }
            }

            $this->info("Processing " . count($response) . " records from API");

            $bar = $this->output->createProgressBar(count($response));
            $bar->start();

            $processed = 0;
            $skipped = 0;
            
            foreach ($response as $index => $record) {
                try {
                    $this->info("Processing record #$index: " . json_encode($record));
                    
                    // Handle object or array record
                    if (is_object($record)) {
                        $record = (array)$record;
                    }
                    
                    // Extract employee ID from the record
                    $employeeId = $record['empcode'] ?? $record['EmpCode'] ?? null;
                    
                    // If empcode is an array/object, try to get the value
                    if (is_array($employeeId) || is_object($employeeId)) {
                        $employeeId = $employeeId['empcode'] ?? $employeeId['EmpCode'] ?? null;
                    }
                    
                    // If still no employee ID, try to get it from the name field if it's an object/array
                    if (!$employeeId && isset($record['name']) && (is_array($record['name']) || is_object($record['name']))) {
                        $nameData = (array)$record['name'];
                        $employeeId = $nameData['empcode'] ?? $nameData['EmpCode'] ?? null;
                    }
                    
                    if (!$employeeId) {
                        $this->warn("Skipping record - No employee ID found. Record: " . json_encode($record));
                        $skipped++;
                        $bar->advance();
                        continue;
                    }
                    
                    $this->info("Processing employee ID: $employeeId");
                    
                    $employee = $this->processEmployee($record);
                    if ($employee) {
                        $this->processAttendance($employee, $record);
                        $processed++;
                    } else {
                        $this->warn("Failed to process employee with ID: " . ($record['empcode'] ?? 'Unknown'));
                        $skipped++;
                    }
                } catch (\Exception $e) {
                    $this->error("Error processing record: " . $e->getMessage());
                    \Log::error('Error processing attendance record', [
                        'error' => $e->getMessage(),
                        'record' => $record,
                        'trace' => $e->getTraceAsString()
                    ]);
                    $skipped++;
                }
                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);
            $this->info("Successfully processed {$processed} out of " . count($response) . " records");
            
            if (isset($e)) {
                $this->warn("Some records had errors. Check the logs for details.");
            }

        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    protected function authenticate()
    {
        try {
            $credentials = [
                'UserName' => 'hr@shreejiquarry.com',
                'Password' => '1234',
                'authkey' => 'Shreeji@123'
            ];

            $this->info("Authenticating with API...");
            
            $response = Http::timeout(30)
                ->retry(3, 100)
                ->post("$this->apiBaseUrl/token", $credentials);

            if ($response->successful()) {
                $responseBody = $response->body();
                
                // The API returns the JWT token directly as the response body
                if (!empty($responseBody)) {
                    $this->authToken = $responseBody;
                    $this->info("Authentication successful");
                    return true;
                }
                
                $this->error("Authentication failed: Empty token in response");
                return false;
            }
            
            $this->error("Authentication failed with status: " . $response->status());
            $this->error("Response: " . $response->body());
            return false;
            
        } catch (\Exception $e) {
            $this->error("Authentication error: " . $e->getMessage());
            $this->error("Trace: " . $e->getTraceAsString());
            return false;
        }
    }

    protected function fetchAttendanceData($fromDate, $toDate)
    {
        try {
            // Using the exact payload from the user
            $payload = [
                'employeeId' => '0',
                'fromDate' => '2025-07-23T00:00:00',
                'toDate' => '2025-07-23T23:59:59'
            ];

            $url = "$this->apiBaseUrl/Timesheetpunchclocks/GetPunchData";
            
            $this->info("Making API request to: $url");
            $this->info("With payload: " . json_encode($payload));

            // Create a Guzzle client
            $client = new \GuzzleHttp\Client([
                'timeout' => 60,
            ]);

            try {
                $response = $client->request('GET', $url, [
                    'headers' => [
                        'Accept' => 'application/json',
                        'Authorization' => 'Bearer ' . $this->authToken,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $payload,
                ]);

                // Convert the response to a Laravel response
                $response = new \Illuminate\Http\Client\Response(
                    $response,
                    new \GuzzleHttp\Psr7\Response(200, [], $response->getBody()->getContents())
                );
            } catch (\GuzzleHttp\Exception\RequestException $e) {
                $response = new \Illuminate\Http\Client\Response(
                    $e->getResponse(),
                    $e->getResponse()
                );
            }

            if ($response->successful()) {
                // Log response details
                $this->info("Response Status: " . $response->status());
                
                // Get the raw response body
                $rawResponse = $response->body();
                
                // Save the raw response to a file for inspection
                $logPath = storage_path('logs/attendance_raw_' . now()->format('Y-m-d_His') . '.json');
                file_put_contents($logPath, $rawResponse);
                $this->info("Raw response saved to: " . $logPath);
                
                $this->info("Raw response length: " . strlen($rawResponse) . " bytes");
                
                // Log the first and last 200 characters of the response
                $previewLength = 200;
                $previewStart = substr($rawResponse, 0, $previewLength);
                $previewEnd = substr($rawResponse, -$previewLength);
                $this->info("Response start: " . $previewStart);
                $this->info("Response end: " . $previewEnd);
                
                // Try to decode the JSON response
                $responseData = json_decode($rawResponse, true);
                
                // Log JSON decoding errors
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->error("JSON decode error: " . json_last_error_msg());
                    
                    // Try to fix common JSON issues
                    $fixedJson = $rawResponse;
                    
                    // Remove any BOM characters
                    $fixedJson = preg_replace('/\x{FEFF}/u', '', $fixedJson);
                    
                    // Try to decode again
                    $responseData = json_decode($fixedJson, true);
                    
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $this->error("Still unable to decode JSON after basic cleaning");
                        return [];
                    }
                    
                    $this->info("Successfully decoded JSON after basic cleaning");
                }
                
                // Check if the response has the expected structure
                if (!isset($responseData['punchData']) || !is_array($responseData['punchData'])) {
                    $this->error("Unexpected response format. Expected 'punchData' array.");
                    $this->info("Available keys: " . implode(', ', array_keys($responseData)));
                    return [];
                }
                
                // Extract the punchData array
                $data = $responseData['punchData'];
                $this->info("Found " . count($data) . " attendance records in punchData");
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->error("Failed to decode JSON response: " . json_last_error_msg());
                    $this->error("Response start: " . substr($rawResponse, 0, 200));
                    return [];
                }
                
                // Log the type and structure of the response data
                $this->info("Decoded response type: " . gettype($data));
                
                if (is_array($data)) {
                    $this->info("Response is an array with " . count($data) . " items");
                    
                    // If it's an associative array, log the keys
                    if (count($data) > 0 && !is_numeric(array_key_first($data))) {
                        $this->info("Response is an associative array with keys: " . implode(', ', array_keys($data)));
                    }
                    
                    // Log sample records for debugging
                    $sampleSize = min(3, count($data));
                    for ($i = 0; $i < $sampleSize; $i++) {
                        if (isset($data[$i])) {
                            $this->info("Sample record #$i type: " . gettype($data[$i]));
                            if (is_array($data[$i])) {
                                $this->info("Sample record #$i keys: " . implode(', ', array_keys($data[$i])));
                            }
                            $this->info("Sample record #$i: " . json_encode($data[$i]));
                        } else {
                            $this->warn("No data at index $i");
                        }
                    }
                } elseif (is_object($data)) {
                    $this->info("Response is an object of type: " . get_class($data));
                    $this->info("Object properties: " . implode(', ', array_keys(get_object_vars($data))));
                }
                
                // If decoding failed, try to clean the response
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->warn("Initial JSON decode failed: " . json_last_error_msg());
                    
                    // Try to fix common JSON issues
                    $this->warn("Attempting to clean response...");
                    $cleanedResponse = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $rawResponse);
                    $data = json_decode($cleanedResponse, true);
                    
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $this->error("Failed to decode JSON response after cleaning: " . json_last_error_msg());
                        
                        // Try to extract JSON from the response
                        if (preg_match('/\{[^\{\}]*\}/', $rawResponse, $matches)) {
                            $this->warn("Found potential JSON in response, attempting to extract...");
                            $data = json_decode($matches[0], true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $this->info("Successfully extracted JSON from response");
                            } else {
                                $this->error("Failed to decode extracted JSON: " . json_last_error_msg());
                                return [];
                            }
                        } else {
                            $this->error("No valid JSON found in response");
                            return [];
                        }
                    }
                }
                
                $this->info("API Response Status: " . $response->status());
                
                // If data is an object, convert to array
                if (is_object($data)) {
                    $data = (array)$data;
                }
                
                // If data is an array, process it
                if (is_array($data) && !empty($data)) {
                    $this->info("Processing API response with " . count($data) . " records");
                    
                    // Process each record
                    $processedData = [];
                    
                    // The response seems to be a single record containing multiple employee records
                    foreach ($data as $record) {
                        // Convert object to array if needed
                        if (is_object($record)) {
                            $record = (array)$record;
                        }
                        
                        // Check if this is the main container with employee records
                        if (isset($record['empcode']) && is_array($record['empcode'])) {
                            // This is a container with multiple employee records
                            foreach ($record as $employeeRecord) {
                                if (is_object($employeeRecord)) {
                                    $employeeRecord = (array)$employeeRecord;
                                }
                                
                                if (is_array($employeeRecord) && !empty($employeeRecord['empcode'])) {
                                    $processedData[] = $employeeRecord;
                                }
                            }
                        } elseif (is_array($record) && !empty($record)) {
                            // This is a direct employee record
                            $processedData[] = $record;
                        }
                    }
                    
                    $this->info("Processed " . count($processedData) . " employee records");
                    
                    // Log sample record if available
                    if (!empty($processedData[0])) {
                        $sampleRecord = $processedData[0];
                        $this->info("Sample record structure: " . json_encode($sampleRecord, JSON_PRETTY_PRINT));
                        $this->info("Sample record keys: " . implode(', ', array_keys($sampleRecord)));
                    }
                    
                    return $processedData;
                } else {
                    $this->info("Response data is not in expected format: " . gettype($data));
                    if (!empty($data)) {
                        $this->info("Response content: " . json_encode($data, JSON_PRETTY_PRINT));
                    }
                }
                
                return [];
            } else {
                $this->error("API Request failed with status: " . $response->status());
                $this->error("Response headers: " . json_encode($response->headers()));
                $this->error("Response body: " . $response->body());
                return [];
            }
        } catch (\Exception $e) {
            $this->error("Exception while fetching attendance data: " . $e->getMessage());
            $this->error("Trace: " . $e->getTraceAsString());
            return [];
        }
    }

    protected function processEmployee($record)
    {
        // First, log the entire record to understand its structure
        $this->info("Processing employee record: " . json_encode($record));
        
        // Try different possible field names for employee ID
        $employeeId = $record['empcode'] ?? $record['employeeId'] ?? $record['EmployeeID'] ?? $record['EMPLOYEE_ID'] ?? null;

        if (!$employeeId) {
            $this->error('No employee ID found in record. Available fields: ' . implode(', ', array_keys($record)));
            return null;
        }

        // Check if employee exists
        $employee = Employee::where('employee_id', $employeeId)->first();

        if (!$employee) {
            $this->info("Creating new employee with ID: {$employeeId}");
            
            // Create a default department if none exists
            $department = Department::first();
            if (!$department) {
                $department = Department::create([
                    'name' => 'General',
                    'description' => 'General Department'
                ]);
            }

            // Create a default designation if none exists
            $designation = Designation::first();
            if (!$designation) {
                $designation = Designation::create([
                    'name' => 'Employee',
                    'description' => 'Regular Employee'
                ]);
            }

            // Extract name from the record
            $fullName = $record['EmployeeName'] ?? $record['Name'] ?? 'Employee ' . $employeeId;
            $nameParts = explode(' ', $fullName, 2);
            $firstName = $nameParts[0];
            $lastName = $nameParts[1] ?? '';

            // Create the employee
            $employee = Employee::create([
                'employee_id' => $employeeId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $record['Email'] ?? 'emp_' . $employeeId . '@example.com',
                'phone' => $record['Phone'] ?? $record['Mobile'] ?? null,
                'department_id' => $department->id,
                'designation_id' => $designation->id,
                'joining_date' => now(),
                'is_active' => true,
                'address' => 'Address not set',
                'city' => 'City not set',
                'state' => 'State not set',
                'country' => 'Country not set',
                'postal_code' => '000000',
                'gender' => 'other',
                'date_of_birth' => now()->subYears(25),
                'status' => 'active'
            ]);

            // Create a default user account for the employee
            $user = User::create([
                'name' => $employee->first_name . ' ' . $employee->last_name,
                'email' => $employee->email,
                'password' => Hash::make('password'), // Default password
                'employee_id' => $employee->id,
                'is_active' => true,
            ]);

            // Assign default role
            $role = Role::where('name', 'employee')->first();
            if ($role) {
                $user->assignRole($role);
            }
            
            $this->info("Successfully created employee: {$employee->first_name} {$employee->last_name} (ID: {$employee->employee_id})");
        }

        return $employee;
    }

    protected function parseApiDate($dateString)
    {
        if (empty($dateString)) return null;
        // Try d/m/Y H:i:s
        if (preg_match('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}$/', $dateString)) {
            try {
                return Carbon::createFromFormat('d/m/Y H:i:s', $dateString);
            } catch (\Exception $e) {
                $this->error("Could not parse '{$dateString}' as d/m/Y H:i:s: " . $e->getMessage());
            }
        }
        // Fallback to Carbon::parse
        try {
            return Carbon::parse($dateString);
        } catch (\Exception $e) {
            $this->error("Could not parse '{$dateString}': " . $e->getMessage());
            return null;
        }
    }

    protected function processAttendance($employee, $record)
    {
        // Try different field name variations for punch data
        $punchDateTime = $record['punchDate'] ?? $record['punchDateTime'] ?? $record['PunchDateTime'] ?? 
                        $record['punch_date_time'] ?? $record['Punch_Date_Time'] ?? null;
        
        $punchType = strtoupper($record['punchType'] ?? $record['PunchType'] ?? 
                               $record['punch_type'] ?? $record['Punch_Type'] ?? 'IN');
        
        if (!$punchDateTime) {
            $this->warn("No punch date/time found for employee {$employee->employee_id}");
            return null;
        }
        
        $punchTime = $this->parseApiDate($punchDateTime);
        if (!$punchTime) {
            $this->warn("Could not parse punch time: {$punchDateTime}");
            return null;
        }
        
        $attendanceDate = $punchTime->format('Y-m-d');
        
        // Get or create attendance record
        $attendance = Attendance::firstOrNew([
            'employee_id' => $employee->id,
            'date' => $attendanceDate
        ]);
        
        // Update check-in or check-out based on punch type
        if ($punchType === 'IN') {
            if (!$attendance->check_in || $punchTime->lt($attendance->check_in)) {
                $attendance->check_in = $punchTime;
                $this->info("Updated check-in: " . $punchTime->format('Y-m-d H:i:s'));
            }
        } elseif ($punchType === 'OUT') {
            if (!$attendance->check_out || $punchTime->gt($attendance->check_out)) {
                $attendance->check_out = $punchTime;
                $this->info("Updated check-out: " . $punchTime->format('Y-m-d H:i:s'));
            }
        }
        
        // Determine status
        $status = $this->determineAttendanceStatus($attendance->check_in, $attendance->check_out);
        $attendance->status = $status;
        
        // Calculate metrics
        $this->calculateAttendanceMetrics($attendance);
        
        // Add notes
        if (isset($record['remarks']) || isset($record['Remarks'])) {
            $attendance->notes = $record['remarks'] ?? $record['Remarks'];
        }
        
        $attendance->save();
        
        $this->info("Saved attendance with status: {$status}");
        
        return $attendance;
    }

    protected function determineAttendanceStatus($checkIn, $checkOut)
    {
        if (!$checkIn && !$checkOut) {
            return Attendance::STATUS_ABSENT;
        }
        
        if ($checkIn && !$checkOut) {
            return Attendance::STATUS_HALF_DAY;
        }
        
        if (!$checkIn && $checkOut) {
            return Attendance::STATUS_HALF_DAY;
        }
        
        if ($checkIn && $checkOut) {
            $totalMinutes = $checkOut->diffInMinutes($checkIn);
            
            if ($totalMinutes < 240) { // Less than 4 hours
                return Attendance::STATUS_HALF_DAY;
            }
            
            return Attendance::STATUS_PRESENT;
        }
        
        return Attendance::STATUS_ABSENT;
    }
    
    protected function calculateAttendanceMetrics($attendance)
    {
        if (!$attendance->check_in || !$attendance->check_out) {
            $attendance->total_hours = 0;
            $attendance->is_late = false;
            $attendance->is_early_departure = false;
            $attendance->is_overtime = false;
            $attendance->overtime_minutes = 0;
            return;
        }
        
        $checkIn = $attendance->check_in;
        $checkOut = $attendance->check_out;
        
        // Calculate total working hours
        $totalMinutes = $checkOut->diffInMinutes($checkIn);
        $attendance->total_hours = round($totalMinutes / 60, 2);
        
        // Check for late arrival (after 9:30 AM)
        $lateTime = Carbon::parse($checkIn->format('Y-m-d') . ' 09:30:00');
        $attendance->is_late = $checkIn->gt($lateTime);
        
        // Check for early departure (before 6:00 PM)
        $earlyTime = Carbon::parse($checkOut->format('Y-m-d') . ' 18:00:00');
        $attendance->is_early_departure = $checkOut->lt($earlyTime);
        
        // Calculate overtime (after 8 hours of work)
        $regularMinutes = 8 * 60; // 8 hours in minutes
        $overtimeMinutes = max(0, $totalMinutes - $regularMinutes);
        $attendance->overtime_minutes = $overtimeMinutes;
        $attendance->is_overtime = $overtimeMinutes > 0;
    }
}

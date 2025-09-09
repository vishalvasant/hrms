<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class FetchDailyAttendance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:fetch-daily 
                            {date? : The date to fetch attendance for (YYYY-MM-DD)}
                            {--days=1 : Number of days to fetch, including the specified date}
                            {--retry=1 : Number of retry attempts for failed requests}
                            ';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch and process attendance data for a specific day from external API';
    
    /**
     * The number of seconds to wait between retries.
     *
     * @var int
     */
    protected $retryDelay = 5; // seconds
    
    /**
     * Base URL for the attendance API
     * 
     * @var string
     */
    protected $apiBaseUrl;
    
    /**
     * Authentication token for the API
     * 
     * @var string|null
     */
    protected $authToken = null;
    
    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        
        // Get API base URL from environment with fallback
        $this->apiBaseUrl = rtrim(env('ATTENDANCE_API_URL', 'https://accueracloud.com:44308/api'), '/');
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting attendance fetch process...');
        
        // Set up logging context
        $logContext = [
            'date' => $this->argument('date') ?? 'yesterday',
            'days' => $this->option('days'),
            'retry' => $this->option('retry')
        ];
        
        $this->info('Command options: ' . json_encode($logContext, JSON_PRETTY_PRINT));
        
        // Parse the date parameter or default to yesterday
        $date = $this->argument('date') ? Carbon::parse($this->argument('date')) : now()->subDay();
        $days = (int)$this->option('days');
        $retryCount = (int)$this->option('retry');
        
        // Validate days parameter
        if ($days < 1 || $days > 30) {
            $this->error('Days parameter must be between 1 and 30');
            return 1;
        }
        
        // Process each day
        $success = true;
        $processedDays = 0;
        
        for ($i = 0; $i < $days; $i++) {
            $currentDate = $date->copy()->subDays($i);
            $fromDate = $currentDate->copy()->startOfDay();
            $toDate = $currentDate->copy()->endOfDay();
            
            $this->info(str_repeat('=', 80));
            $this->info("Processing attendance data for date: {$currentDate->toDateString()} (Day " . ($i + 1) . " of {$days})");
            
            // Try to process the day with retries
            $attempt = 1;
            $daySuccess = false;
            
            while ($attempt <= $retryCount && !$daySuccess) {
                if ($attempt > 1) {
                    $this->warn("Attempt {$attempt} of {$retryCount} for {$currentDate->toDateString()}");
                    sleep($this->retryDelay);
                }
                
                $daySuccess = $this->processDay($fromDate, $toDate, $currentDate);
                
                if (!$daySuccess) {
                    $this->error("Attempt {$attempt} failed for {$currentDate->toDateString()}");
                    $attempt++;
                } else {
                    $processedDays++;
                    $this->info("Successfully processed {$currentDate->toDateString()}");
                }
            }
            
            if (!$daySuccess) {
                $this->error("Failed to process {$currentDate->toDateString()} after {$retryCount} attempts");
                $success = false;
            }
        }
        
        $this->info(str_repeat('=', 80));
        
        if ($success) {
            $this->info("Successfully processed {$processedDays} day(s) of attendance data");
            return 0;
        } else {
            $this->error("Completed with errors. Processed {$processedDays} of {$days} day(s)");
            return 1;
        }
    }
    
    /**
     * Process attendance data for a single day
     * 
     * @param Carbon $fromDate Start of the day
     * @param Carbon $toDate End of the day
     * @param Carbon $currentDate The current date being processed
     * @return bool True if processing was successful, false otherwise
     */
    protected function processDay($fromDate, $toDate, $currentDate)
    {
        $this->info("Fetching attendance data for date: {$currentDate->toDateString()}");
        
        try {
            // Authenticate with the API
            if (!$this->authenticate()) {
                $this->error('Authentication failed');
                return false;
            }

            // Fetch attendance data
            $attendanceData = $this->fetchAttendanceData($fromDate, $toDate);

            if (empty($attendanceData)) {
                $this->info('No attendance data found for the specified date.');
                return true; // Not an error, just no data
            }

            // Log sample of the data for debugging
            $recordCount = count($attendanceData);
            $sampleSize = min(5, $recordCount);
            
            $this->info("Processing {$recordCount} attendance records...");
            $this->info("Sample of first {$sampleSize} records:");
            
            // Log sample records for debugging
            foreach (array_slice($attendanceData, 0, $sampleSize) as $index => $record) {
                $this->debug("Record #{$index}:");
                $this->debug("  - Type: " . gettype($record));
                
                if (is_array($record) || is_object($record)) {
                    foreach ((array)$record as $key => $value) {
                        $this->debug(sprintf("  - %-20s: %s", $key, 
                            is_scalar($value) ? $value : json_encode($value)));
                    }
                } else {
                    $this->debug("  - Value: " . $record);
                }
                $this->debug(str_repeat('-', 40));
            }
            
            // Initialize progress bar
            $progressBar = $this->output->createProgressBar($recordCount);
            $progressBar->setFormat("%current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s%\n%message%");
            $progressBar->setMessage('Starting...');
            $progressBar->start();
            
            $processed = 0;
            $errors = [];
            
            // Process each record
            foreach ($attendanceData as $index => $record) {
                $recordNumber = $index + 1;
                $progressBar->setMessage("Processing record {$recordNumber}/{$recordCount}");
                
                try {
                    // Convert to array if it's an object
                    if (is_object($record)) {
                        $record = (array)$record;
                        $this->debug("Converted record to array");
                    }
                    
                    // Skip if not an array
                    if (!is_array($record)) {
                        $errorMsg = "Skipping record #{$recordNumber}: Not an array or object";
                        $this->warn($errorMsg);
                        $errors[] = $errorMsg;
                        $progressBar->advance();
                        continue;
                    }
                    
                    // Process employee
                    $employee = $this->processEmployee($record, $index);
                    if (!$employee) {
                        $errorMsg = "Skipping record #{$recordNumber}: Could not process employee data";
                        $this->warn($errorMsg);
                        $errors[] = $errorMsg;
                        $progressBar->advance();
                        continue;
                    }
                    
                    // Process attendance
                    $this->processAttendance($employee, $record, $currentDate);
                    $processed++;
                    
                    // Log progress every 10 records
                    if (($recordNumber % 10) === 0) {
                        $this->debug("Processed {$recordNumber} records, {$processed} successful");
                    }
                    
                } catch (\Exception $e) {
                    $errorMsg = "Error processing record #{$recordNumber}: " . $e->getMessage();
                    $this->error($errorMsg);
                    
                    // Log detailed error
                    $this->debug("Error details: " . $e->getTraceAsString());
                    
                    // Log to application log
                    Log::error('Error processing attendance record', [
                        'record_index' => $index,
                        'error' => $e->getMessage(),
                        'record_type' => gettype($record),
                        'record_value' => is_array($record) || is_object($record) ? 
                            json_encode($record) : $record,
                        'trace' => $e->getTraceAsString()
                    ]);
                    
                    $errors[] = $errorMsg;
                }
                
                $progressBar->advance();
                
                // Small delay to prevent overwhelming the system
                if (($recordNumber % 50) === 0) {
                    usleep(100000); // 100ms delay every 50 records
                }
            }
            
            // Finish progress bar
            $progressBar->setMessage('Completed');
            $progressBar->finish();
            
            // Print summary
            $this->newLine(2);
            $this->info("Processing complete for {$currentDate->toDateString()}");
            $this->info("Total records: {$recordCount}");
            $this->info("Successfully processed: {$processed}");
            
            if (!empty($errors)) {
                $errorCount = count($errors);
                $this->warn("Encountered {$errorCount} errors during processing");
                
                // Log first few errors
                $maxErrorsToShow = 5;
                $errorsToShow = array_slice($errors, 0, $maxErrorsToShow);
                
                foreach ($errorsToShow as $error) {
                    $this->warn("- {$error}");
                }
                
                if ($errorCount > $maxErrorsToShow) {
                    $this->warn(sprintf("- ... and %d more errors", $errorCount - $maxErrorsToShow));
                }
                
                $this->info("Check the application logs for complete error details");
            }

        } catch (\Exception $e) {
            $errorMsg = "Error processing day {$currentDate->toDateString()}: " . $e->getMessage();
            $this->error($errorMsg);
            
            Log::error('Error in FetchDailyAttendance command', [
                'date' => $currentDate->toDateString(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return false;
        }
        
        return true;
    }

    /**
     * Authenticate with the attendance system API
     * 
     * @param int $attempt Current attempt number (for retries)
     * @param int $maxAttempts Maximum number of authentication attempts
     * @return bool True if authentication was successful, false otherwise
     */
    protected function authenticate($attempt = 1, $maxAttempts = 3)
    {
        $requestId = uniqid('auth_');
        $this->info(sprintf("[%s] Attempting to authenticate with the attendance system (Attempt %d/%d)...", 
            $requestId, $attempt, $maxAttempts));
        
        // Get credentials from environment variables with fallback to defaults
        $credentials = [
            'UserName' => env('ATTENDANCE_API_USERNAME', 'hr@shreejiquarry.com'),
            'Password' => env('ATTENDANCE_API_PASSWORD', '1234'),
            'authkey' => env('ATTENDANCE_API_AUTH_KEY', 'Shreeji@123')
        ];
        
        // Mask sensitive information for logging
        $loggableCredentials = array_merge([], $credentials);
        $loggableCredentials['Password'] = '***';
        $loggableCredentials['authkey'] = '***';
        
        $this->debug(sprintf("[%s] Using credentials: %s", $requestId, 
            json_encode($loggableCredentials, JSON_PRETTY_PRINT)));
        
        // Validate credentials
        if (empty($credentials['UserName']) || empty($credentials['Password']) || empty($credentials['authkey'])) {
            $errorMsg = 'API credentials are not properly configured. Please check your .env file.';
            $this->error($errorMsg);
            
            Log::error($errorMsg, [
                'request_id' => $requestId,
                'credentials_configured' => [
                    'has_username' => !empty($credentials['UserName']),
                    'has_password' => !empty($credentials['Password']),
                    'has_authkey' => !empty($credentials['authkey'])
                ]
            ]);
            
            return false;
        }

        $authUrl = "$this->apiBaseUrl/token";
        $this->debug(sprintf("[%s] Authentication endpoint: %s", $requestId, $authUrl));
        
        try {
            $startTime = microtime(true);
            
            // Make the authentication request with retry logic
            $response = Http::withOptions([
                'verify' => false, // Only for development, use proper SSL in production
                'timeout' => 30, // 30 seconds timeout
                'connect_timeout' => 10, // 10 seconds connection timeout
            ])
            ->retry(3, 1000, function ($exception, $request) use ($requestId) {
                $errorMsg = sprintf("[%s] Authentication attempt failed: %s", 
                    $requestId, 
                    $exception->getMessage()
                );
                
                $this->warn($errorMsg);
                
                // Log the failure
                Log::warning($errorMsg, [
                    'request_id' => $requestId,
                    'exception' => [
                        'class' => get_class($exception),
                        'code' => $exception->getCode(),
                        'message' => $exception->getMessage(),
                        'trace' => $exception->getTraceAsString()
                    ]
                ]);
                
                // Only retry on connection timeouts or server errors
                return $exception instanceof \Illuminate\Http\Client\ConnectionException || 
                       $exception->getCode() >= 500;
            })
            ->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-Request-ID' => $requestId,
            ])
            ->post($authUrl, $credentials);
            
            $duration = round((microtime(true) - $startTime) * 1000, 2); // in ms
            $statusCode = $response->status();
            $responseBody = $response->body();
            
            // Log the response
            $this->debug(sprintf(
                "[%s] Authentication response in %dms - Status: %d, Body: %s",
                $requestId,
                $duration,
                $statusCode,
                strlen($responseBody) > 1000 ? substr($responseBody, 0, 1000) . '...' : $responseBody
            ));
            
            // Handle successful authentication
            if ($response->successful()) {
                if (!empty($responseBody)) {
                    $this->authToken = trim($responseBody, '"'); // Remove any quotes from the token
                    
                    // Log successful authentication (without sensitive data)
                    $this->info(sprintf("[%s] ✅ Successfully authenticated with the attendance system", $requestId));
                    Log::info('Authentication successful', [
                        'request_id' => $requestId,
                        'token_length' => strlen($this->authToken),
                        'response_time_ms' => $duration,
                        'status_code' => $statusCode
                    ]);
                    
                    return true;
                }
                
                // Empty response body
                $errorMsg = "Authentication failed: Empty response body";
                $this->error(sprintf("[%s] %s", $requestId, $errorMsg));
                Log::error($errorMsg, [
                    'request_id' => $requestId,
                    'status_code' => $statusCode,
                    'response_headers' => $response->headers()
                ]);
                
                return false;
            }
            
            // Handle authentication failures
            $errorMsg = sprintf("Authentication failed with status: %d", $statusCode);
            $this->error(sprintf("[%s] %s", $requestId, $errorMsg));
            
            // Prepare error details for logging
            $errorDetails = [
                'request_id' => $requestId,
                'status_code' => $statusCode,
                'response_headers' => $response->headers(),
                'response_body' => $responseBody
            ];
            
            // Try to parse error details if available
            if (!empty($responseBody)) {
                $decoded = json_decode($responseBody, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $errorDetails['error_details'] = $decoded;
                    $this->debug(sprintf("[%s] Error details: %s", $requestId, 
                        json_encode($decoded, JSON_PRETTY_PRINT)));
                }
            }
            
            // Log the error
            Log::error($errorMsg, $errorDetails);
            
            // Special handling for rate limiting (429) - wait and retry
            if ($statusCode === 429 && $attempt < $maxAttempts) {
                $retryAfter = $response->header('Retry-After') ?: 5; // Default to 5 seconds
                $this->warn(sprintf("[%s] Rate limited. Waiting %d seconds before retry...", 
                    $requestId, $retryAfter));
                
                sleep($retryAfter);
                return $this->authenticate($attempt + 1, $maxAttempts);
            }
            
            // Handle 401 Unauthorized (invalid credentials)
            if ($statusCode === 401) {
                $this->error(sprintf("[%s] Invalid credentials. Please check your username, password, and auth key.", 
                    $requestId));
                return false;
            }
            
            // For other errors, retry with exponential backoff
            if ($attempt < $maxAttempts) {
                $retryDelay = $this->calculateRetryDelay($attempt);
                $this->warn(sprintf("[%s] Retrying in %d seconds... (Attempt %d/%d)", 
                    $requestId, $retryDelay, $attempt, $maxAttempts));
                
                sleep($retryDelay);
                return $this->authenticate($attempt + 1, $maxAttempts);
            }
            
            return false;
            
        } catch (\Exception $e) {
            $errorMsg = sprintf('Authentication error: %s', $e->getMessage());
            $this->error(sprintf("[%s] %s", $requestId, $errorMsg));
            
            // Log the full error with stack trace
            Log::error($errorMsg, [
                'request_id' => $requestId,
                'exception' => [
                    'class' => get_class($e),
                    'code' => $e->getCode(),
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ]
            ]);
            
            // Retry on connection errors with exponential backoff
            if (($e instanceof \Illuminate\Http\Client\ConnectionException || 
                 $e instanceof \GuzzleHttp\Exception\ConnectException) && 
                $attempt < $maxAttempts) {
                
                $retryDelay = $this->calculateRetryDelay($attempt);
                $this->warn(sprintf("[%s] Connection error. Retrying in %d seconds... (Attempt %d/%d)", 
                    $requestId, $retryDelay, $attempt, $maxAttempts));
                
                sleep($retryDelay);
                return $this->authenticate($attempt + 1, $maxAttempts);
            }
            
            return false;
        }
    }

    /**
     * Output a debug message if debug mode is enabled
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    protected function debug($message, array $context = [])
    {
        if (!$this->output->isVerbose()) {
            return;
        }

        $formattedMessage = sprintf("[DEBUG] %s", $message);
        
        if (!empty($context)) {
            $formattedMessage .= PHP_EOL . json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }
        
        $this->line($formattedMessage, null, 'v');
    }
    
    /**
     * Calculate the delay before retrying a failed request with exponential backoff and jitter
     * 
     * @param int $attempt Current attempt number
     * @return int Delay in seconds
     */
    protected function calculateRetryDelay($attempt)
    {
        // Exponential backoff: 2^attempt seconds, capped at 60 seconds
        $baseDelay = min(pow(2, $attempt), 60);
        
        // Add jitter: random value between 0 and 1 second to avoid thundering herd problem
        $jitter = mt_rand(0, 1000) / 1000; // Random value between 0 and 1
        
        $delay = $baseDelay + $jitter;
        
        $this->debug(sprintf(
            "Calculated retry delay: %.2f seconds (base: %.2f, jitter: %.2f, attempt: %d)",
            $delay,
            $baseDelay,
            $jitter,
            $attempt
        ));
        
        return $delay;
    }
    
    /**
     * Fetch attendance data from the API for the given date range with retry logic
     * 
     * @param \Carbon\Carbon $fromDate Start date for the query
     * @param \Carbon\Carbon $toDate End date for the query
     * @param int $currentAttempt Current attempt number (for retries)
     * @param int $maxAttempts Maximum number of attempts
     * @return array Array of attendance records
     */
    protected function fetchAttendanceData($fromDate, $toDate, $currentAttempt = 1, $maxAttempts = 3)
    {
        $this->info(sprintf("Fetching attendance data [Attempt %d/%d] from %s to %s", 
            $currentAttempt, 
            $maxAttempts,
            $fromDate->toIso8601String(), 
            $toDate->toIso8601String()
        ));
        
        // Validate authentication
        if (!$this->authToken) {
            $this->warn('No authentication token available. Attempting to authenticate...');
            if (!$this->authenticate()) {
                $this->error('Cannot fetch data: Authentication failed');
                return [];
            }
        }
        
        // Prepare the request URL and payload
        $url = "$this->apiBaseUrl/Timesheetpunchclocks/GetPunchData";
        $payload = [
            'employeeId' => '0',
            'fromDate' => $fromDate->format('Y-m-d\TH:i:s'),
            'toDate' => $toDate->format('Y-m-d\TH:i:s')
        ];
        
        $this->info("Making API request to: $url");
        $this->info("With payload: " . json_encode($payload));

        try {
            // Create a Guzzle client
            $client = new \GuzzleHttp\Client([
                'timeout' => 60,
            ]);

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
                
                return $responseData['punchData'];
            }
            
            // Handle 401 Unauthorized (token expired)
            if ($response->status() === 401) {
                $this->warn("Authentication token expired or invalid");
                
                // Only try to re-authenticate on the first 401
                if ($currentAttempt === 1) {
                    $this->info("Attempting to re-authenticate...");
                    if ($this->authenticate()) {
                        $this->info("Retrying with new authentication token...");
                        return $this->fetchAttendanceData($fromDate, $toDate, $currentAttempt + 1, $maxAttempts);
                    }
                }
                
                $this->error("Authentication failed after multiple attempts");
                return [];
            }
            
            // Handle 5xx server errors with retry logic
            if ($response->status() >= 500 && $response->status() < 600) {
                $errorMsg = "Server error ({$response->status()}) while fetching attendance data";
                
                if ($currentAttempt < $maxAttempts) {
                    $retryDelay = $this->calculateRetryDelay($currentAttempt);
                    $this->warn("{$errorMsg}. Retrying in {$retryDelay} seconds... (Attempt {$currentAttempt}/{$maxAttempts})");
                    sleep($retryDelay);
                    return $this->fetchAttendanceData($fromDate, $toDate, $currentAttempt + 1, $maxAttempts);
                } else {
                    $this->error("{$errorMsg}. Max retry attempts reached.");
                    return [];
                }
            }
            
            // Handle other non-200 responses
            if (!$response->successful()) {
                $errorDetails = [
                    'status_code' => $response->status(),
                    'url' => $url,
                    'payload' => $payload,
                ];
                
                // Try to extract error details from response body
                $errorBody = $response->body();
                if (!empty($errorBody)) {
                    $decoded = json_decode($errorBody, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $errorDetails['response'] = $decoded;
                    } else {
                        $errorDetails['response_body'] = $errorBody;
                    }
                }
                
                $this->error("API request failed: HTTP " . $response->status(), $errorDetails);
                return [];
            }
            
            // Handle empty response body
            if (empty($response->body())) {
                $this->warn('Empty response body received from API');
                return [];
            }
            
            // Parse JSON response
            $data = json_decode($response->body(), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error("Failed to parse JSON response: " . json_last_error_msg());
                $this->debug("Response body: " . $response->body());
                
                // If we can't parse the response, try to recover if it's HTML (possible proxy error page)
                if (str_contains($response->header('Content-Type'), 'text/html')) {
                    $this->warn("Received HTML response instead of JSON. Possible proxy or gateway error.");
                    
                    if ($currentAttempt < $maxAttempts) {
                        $retryDelay = $this->calculateRetryDelay($currentAttempt);
                        $this->info("Retrying in {$retryDelay} seconds... (Attempt {$currentAttempt}/{$maxAttempts})");
                        sleep($retryDelay);
                        return $this->fetchAttendanceData($fromDate, $toDate, $currentAttempt + 1, $maxAttempts);
                    }
                }
                
                return [];
            }
            
            // Log successful response summary
            $recordCount = is_array($data) ? count($data) : 0;
            $this->info(sprintf("Successfully retrieved %d attendance records", $recordCount));
            
            // Log the structure of the response for debugging (first few records)
            if ($recordCount > 0) {
                $sampleSize = min(3, $recordCount);
                $sample = array_slice($data, 0, $sampleSize);
                $this->debug(sprintf("Sample of first %d records: %s", 
                    $sampleSize, 
                    json_encode($sample, JSON_PRETTY_PRINT)
                ));
            }
            
            // Ensure we return an array
            if (!is_array($data)) {
                $this->error("Unexpected response format. Expected array, got: " . gettype($data));
                return [];
            }
            
            // Check if we have a 'punchData' key in the response
            if (isset($data['punchData']) && is_array($data['punchData'])) {
                $recordCount = count($data['punchData']);
                $this->info("Found {$recordCount} records in punchData");
                
                if ($recordCount > 0) {
                    $this->debug("First record type: " . gettype($data['punchData'][0]));
                    $this->debug("First record value: " . json_encode($data['punchData'][0], JSON_PRETTY_PRINT));
                }
                
                return $data['punchData'];
            }
            
            // If the data is an associative array with numeric keys, it's likely our records
            if (!empty($data) && is_numeric(array_key_first($data))) {
                $recordCount = count($data);
                $this->info("Found {$recordCount} records in response");
                
                if ($recordCount > 0) {
                    $this->debug("First record type: " . gettype($data[0]));
                    $this->debug("First record value: " . json_encode($data[0], JSON_PRETTY_PRINT));
                }
                
                return $data;
            }
            
            // If we get here, the structure might be different than expected
            $this->warn("Unexpected data structure. Attempting to process as single record.");
            $this->debug("Data structure: " . json_encode($data, JSON_PRETTY_PRINT));
            
            return is_array($data) ? [$data] : [];

        } catch (\Exception $e) {
            $this->error("Error fetching attendance data: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            return [];
        }
    }

    protected function processEmployee($record, $recordIndex = null)
    {
        try {
            $record = (array)$record;
            // Always use empcode as the primary employee_id field
            $empcode = $record['empcode'] ?? null;
            $this->info("Processing employee record: empcode=" . ($empcode ?? 'NULL'));
            // Try different possible field names for employee ID, but prioritize empcode
            $employeeId = $empcode ?? $record['EmployeeId'] ?? $record['employeeId'] ?? $record['EmployeeID'] ?? $record['EMPLOYEE_ID'] ?? $record['EmpID'] ?? $record['emp_id'] ?? null;
            if (!$employeeId) {
                $this->error('No employee ID found in record. Available fields: ' . implode(', ', array_keys($record)));
                return null;
            }
            // Check if employee exists by employee_id (which is empcode from API)
            $employee = Employee::where('employee_id', $employeeId)->first();
            if (!$employee) {
                $this->info("Creating new employee with employee_id (empcode): {$employeeId}");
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
                        'title' => 'Employee',
                        'department_id' => $department->id,
                        'is_active' => 1
                    ]);
                }
                // Extract name from the record
                $fullName = $record['EmployeeName'] ?? $record['Name'] ?? $record['name'] ?? 'Employee ' . $employeeId;
                $nameParts = explode(' ', $fullName, 2);
                $firstName = $nameParts[0];
                $lastName = $nameParts[1] ?? '';
                // Create the employee
                $employee = Employee::create([
                    'employee_id' => $employeeId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $record['Email'] ?? 'emp_' . $employeeId . '@example.com',
                    'phone' => $record['Phone'] ?? $record['Mobile'] ?? '0000000000',
                    'department_id' => $department->id,
                    'designation_id' => $designation->id,
                    'joining_date' => now(),
                    'is_active' => true,
                    'city' => 'Not Set',
                    'state' => 'Not Set',
                    'country' => 'Not Set',
                    'pincode' => '000000',
                    'gender' => 'other',
                    'date_of_birth' => now()->subYears(25),
                ]);
                // Create a default user account for the employee
                $user = User::create([
                    'name' => $employee->first_name . ' ' . $employee->last_name,
                    'email' => $employee->email,
                    'password' => Hash::make('password'),
                    'employee_id' => $employee->id,
                    'is_active' => true,
                ]);
                // Assign default role
                $role = \Spatie\Permission\Models\Role::firstOrCreate([
                    'name' => 'employee',
                    'guard_name' => 'web'
                ]);
                $user->assignRole($role);
                $this->info("Successfully created employee: {$employee->first_name} {$employee->last_name} (ID: {$employee->employee_id})");
            }
            return $employee;
        } catch (\Exception $e) {
            $this->error("Error processing employee record: " . $e->getMessage());
            return null;
        }
    }

    protected function processAttendance($employee, $record, $date = null)
    {
        $this->debug("Processing attendance for employee {$employee->employee_id} on date: " . ($date ? $date->format('Y-m-d') : 'null'));
        $this->debug("Record data: " . json_encode($record));
        
        // Extract date from record or use provided date
        $attendanceDate = $date ? $date->format('Y-m-d') : now()->format('Y-m-d');
        
        // Try different field name variations for punch data
        $punchDateTime = $record['punchDate'] ?? $record['punchDateTime'] ?? $record['PunchDateTime'] ?? 
                        $record['punch_date_time'] ?? $record['Punch_Date_Time'] ?? null;
        
        $punchType = strtoupper($record['punchType'] ?? $record['PunchType'] ?? 
                               $record['punch_type'] ?? $record['Punch_Type'] ?? 'IN');
        
        $this->debug("Extracted punchDateTime: {$punchDateTime}, punchType: {$punchType}");
        
        // Parse the punch date/time
        $punchTime = null;
        if ($punchDateTime) {
            $punchTime = $this->parseDateTime($punchDateTime, $date ?? now());
            $this->debug("Parsed punch time: " . ($punchTime ? $punchTime->format('Y-m-d H:i:s') : 'null'));
        }
        
        // Get existing attendance record or create new one
        $attendance = Attendance::firstOrNew([
            'employee_id' => $employee->id,
            'date' => $attendanceDate
        ]);
        
        // Initialize with null values if new record
        if (!$attendance->exists) {
            $attendance->check_in = null;
            $attendance->check_out = null;
        }
        
        // Track if we actually updated any punch data
        $punchUpdated = false;
        
        // Update check-in or check-out based on punch type - only set the relevant field
        if ($punchType === 'IN' && $punchTime) {
            // For check-in: take the earliest time of the day
            if (!$attendance->check_in || $punchTime->lt($attendance->check_in)) {
                $attendance->check_in = $punchTime;
                $punchUpdated = true;
                $this->debug("Updated check-in time: " . $punchTime->format('Y-m-d H:i:s'));
            }
        } elseif ($punchType === 'OUT' && $punchTime) {
            // For check-out: take the latest time of the day (handles 24-hour shifts)
            if (!$attendance->check_out || $punchTime->gt($attendance->check_out)) {
                $attendance->check_out = $punchTime;
                $punchUpdated = true;
                $this->debug("Updated check-out time: " . $punchTime->format('Y-m-d H:i:s'));
            }
        }
        
        // If no punch was updated, skip this record
        if (!$punchUpdated && $attendance->exists) {
            $this->debug("No punch update needed for existing record");
            return $attendance;
        }
        
        // Determine status and calculate metrics based on available punch data
        $status = $this->determineStatus($attendance->check_in, $attendance->check_out);
        $attendance->status = $status;
        
        // Calculate attendance metrics (handles single punch scenarios)
        $this->calculateAttendanceMetrics($attendance);
        
        $this->debug("Determined status: {$attendance->status}");
        
        try {
            $attendance->save();
            $this->debug("Saved attendance record with status: {$attendance->status}");
            return $attendance;
        } catch (\Exception $e) {
            $this->error("Error saving attendance: " . $e->getMessage());
            return null;
        }
    }

    protected function parseDateTime($timeString, $date)
    {
        if (empty($timeString)) {
            return null;
        }

        // Normalize all whitespace to a single space and trim
        $timeString = preg_replace('/\s+/', ' ', trim($timeString));
        $this->info("[parseDateTime] Normalized timeString: '{$timeString}'");
        $this->info("[parseDateTime] Hex: " . bin2hex($timeString));
        
        // Handle DD/MM/YYYY HH:MM:SS format (from API)
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/', $timeString, $matches)) {
            $this->info("[parseDateTime] Matched DD/MM/YYYY HH:MM:SS format");
            $formattedDate = "{$matches[3]}-{$matches[2]}-{$matches[1]} {$matches[4]}:{$matches[5]}:{$matches[6]}";
            $this->info("[parseDateTime] Converted to: {$formattedDate}");
            try {
                return Carbon::createFromFormat('Y-m-d H:i:s', $formattedDate);
            } catch (\Exception $e) {
                $this->error("[parseDateTime] Failed to parse DD/MM/YYYY format: " . $e->getMessage());
                // Continue to other formats
            }
        }

        // Loosened regex: allow multiple spaces between parts
        if (preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})$/', $timeString, $matches)) {
            $this->info("[parseDateTime] Matched double date format (loose): {$timeString}");
            $datetime = $matches[2] . ' ' . $matches[3];
            $this->info("[parseDateTime] Extracted datetime: {$datetime}");
            try {
                return \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $datetime);
            } catch (\Exception $e) {
                $this->error("[parseDateTime] Failed to parse extracted datetime: {$datetime}. Error: " . $e->getMessage());
                return null;
            }
        }

        // Also handle the case where the string is 'YYYY-MM-DD YYYY-MM-DD HH:MM:SS' with or without extra spaces
        if (preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})$/', $timeString, $matches)) {
            $this->info("[parseDateTime] Matched double date (alt, loose) format: {$timeString}");
            try {
                return \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $matches[2]);
            } catch (\Exception $e) {
                $this->error("[parseDateTime] Failed to parse extracted datetime (alt): {$matches[2]}. Error: " . $e->getMessage());
                return null;
            }
        }

        // Fallback: Try to extract the last 19 characters and parse as datetime
        if (strlen($timeString) >= 19) {
            $last19 = substr($timeString, -19);
            $this->info("[parseDateTime] Fallback: Trying last 19 chars: '{$last19}'");
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $last19)) {
                try {
                    return \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $last19);
                } catch (\Exception $e) {
                    $this->error("[parseDateTime] Fallback failed to parse last 19 chars: '{$last19}'. Error: " . $e->getMessage());
                }
            }
        }

        // Final catch-all: if the string contains two identical dates, use the last 19 chars
        if (preg_match('/^(\d{4}-\d{2}-\d{2}) \1 (\d{2}:\d{2}:\d{2})$/', $timeString, $matches)) {
            $datetime = $matches[1] . ' ' . $matches[2];
            $this->info("[parseDateTime] Final catch-all: Using datetime: '{$datetime}'");
            try {
                return \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $datetime);
            } catch (\Exception $e) {
                $this->error("[parseDateTime] Final catch-all failed to parse: '{$datetime}'. Error: " . $e->getMessage());
            }
        }

        try {
            $this->info("Parsing time string: {$timeString}");

            // Handle the case where we have a duplicated date (e.g., '2025-07-21 2025-07-21 02:59:00')
            if (preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})$/', $timeString, $matches)) {
                // Check if the first part matches the date part of the second part
                if (strpos($matches[2], $matches[1]) === 0) {
                    // If they match, just use the full datetime from the second part
                    $this->info("Found duplicated date, using full datetime: {$matches[2]}");
                    return Carbon::createFromFormat('Y-m-d H:i:s', $matches[2]);
                }
                // If dates don't match, use the second part as it contains the full datetime
                $this->info("Found double date format, using second part: {$matches[2]}");
                return Carbon::createFromFormat('Y-m-d H:i:s', $matches[2]);
            }

            // Try to parse as 'd/m/Y H:i:s' format (from API)
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/', $timeString, $matches)) {
                $dateStr = "{$matches[3]}-{$matches[2]}-{$matches[1]} {$matches[4]}:{$matches[5]}:{$matches[6]}";
                $this->info("Matched API format, converting to: {$dateStr}");
                return Carbon::createFromFormat('Y-m-d H:i:s', $dateStr);
            }

            // Check if it's already in Y-m-d H:i:s format
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $timeString)) {
                return Carbon::createFromFormat('Y-m-d H:i:s', $timeString);
            }

            // If we get here, try to parse as a time only and combine with the provided date
            if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $timeString, $matches)) {
                $timeStr = $date->format('Y-m-d') . ' ' . $timeString;
                if (!isset($matches[3])) {
                    $timeStr .= ':00';
                }
                $parsedTime = Carbon::createFromFormat('Y-m-d H:i:s', $timeStr);
                $this->info("Parsed time only: {$parsedTime->format('Y-m-d H:i:s')}");
                return $parsedTime;
            }

            // As a last resort, try Carbon's parse
            try {
                $time = Carbon::parse($timeString, $date->timezone);
                $this->info("Parsed using Carbon::parse: " . $time->format('Y-m-d H:i:s'));
                return $time;
            } catch (\Exception $e) {
                $this->error("Primary parse failed, trying fallback methods");
                throw $e;
            }

        } catch (\Exception $e) {
            $this->error("Failed to parse time string: {$timeString}. Error: " . $e->getMessage());
            
            // If we have a date but failed to parse, try to extract just the time
            if (preg_match('/(\d{1,2}:\d{2}(?::\d{2})?)/', $timeString, $timeMatches)) {
                $this->info("Extracted time part: {$timeMatches[1]}");
                try {
                    $timeStr = $date->format('Y-m-d') . ' ' . $timeMatches[1];
                    if (strpos($timeMatches[1], ':') === 2) {
                        $timeStr .= ':00';
                    }
                    return Carbon::createFromFormat('Y-m-d H:i:s', $timeStr);
                } catch (\Exception $e) {
                    $this->error("Failed to parse extracted time: " . $e->getMessage());
                }
            }
            
            return null;
        }
    }

    protected function determineStatus($checkIn, $checkOut)
    {
        // If no punch data at all, mark as absent
        if (!$checkIn && !$checkOut) {
            return Attendance::STATUS_ABSENT;
        }
        
        // If only check-in, consider as half day (employee came but didn't check out)
        if ($checkIn && !$checkOut) {
            return Attendance::STATUS_HALF_DAY;
        }
        
        // If only check-out, consider as half day (might be end of 24-hour shift or missed check-in)
        if (!$checkIn && $checkOut) {
            return Attendance::STATUS_HALF_DAY;
        }
        
        // Both check-in and check-out available
        if ($checkIn && $checkOut) {
            $totalMinutes = $checkOut->diffInMinutes($checkIn);
            
            // Handle 24-hour shifts - if check-out is before check-in, add 24 hours
            if ($totalMinutes < 0) {
                $totalMinutes += 24 * 60; // Add 24 hours in minutes
                $this->debug("Detected 24-hour shift: adjusted total minutes to {$totalMinutes}");
            }
            
            // Less than 4 hours = half day
            if ($totalMinutes < 240) {
                return Attendance::STATUS_HALF_DAY;
            }
            
            // 4+ hours = present (includes 24-hour shifts)
            return Attendance::STATUS_PRESENT;
        }
        
        return Attendance::STATUS_ABSENT;
    }

    protected function calculateAttendanceMetrics($attendance)
    {
        // If we don't have both check-in and check-out, set defaults
        if (!$attendance->check_in || !$attendance->check_out) {
            $attendance->total_hours = 0;
            $attendance->is_late = false;
            $attendance->is_early_departure = false;
            $attendance->is_overtime = false;
            $attendance->overtime_hours = 0;
            return;
        }
        
        $checkIn = $attendance->check_in;
        $checkOut = $attendance->check_out;
        
        // Calculate total working hours
        $totalMinutes = $checkOut->diffInMinutes($checkIn);
        
        // Handle 24-hour shifts - if check-out is before check-in, add 24 hours
        if ($totalMinutes < 0) {
            $totalMinutes += 24 * 60; // Add 24 hours in minutes
            $this->debug("24-hour shift detected: adjusted total minutes to {$totalMinutes}");
        }
        
        $attendance->total_hours = round($totalMinutes / 60, 2);
        
        // Check for late arrival (after 9:30 AM) - only if we have check-in
        if ($attendance->check_in) {
            $lateTime = Carbon::parse($checkIn->format('Y-m-d') . ' 09:30:00');
            $attendance->is_late = $checkIn->gt($lateTime);
        } else {
            $attendance->is_late = false;
        }
        
        // Check for early departure (before 6:00 PM) - only if we have check-out
        if ($attendance->check_out) {
            $earlyTime = Carbon::parse($checkOut->format('Y-m-d') . ' 18:00:00');
            $attendance->is_early_departure = $checkOut->lt($earlyTime);
        } else {
            $attendance->is_early_departure = false;
        }
        
        // Calculate overtime (after 8 hours of work)
        $regularMinutes = 8 * 60; // 8 hours in minutes
        $overtimeMinutes = max(0, $totalMinutes - $regularMinutes);
        $attendance->overtime_hours = round($overtimeMinutes / 60, 2);
        $attendance->is_overtime = $overtimeMinutes > 0;
        
        $this->debug("Calculated metrics - Total hours: {$attendance->total_hours}, Late: " . ($attendance->is_late ? 'Yes' : 'No') . ", Overtime: {$attendance->overtime_hours}");
    }
    
    protected function isLate($checkIn)
    {
        if (!$checkIn) {
            return false;
        }

        $lateTime = Carbon::parse($checkIn->format('Y-m-d') . ' 09:30:00');
        return $checkIn->gt($lateTime);
    }

    protected function isEarlyDeparture($checkOut)
    {
        if (!$checkOut) {
            return false;
        }

        $earlyDepartureTime = Carbon::parse($checkOut->format('Y-m-d') . ' 18:00:00');
        return $checkOut->lt($earlyDepartureTime);
    }

    protected function calculateOvertime($checkIn, $checkOut)
    {
        if (!$checkIn || !$checkOut) {
            return 0;
        }

        $regularHours = 8 * 60; // 8 hours in minutes
        $totalMinutes = $checkOut->diffInMinutes($checkIn);
        
        return max(0, $totalMinutes - $regularHours);
    }

    protected function isOvertime($checkIn, $checkOut)
    {
        if (!$checkIn || !$checkOut) {
            return false;
        }
        
        // Consider any work beyond 8 hours as overtime
        $overtimeThreshold = 8 * 60; // 8 hours in minutes
        $totalMinutes = $checkOut->diffInMinutes($checkIn);
        
        return $totalMinutes > $overtimeThreshold;
    }
    
    /**
     * Extract IP address from location string
     * 
     * @param string|null $location
     * @return string|null
     */
    protected function extractIPFromLocation($location)
    {
        if (empty($location)) {
            return null;
        }
        
        // Try to extract IP address from location string (format: 'IP - Location Name')
        if (preg_match('/^([0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3})/', $location, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
}

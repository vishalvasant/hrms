<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class ShreejiApiService
{
    private $baseUrl = 'https://accueracloud.com:44308/api';
    private $authKey = 'Shreeji@123';
    private $username = 'hr@shreejiquarry.com';
    private $password = '1234';
    private $token = null;

    public function __construct()
    {
        $this->getToken();
    }

    private function getToken(): ?string
    {
        if ($this->token) {
            return $this->token;
        }

        try {
            $client = new Client();
            $response = $client->post(
                $this->baseUrl . '/token',
                [
                    'json' => [
                        'UserName' => $this->username,
                        'Password' => $this->password,
                        'authkey' => $this->authKey
                    ]
                ]
            );

            $data = json_decode($response->getBody(), true);
            $this->token = $data['access_token'] ?? null;
            return $this->token;
        } catch (GuzzleException $e) {
            throw new \Exception('Failed to get API token: ' . $e->getMessage());
        }
    }

    public function getAttendanceData($startDate, $endDate)
    {
        try {
            $client = new Client();
            $response = $client->get(
                $this->baseUrl . '/attendance',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->getToken(),
                        'Content-Type' => 'application/json'
                    ],
                    'query' => [
                        'startDate' => $startDate,
                        'endDate' => $endDate
                    ]
                ]
            );

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            throw new \Exception('Failed to fetch attendance data: ' . $e->getMessage());
        }
    }

    public function syncAttendanceData($startDate, $endDate)
    {
        $attendanceData = $this->getAttendanceData($startDate, $endDate);
        
        foreach ($attendanceData as $attendance) {
            // Implement logic to sync with your local database
            // This will depend on your database schema
            // Example:
            // $localAttendance = Attendance::updateOrCreate(
            //     [
            //         'employee_id' => $attendance['employee_id'],
            //         'date' => $attendance['date']
            //     ],
            //     [
            //         'status' => $attendance['status'],
            //         'in_time' => $attendance['in_time'],
            //         'out_time' => $attendance['out_time']
            //     ]
            // );
        }
    }
}

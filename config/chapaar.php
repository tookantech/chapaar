<?php

use TookanTech\Chapaar\Enums\LogLevel;
use TookanTech\Chapaar\Models\SmsMessage;

return [

    /*
     * Set the default driver for the Chapaar package
     */
    'default' => env('CHAPAAR_DRIVER'),

    /*
     * Configure database logging for outgoing SMS requests.
     */
    'logging' => [
        /*
         * Enable or disable database logging of SMS requests.
         * When enabled, the package migration is automatically registered.
         */
        'status' => env('CHAPAAR_LOGGING_STATUS', false),

        /*
         * The database table name used to store SMS log records.
         */
        'table_name' => env('CHAPAAR_LOGGING_TABLE_NAME', 'sms_messages'),

        /*
         * Determine which SMS calls should be logged.
         * Supported values: 'all', 'success', 'failed' (see LogLevel enum).
         */
        'log_level' => env('CHAPAAR_LOGGING_LEVEL', LogLevel::All->value),

        /*
         * The Eloquent model class used to store and query SMS log history.
         */
        'model' => SmsMessage::class,

        /*
         * Number of days to retain SMS log records before cleanup via `chapaar:clean-logs`.
         */
        'keep_days' => env('CHAPAAR_LOGGING_KEEP_DAYS', 365),
    ],

    /*
     * Timeout if a server does not return a response in seconds.
     */
    'timeout' => env('CHAPAAR_TIMEOUT', 30),

    /*
     * Connect timeout in seconds.
     */
    'connect_timeout' => env('CHAPAAR_CONNECT_TIMEOUT', 0),

    /*
     * Define configurations for different drivers
     */
    'drivers' => [
        /* Configuration for the 'kavenegar' driver */
        'kavenegar' => [
            'title' => 'chapaar::driver.kavenegar',
            'url' => 'https://api.kavenegar.com/v1/',
            'method' => 'post',
            'api_key' => '',
            'line_number' => '',
        ],
        /* Configuration for the 'smsir' driver */
        'smsir' => [
            'title' => 'chapaar::driver.smsir',
            'url' => 'https://api.sms.ir/v1/',
            'api_key' => '',
            'line_number' => '',
            'request_options' => [
                // \GuzzleHttp\RequestOptions::VERIFY => false,
            ],
        ],
        /* Configuration for the 'ghasedak' driver */
        'ghasedak' => [
            'title' => 'chapaar::driver.ghasedak',
            'url' => 'http://api.ghasedak.me/v2/',
            'api_key' => '',
            'line_number' => '',
        ],
        /* Configuration for the 'ghasedak' driver */
        'farapayamak' => [
            'title' => 'chapaar::driver.farapayamak',
            'url' => 'https://rest.payamak-panel.com/api/SendSMS/%s',
            'username' => '',
            'password' => '',
        ],
        /* Configuration for the 'farazsms' driver */
        'farazsms' => [
            'title' => 'chapaar::driver.farazsms',
            'url' => 'https://api.iranpayamak.com/ws/v1/',
            'api_key' => '',
            'line_number' => '',
            'number_format' => 'english',
            'request_options' => [
                // \GuzzleHttp\RequestOptions::VERIFY => false,
            ],
        ],
    ],
];

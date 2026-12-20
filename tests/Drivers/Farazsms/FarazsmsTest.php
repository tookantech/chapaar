<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as ApiResponse;
use Mockery as m;
use Symfony\Component\HttpFoundation\Response;
use TookanTech\Chapaar\Drivers\Farazsms\FarazsmsConnector;
use TookanTech\Chapaar\Drivers\Farazsms\FarazsmsMessage;
use TookanTech\Chapaar\Enums\Drivers;
use TookanTech\Chapaar\Exceptions\ApiException;
use TookanTech\Chapaar\Exceptions\HttpException;
use TookanTech\Chapaar\SmsMessage;

beforeEach(function () {
    config()->set('chapaar.default', 'farazsms');
    config()->set('chapaar.drivers.farazsms.api_key', 'test-api-key');
    config()->set('chapaar.drivers.farazsms.line_number', '300012345678');
    config()->set('chapaar.drivers.farazsms.number_format', 'english');
});
afterEach(fn () => m::close());

function farazsmsConnectorWithMock(array $responses, array &$history = []): FarazsmsConnector
{
    $connector = new FarazsmsConnector;
    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $stack->push(Middleware::history($history));

    $client = new Client([
        'handler' => $stack,
        'http_errors' => false,
        'headers' => [
            'Api-Key' => 'test-api-key',
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ],
    ]);

    $property = new ReflectionProperty(FarazsmsConnector::class, 'client');
    $property->setAccessible(true);
    $property->setValue($connector, $client);

    return $connector;
}

it('can generate endpoint', function () {
    $endpoint = (new FarazsmsConnector)::endpoint('sms', 'simple');
    expect($endpoint)->toBe('https://api.iranpayamak.com/ws/v1/sms/simple');
});

it('should select farazsms based on config', function () {
    config()->set('chapaar.default', 'farazsms');
    $driver = (new SmsMessage)->driver();
    expect(get_class($driver))->toBe(FarazsmsMessage::class);
});

it('can send plain message', function () {

    $expected_response = $this->generateResponse(Response::HTTP_OK, 'success', 'farazsms');
    $mockedMessage = m::mock(FarazsmsMessage::class);
    $connector = m::mock(FarazsmsConnector::class);

    $connector->shouldReceive('send')->once()->with($mockedMessage)->andReturn($expected_response);
    $connector->shouldReceive('endpoint')->with('path')->andReturn('path_response');
    $connector->shouldReceive('performApi')->with('path_response', m::type('array'))->andReturn($expected_response);
    $result = $connector->send($mockedMessage);
    expect($result)->toEqual($expected_response);

});

it('can send with template', function () {

    $expected_data = [
        'status' => 'success',
        'message' => '',
        'data' => [
            'id' => 12345,
            'type' => 'pattern',
            'status' => 'in-queue',
        ],
    ];
    $expected_response = $this->generateResponse(Response::HTTP_OK, 'success', 'farazsms', $expected_data);

    $mockedMessage = m::mock(FarazsmsMessage::class);
    $connector = m::mock(FarazsmsConnector::class);
    $connector->shouldReceive('verify')->with($mockedMessage)->once()->andReturn($expected_response);
    $result = $connector->verify($mockedMessage);
    expect($result)->toEqual($expected_response);
});

it('can return exception on empty body', function () {

    $mockedApiResponse = new ApiResponse(404, [], json_encode([]));

    $connector = m::mock(FarazsmsConnector::class);
    $connector->shouldAllowMockingProtectedMethods();
    $connector->shouldReceive('processApiResponse')->once()->andThrow(
        new HttpException('Response is not valid JSON', 404)
    );

    $connector->processApiResponse($mockedApiResponse);
})->throws(HttpException::class, 'Response is not valid JSON', 404);

it('can return exception on not success status', function () {

    $mockedApiResponse = new ApiResponse(418, [], json_encode([
        'status' => 'error',
        'message' => 'Insufficient credit',
        'data' => null,
    ]));

    $connector = m::mock(FarazsmsConnector::class)->makePartial();
    $connector->shouldAllowMockingProtectedMethods();
    $connector->shouldReceive('processApiResponse')->once()->andThrow(
        new ApiException('Insufficient credit', 418)
    );

    $connector->processApiResponse($mockedApiResponse);
})->throws(ApiException::class, 'Insufficient credit', 418);

it('sends a simple sms with mocked http success response', function () {
    $history = [];
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(201, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'success',
            'data' => [
                'id' => 12345,
                'type' => 'simple',
                'status' => 'in-queue',
            ],
            'message' => '',
        ])),
    ], $history);

    $message = (new FarazsmsMessage)
        ->setFrom('300012345678')
        ->setTo('09120000000')
        ->setContent('Hello, this is a test message.');

    $result = $connector->send($message);

    expect($result->driver)->toBe('farazsms')
        ->and($result->status)->toBe(Response::HTTP_OK)
        ->and($result->message)->toBe('success')
        ->and($result->data['id'])->toBe(12345);

    expect($history)->toHaveCount(1);
    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('POST')
        ->and((string) $request->getUri())->toBe('https://api.iranpayamak.com/ws/v1/sms/simple')
        ->and($request->getHeaderLine('Api-Key'))->toBe('test-api-key')
        ->and($request->getHeaderLine('Accept'))->toBe('application/json')
        ->and($request->getHeaderLine('Content-Type'))->toBe('application/json');

    $payload = json_decode((string) $request->getBody(), true);
    expect($payload)->toMatchArray([
        'text' => 'Hello, this is a test message.',
        'recipients' => ['09120000000'],
        'line_number' => '300012345678',
        'number_format' => 'english',
    ]);
});

it('sends a simple sms to multiple recipients', function () {
    $history = [];
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'success',
            'data' => ['id' => 99],
            'message' => 'queued',
        ])),
    ], $history);

    $message = (new FarazsmsMessage)
        ->setTo(['09120000000', '09120000001'])
        ->setContent('Bulk message');

    $result = $connector->send($message);

    expect($result->message)->toBe('queued')
        ->and($result->data['id'])->toBe(99);

    $payload = json_decode((string) $history[0]['request']->getBody(), true);
    expect($payload['recipients'])->toBe(['09120000000', '09120000001'])
        ->and($payload['line_number'])->toBe('300012345678');
});

it('sends a scheduled simple sms', function () {
    $history = [];
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'success',
            'data' => ['id' => 77],
            'message' => '',
        ])),
    ], $history);

    $message = (new FarazsmsMessage)
        ->setTo('09120000000')
        ->setContent('Scheduled message')
        ->setDate('2026-03-20 10:00:00');

    $connector->send($message);

    $payload = json_decode((string) $history[0]['request']->getBody(), true);
    expect($payload['schedule'])->toBe('2026-03-20 10:00:00');
});

it('sends a pattern sms with mocked http success response', function () {
    $history = [];
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'success',
            'data' => [
                'id' => 54321,
                'type' => 'pattern',
                'status' => 'sent',
            ],
            'message' => '',
        ])),
    ], $history);

    $message = (new FarazsmsMessage)
        ->setTemplate('PATTERN_CODE')
        ->setTo('09120000000')
        ->setTokens([
            'var1' => 'val1',
        ]);

    $result = $connector->verify($message);

    expect($result->driver)->toBe('farazsms')
        ->and($result->status)->toBe(Response::HTTP_OK)
        ->and($result->data['id'])->toBe(54321);

    $request = $history[0]['request'];
    expect((string) $request->getUri())->toBe('https://api.iranpayamak.com/ws/v1/sms/pattern');

    $payload = json_decode((string) $request->getBody(), true);
    expect($payload)->toMatchArray([
        'code' => 'PATTERN_CODE',
        'recipient' => '09120000000',
        'attributes' => ['var1' => 'val1'],
        'line_number' => '300012345678',
        'number_format' => 'english',
    ]);
});

it('maps numeric pattern tokens to var names', function () {
    $message = (new FarazsmsMessage)
        ->setTemplate('PATTERN_CODE')
        ->setTokens(['123', '456']);

    expect($message->getTokens())->toBe([
        'var1' => '123',
        'var2' => '456',
    ]);
});

it('throws api exception on validation error response', function () {
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(422, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'error',
            'message' => 'The recipients field is required.',
            'data' => [
                'recipients' => [
                    'The recipients field is required.',
                ],
            ],
        ])),
    ]);

    $message = (new FarazsmsMessage)
        ->setTo('09120000000')
        ->setContent('Hello');

    $connector->send($message);
})->throws(ApiException::class, 'The recipients field is required.', 422);

it('throws api exception on unauthorized response', function () {
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(401, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'error',
            'data' => null,
            'message' => 'Unauthorized',
        ])),
    ]);

    $message = (new FarazsmsMessage)
        ->setTemplate('PATTERN_CODE')
        ->setTo('09120000000')
        ->setTokens(['var1' => 'val1']);

    $connector->verify($message);
})->throws(ApiException::class, 'Unauthorized', 401);

it('throws api exception when pattern api returns error status', function () {
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'error',
            'data' => null,
            'message' => 'Pattern not found',
        ])),
    ]);

    $message = (new FarazsmsMessage)
        ->setTemplate('MISSING')
        ->setTo('09120000000')
        ->setTokens(['var1' => 'val1']);

    $connector->verify($message);
})->throws(ApiException::class, 'Pattern not found', 200);

it('throws http exception when response is not valid json', function () {
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(500, ['Content-Type' => 'text/plain'], 'not-json'),
    ]);

    $message = (new FarazsmsMessage)
        ->setTo('09120000000')
        ->setContent('Hello');

    $connector->send($message);
})->throws(HttpException::class, 'Response is not valid JSON', 500);

it('returns account credit from mocked balance response', function () {
    $history = [];
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'success',
            'message' => null,
            'data' => [
                'balanceAmount' => 5000,
                'balanceCount' => 25,
                'details' => [],
            ],
        ])),
    ], $history);

    $result = $connector->account();

    expect($result->credit)->toBe(5000)
        ->and($result->expire_date)->toBe(0)
        ->and($history[0]['request']->getMethod())->toBe('GET')
        ->and((string) $history[0]['request']->getUri())->toBe('https://api.iranpayamak.com/ws/v1/account/balance');
});

it('returns outbox reports from mocked send request response', function () {
    $history = [];
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'success',
            'message' => '',
            'data' => [
                'current_page' => 1,
                'data' => [
                    [
                        'id' => 10,
                        'recipient' => '09120000000',
                        'text' => 'Hello',
                        'created_at' => '2026-03-20 10:00:00',
                        'line_number' => '300012345678',
                        'cost' => 200,
                        'status' => 'sent',
                    ],
                ],
                'per_page' => 100,
                'total' => 1,
                'last_page' => 1,
            ],
        ])),
    ], $history);

    $result = $connector->outbox(100, 1);

    expect($result)->toHaveCount(1)
        ->and($result[0]->message_id)->toBe(10)
        ->and($result[0]->receptor)->toBe('09120000000')
        ->and($result[0]->content)->toBe('Hello')
        ->and($result[0]->line_number)->toBe('300012345678')
        ->and($result[0]->cost)->toBe(200)
        ->and($result[0]->status_text)->toBe('sent')
        ->and((string) $history[0]['request']->getUri())->toBe('https://api.iranpayamak.com/ws/v1/send_request?limit=100&page=1');
});

it('resolves farazsms connector and message from drivers enum', function () {
    expect(Drivers::tryFrom('farazsms'))->toBe(Drivers::FARAZSMS)
        ->and(Drivers::FARAZSMS->connector())->toBe(FarazsmsConnector::class)
        ->and(Drivers::FARAZSMS->message())->toBe(FarazsmsMessage::class);

    $message = (new SmsMessage)->driver(Drivers::FARAZSMS);
    expect($message)->toBeInstanceOf(FarazsmsMessage::class);
});

it('encodes validation messages object as api exception text', function () {
    $connector = farazsmsConnectorWithMock([
        new ApiResponse(422, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'error',
            'messages' => [
                'text' => ['The text field is required.'],
            ],
            'data' => null,
        ])),
    ]);

    $message = (new FarazsmsMessage)
        ->setTo('09120000000')
        ->setContent('');

    $connector->send($message);
})->throws(ApiException::class, '{"text":["The text field is required."]}', 422);

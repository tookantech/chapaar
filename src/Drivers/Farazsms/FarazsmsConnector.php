<?php

namespace TookanTech\Chapaar\Drivers\Farazsms;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Symfony\Component\HttpFoundation\Response;
use TookanTech\Chapaar\Contracts\DriverConnector;
use TookanTech\Chapaar\Exceptions\ApiException;
use TookanTech\Chapaar\Exceptions\HttpException;
use TookanTech\Chapaar\Traits\HasResponse;

class FarazsmsConnector implements DriverConnector
{
    use HasResponse;

    protected Client $client;

    public function __construct()
    {
        self::$setting = (object) config('chapaar.drivers.farazsms');
        $this->client = new Client([
            ...self::$setting->request_options ?? [],
            RequestOptions::HEADERS => [
                'Api-Key' => self::$setting->api_key,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => config('chapaar.timeout'),
            RequestOptions::CONNECT_TIMEOUT => config('chapaar.connect_timeout'),
        ]);

    }

    /**
     * @param  FarazsmsMessage  $message
     *
     * @throws GuzzleException|HttpException|ApiException
     */
    public function send($message): object
    {
        $url = self::endpoint('sms', 'simple');
        $recipients = $message->getTo();
        $params = [
            'text' => $message->getContent(),
            'recipients' => array_values((array) $recipients),
            'line_number' => $message->getFrom() ?: self::$setting->line_number,
            'number_format' => $message->getNumberFormat() ?: (self::$setting->number_format ?? 'english'),
        ];

        if ($message->getDate()) {
            $params['schedule'] = $message->getDate();
        }

        $response = $this->performApi($url, $params);

        return $this->generateResponse(
            Response::HTTP_OK,
            $response->message ?: 'success',
            $message->getDriver()->value,
            (array) $response->data
        );
    }

    /**
     * @param  FarazsmsMessage  $message
     *
     * @throws GuzzleException|HttpException|ApiException
     */
    public function verify($message): object
    {
        $receiver = $message->getTo();
        if (is_array($receiver)) {
            $receiver = reset($receiver);
        }

        $url = self::endpoint('sms', 'pattern');
        $attributes = $message->getTokens();
        $params = [
            'code' => $message->getTemplate(),
            'recipient' => $receiver,
            'attributes' => $attributes === [] ? (object) [] : $attributes,
            'line_number' => $message->getFrom() ?: self::$setting->line_number,
            'number_format' => $message->getNumberFormat() ?: (self::$setting->number_format ?? 'english'),
        ];

        if ($message->getDate()) {
            $params['schedule'] = $message->getDate();
        }

        $response = $this->performApi($url, $params);

        return $this->generateResponse(
            Response::HTTP_OK,
            $response->message ?: 'success',
            $message->getDriver()->value,
            (array) $response->data
        );
    }

    /**
     * @throws GuzzleException|HttpException|ApiException
     */
    public function account(): object
    {
        $url = self::endpoint('account', 'balance');

        $response = $this->client->get($url);
        $response = $this->processApiResponse($response);

        return $this->generateAccountResponse($response->data->balanceAmount, 0);
    }

    /**
     * @throws GuzzleException|HttpException|ApiException
     */
    public function outbox($page_size = 100, $page_number = 1): object
    {
        $url = self::endpoint('send_request')."?limit=$page_size&page=$page_number";

        $response = $this->client->get($url);
        $response = $this->processApiResponse($response);

        $items = $response->data->data ?? $response->data ?? [];

        return collect($items)->map(function ($item) {
            return $this->generateReportResponse(
                $item->id ?? $item->message_id ?? null,
                $item->recipient ?? $item->receptor ?? $item->mobile ?? '',
                $item->text ?? $item->content ?? $item->message ?? '',
                $item->created_at ?? $item->sent_at ?? $item->schedule ?? '',
                $item->line_number ?? $item->from ?? '',
                $item->cost ?? null,
                $item->status ?? null
            );
        });
    }

    /**
     * @throws GuzzleException|HttpException|ApiException
     */
    public function performApi(string $url, array $params = []): object
    {
        $response = $this->client->post($url, [
            'json' => $params,
        ]);

        return $this->processApiResponse($response);
    }

    /**
     * @throws HttpException|ApiException
     */
    protected function validateResponseStatus($status_code, $json_response): void
    {
        if ($json_response === null) {
            throw new HttpException('Response is not valid JSON', $status_code);
        }

        if (($json_response->status ?? null) !== 'success') {
            throw new ApiException($this->resolveErrorMessage($json_response), $status_code);
        }
    }

    protected function resolveErrorMessage(object $json_response): string
    {
        $message = $json_response->message ?? $json_response->messages ?? 'Request failed';

        if (is_array($message) || is_object($message)) {
            $encoded = json_encode($message, JSON_UNESCAPED_UNICODE);

            return $encoded !== false ? $encoded : 'Request failed';
        }

        $message = (string) $message;

        return $message !== '' ? $message : 'Request failed';
    }
}

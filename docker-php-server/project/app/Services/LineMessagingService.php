<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class LineMessagingService
{
    protected $client;
    protected $channelAccessToken;

    public function __construct()
    {
        $this->client = new Client();
        $this->channelAccessToken = env('LINE_CHANNEL_ACCESS_TOKEN');
    }

    /**
     * Send multicast to security guards using LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD
     *
     * @param array $userIds Array of Line User IDs
     * @param string|array $message Text or message object (e.g. Flex)
     */
    public function multicastForSecurityGuard(array $userIds, $message): void
    {
        $token = env('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD');
        if (empty($token)) {
            Log::warning('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD not set. Cannot send security guard notification.');
            return;
        }
        if (empty($userIds)) {
            return;
        }
        $messages = is_array($message)
            ? [$message]
            : [['type' => 'text', 'text' => $message]];
        $chunks = array_chunk($userIds, 150);
        foreach ($chunks as $chunk) {
            try {
                $this->client->post('https://api.line.me/v2/bot/message/multicast', [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $token,
                    ],
                    'json' => [
                        'to' => $chunk,
                        'messages' => $messages,
                    ],
                ]);
            } catch (\Exception $e) {
                Log::error('Line Security Guard Multicast Error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Push message to a single security guard
     *
     * @param string $userId Line User ID
     * @param string|array $message Text or message object (e.g. Flex)
     */
    public function pushForSecurityGuard(string $userId, $message): void
    {
        $token = env('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD');
        if (empty($token)) {
            Log::warning('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD not set. Cannot send security guard notification.');
            return;
        }
        if (empty($userId)) {
            return;
        }
        $messages = is_array($message)
            ? [$message]
            : [['type' => 'text', 'text' => $message]];
        try {
            $this->client->post('https://api.line.me/v2/bot/message/push', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ],
                'json' => [
                    'to' => $userId,
                    'messages' => $messages,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Line Security Guard Push Error: ' . $e->getMessage());
        }
    }

    /**
     * Send multicast message to multiple users
     *
     * @param array $userIds Array of Line User IDs
     * @param string|array $message Text message (string) or message object (array e.g. Flex message)
     * @return void
     */
    public function multicast(array $userIds, $message)
    {
        if (empty($this->channelAccessToken)) {
            Log::warning('Line Channel Access Token not found. Cannot send notification.');
            return;
        }

        if (empty($userIds)) {
            return;
        }

        $messages = is_array($message)
            ? [$message]
            : [['type' => 'text', 'text' => $message]];

        // Line Multicast API allows max 500 users
        $chunks = array_chunk($userIds, 150);

        foreach ($chunks as $chunk) {
            try {
                $this->client->post('https://api.line.me/v2/bot/message/multicast', [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $this->channelAccessToken,
                    ],
                    'json' => [
                        'to' => $chunk,
                        'messages' => $messages,
                    ],
                ]);
            } catch (\Exception $e) {
                Log::error('Line Multicast Error: ' . $e->getMessage());
            }
        }
    }
}

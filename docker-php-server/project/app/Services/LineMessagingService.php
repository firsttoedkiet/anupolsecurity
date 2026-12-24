<?php

namespace App\Services;

use App\Models\LineMessageLog;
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

    private function budget(): LineBudgetService
    {
        return app(LineBudgetService::class);
    }

    /**
     * Send multicast to security guards using LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD
     *
     * @param array $userIds Array of Line User IDs
     * @param string|array $message Text or message object (e.g. Flex)
     * @param string|null $source ที่มาของข้อความ (leave/incident/scheduler ...) เพื่อ audit budget
     */
    public function multicastForSecurityGuard(array $userIds, $message, ?string $source = null): void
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

        $budget = $this->budget();
        $parentId = $budget->resolveParentId();

        foreach ($chunks as $chunk) {
            if (! $budget->allowSend($parentId, count($chunk))) {
                $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, count($chunk), true);
                Log::warning('LINE budget exhausted — blocked guard multicast (' . count($chunk) . ' recipients).');
                continue;
            }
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
                $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, count($chunk), false);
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
     * @param string|null $source ที่มาของข้อความ (audit under budget)
     */
    public function pushForSecurityGuard(string $userId, $message, ?string $source = null): void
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

        $budget = $this->budget();
        $parentId = $budget->resolveParentId();
        if (! $budget->allowSend($parentId, 1)) {
            $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, 1, true);
            Log::warning('LINE budget exhausted — blocked guard push.');

            return;
        }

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
            $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, 1, false);
        } catch (\Exception $e) {
            Log::error('Line Security Guard Push Error: ' . $e->getMessage());
        }
    }

    /**
     * Send multicast message to multiple users
     *
     * @param array $userIds Array of Line User IDs
     * @param string|array $message Text message (string) or message object (array e.g. Flex message)
     * @param string|null $source ที่มาของข้อความ (audit under budget)
     * @return void
     */
    public function multicast(array $userIds, $message, ?string $source = null)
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

        $budget = $this->budget();
        $parentId = $budget->resolveParentId();

        foreach ($chunks as $chunk) {
            if (! $budget->allowSend($parentId, count($chunk))) {
                $budget->record($parentId, LineMessageLog::CHANNEL_MAIN_OA, $source, count($chunk), true);
                Log::warning('LINE budget exhausted — blocked main OA multicast (' . count($chunk) . ' recipients).');
                continue;
            }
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
                $budget->record($parentId, LineMessageLog::CHANNEL_MAIN_OA, $source, count($chunk), false);
            } catch (\Exception $e) {
                Log::error('Line Multicast Error: ' . $e->getMessage());
            }
        }
    }
}

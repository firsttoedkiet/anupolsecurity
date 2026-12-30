<?php

namespace App\Services;

use App\Models\LineMessageLog;
use App\Support\LineAlertLevels;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class LineMessagingService
{
    protected $client;
    protected $channelAccessToken;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client();
        $this->channelAccessToken = config('line.channel_access_token') ?: env('LINE_CHANNEL_ACCESS_TOKEN');
    }

    /**
     * TOR SYS-15: ระดับขั้นต่ำต่อประเภทงาน — ข้อความที่ต่ำกว่าขั้นจะถูกบันทึกไว้แทนการส่ง
     */
    private function belowMinimumSeverity(LineBudgetService $budget, int $parentId, string $channel, ?string $source, ?string $category, int $recipients, array $context = []): bool
    {
        if ($category === null || LineAlertLevels::allows($category, $parentId)) {
            return false;
        }

        $budget->record($parentId, $channel, ($source !== null ? $source.'|' : '').$category.':below-minimum', $recipients, true, ['status' => LineMessageLog::STATUS_BLOCKED_LEVEL] + $context);
        Log::info('LINE alert suppressed by tenant minimum severity (TOR SYS-15): '.$category);

        return true;
    }

    /** ระบบนี้ตั้งค่าโทเคนของ OA หลักไว้หรือยัง */
    public function mainOaReady(): bool
    {
        return ! empty($this->channelAccessToken);
    }

    /** @return array{status: string, error_message: string} */
    private function failure(\Exception $e): array
    {
        return ['status' => LineMessageLog::STATUS_FAILED, 'error_message' => mb_substr($e->getMessage(), 0, 250)];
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
     * @param string|null $category หมวดงานตาม LineAlertLevels เพื่อกรองด้วยระดับขั้นต่ำ (TOR SYS-15)
     */
    public function multicastForSecurityGuard(array $userIds, $message, ?string $source = null, ?string $category = null): void
    {
        $token = config('line.channel_access_token_security_guard') ?: env('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD');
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
        if ($this->belowMinimumSeverity($budget, $parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, $category, count($userIds), ['category' => $category])) {
            return;
        }

        foreach ($chunks as $chunk) {
            if (! $budget->allowSend($parentId, count($chunk))) {
                $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, count($chunk), true, ['category' => $category]);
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
                $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, count($chunk), false, ['category' => $category]);
            } catch (\Exception $e) {
                Log::error('Line Security Guard Multicast Error: ' . $e->getMessage());
                $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, count($chunk), false, $this->failure($e) + ['category' => $category]);
            }
        }
    }

    /**
     * Push message to a single security guard
     *
     * @param string $userId Line User ID
     * @param string|array $message Text or message object (e.g. Flex)
     * @param string|null $source ที่มาของข้อความ (audit under budget)
     * @param string|null $category หมวดงานตาม LineAlertLevels เพื่อกรองด้วยระดับขั้นต่ำ (TOR SYS-15)
     */
    public function pushForSecurityGuard(string $userId, $message, ?string $source = null, ?string $category = null): void
    {
        $token = config('line.channel_access_token_security_guard') ?: env('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD');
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
        if ($this->belowMinimumSeverity($budget, $parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, $category, 1, ['category' => $category])) {
            return;
        }
        if (! $budget->allowSend($parentId, 1)) {
            $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, 1, true, ['category' => $category]);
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
            $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, 1, false, ['category' => $category]);
        } catch (\Exception $e) {
            Log::error('Line Security Guard Push Error: ' . $e->getMessage());
            $budget->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, $source, 1, false, $this->failure($e) + ['category' => $category]);
        }
    }

    /**
     * Send multicast message to multiple users
     *
     * @param array $userIds Array of Line User IDs
     * @param string|array $message Text message (string) or message object (array e.g. Flex message)
     * @param string|null $source ที่มาของข้อความ (audit under budget)
     * @param string|null $category หมวดงานตาม LineAlertLevels เพื่อกรองด้วยระดับขั้นต่ำ (TOR SYS-15)
     * @param int|null $parentId บริษัทที่นับโควตา ต้องระบุเมื่อเรียกจากงานตามเวลา
     * @param array{related_type?: string, related_id?: int, dedupe_key?: string} $context ข้อมูลอ้างอิงที่บันทึกใน line_message_logs
     * @return bool ส่งออกไปครบทุกกลุ่มหรือไม่
     */
    public function multicast(array $userIds, $message, ?string $source = null, ?string $category = null, ?int $parentId = null, array $context = []): bool
    {
        if (empty($this->channelAccessToken)) {
            Log::warning('Line Channel Access Token not found. Cannot send notification.');
            return false;
        }

        if (empty($userIds)) {
            return false;
        }

        $messages = is_array($message)
            ? [$message]
            : [['type' => 'text', 'text' => $message]];

        // Line Multicast API allows max 500 users
        $chunks = array_chunk($userIds, 150);

        $budget = $this->budget();
        $parentId = $budget->resolveParentId($parentId);
        $context['category'] = $category;
        $allSent = true;
        if ($this->belowMinimumSeverity($budget, $parentId, LineMessageLog::CHANNEL_MAIN_OA, $source, $category, count($userIds), $context)) {
            return false;
        }

        foreach ($chunks as $chunk) {
            if (! $budget->allowSend($parentId, count($chunk))) {
                $budget->record($parentId, LineMessageLog::CHANNEL_MAIN_OA, $source, count($chunk), true, $context);
                Log::warning('LINE budget exhausted — blocked main OA multicast (' . count($chunk) . ' recipients).');
                $allSent = false;
                continue;
            }
            try {
                $this->client->post('https://api.line.me/v2/bot/message/multicast', [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $this->channelAccessToken,
                    ],
                    // ส่งระหว่างที่ผู้ใช้กดอนุมัติ จึงต้องไม่รอ LINE นาน
                    'connect_timeout' => 5,
                    'timeout' => 10,
                    'json' => [
                        'to' => $chunk,
                        'messages' => $messages,
                    ],
                ]);
                $budget->record($parentId, LineMessageLog::CHANNEL_MAIN_OA, $source, count($chunk), false, $context);
            } catch (\Exception $e) {
                Log::error('Line Multicast Error: ' . $e->getMessage());
                $budget->record($parentId, LineMessageLog::CHANNEL_MAIN_OA, $source, count($chunk), false, $this->failure($e) + $context);
                $allSent = false;
            }
        }

        return $allSent;
    }
}

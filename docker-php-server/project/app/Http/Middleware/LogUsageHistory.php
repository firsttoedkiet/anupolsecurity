<?php

namespace App\Http\Middleware;

use App\Services\UsageHistoryLogger;
use Closure;
use Illuminate\Http\Request;

class LogUsageHistory
{
    public function __construct(
        protected UsageHistoryLogger $logger
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            $this->logger->log($request);
        } catch (\Throwable) {
            // Never block the request if logging fails.
        }

        return $response;
    }
}

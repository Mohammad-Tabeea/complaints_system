<?php
namespace App\Aop\Attributes;

use Attribute;
use App\Aop\AopInvocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

#[Attribute(Attribute::TARGET_METHOD)]
class Transactional
{
    public function around(AopInvocation $invocation, ?callable $next = null)
    {
        Log::info("[AOP] Transaction started for: " . $invocation->getMethodName());

        try {
            $result = DB::transaction(function() use ($invocation, $next) {
                return $next ? $next($invocation) : $invocation->proceed();
            });
            Log::info("[AOP] Transaction committed for: " . $invocation->getMethodName());
            return $result;
        } catch (\Throwable $e) {
            Log::error("[AOP] Transaction rolled back for: " . $invocation->getMethodName() . " -> " . $e->getMessage());
            throw $e;
        }
    }
}

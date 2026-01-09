<?php
namespace App\Aop\Attributes;

use Attribute;
use App\Aop\AopInvocation;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Attribute(Attribute::TARGET_METHOD)]
class LogExecution
{
    public function __construct(public ?string $message = null) {}

   // LogExecution.php
public function around(AopInvocation $invocation, ?callable $next = null)
{
    $method = $invocation->getMethodName();
    $class = get_class($invocation->getTarget());
    $msg = $this->message ?? $method;

    Log::info("[AOP] before: {$msg}", [
        'class' => $class,
        'method' => $method,
        'args' => $invocation->getArgs(),
    ]);

    try {
        $result = $invocation->proceed();

        Log::info("[AOP] after: {$msg}", [
            'class' => $class,
            'method' => $method,
        ]);

        return $result;
    } catch (\Throwable $e) {
        // هنا نخلي الرسالة قصيرة وواضحة
        Log::error("[AOP] ERROR in {$msg}: {$e->getMessage()}", [
            'class' => $class,
            'method' => $method,
            'rollback' => property_exists($invocation, 'rolledBack') ? $invocation->rolledBack : false
        ]);
        throw $e;
    }
}

}

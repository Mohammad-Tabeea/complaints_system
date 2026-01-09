<?php
namespace App\Aop\Proxies;

use App\Contracts\ComplaintServiceInterface;
use App\DTOs\ComplaintDTO;
use App\Models\Complaint;
use App\Aop\AopInvocation;
use App\Services\ComplaintService;
use Illuminate\Support\Collection;
use Closure;
use ReflectionMethod;

class ComplaintServiceProxy implements ComplaintServiceInterface
{
    private ComplaintService $target;

    public function __construct(ComplaintService $realService)
    {
        $this->target = $realService;
    }

    private function invokeWithAttributes(string $methodName, array $args)
    {
        $method = new ReflectionMethod($this->target, $methodName);
        $attrs = array_map(fn($a) => $a->newInstance(), $method->getAttributes());

        \Log::info("[AOP DEBUG] invokeWithAttributes triggered for: $methodName");
        \Log::info("[AOP DEBUG] found attributes", ['count' => count($attrs)]);

        $invocation = new AopInvocation(
            $this->target,
            $method,
            $args,
            fn(...$params) => $method->invokeArgs($this->target, $params)
        );

        $chain = array_reduce(
            array_reverse($attrs),
            function ($next, $attr) {
                return method_exists($attr, 'around') 
                    ? fn($inv) => $attr->around($inv, $next)
                    : $next;
            },
            fn($inv) => $inv->proceed()
        );

        try {
            return $chain($invocation);
        } catch (\Throwable $e) {
            \Log::error("[AOP DEBUG] Exception caught in proxy: {$methodName} -> " . $e->getMessage());
            throw $e;
        }
    }

    public function create(ComplaintDTO $dto): Complaint
    {
        return $this->invokeWithAttributes('create', [$dto]);
    }

    public function addAttachmentsToComplaint($complaint, array $files, int $userId): Collection
    {
        return $this->invokeWithAttributes('addAttachmentsToComplaint', [$complaint, $files, $userId]);
    }

    public function updateComplaint($complaint, array $data, int $userId): Complaint
    {
        return $this->invokeWithAttributes('updateComplaint', [$complaint, $data, $userId]);
    }
}

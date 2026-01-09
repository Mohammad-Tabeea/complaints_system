<?php
namespace App\Aop;

use ReflectionMethod;
use Closure;

class AopInvocation
{
    private object $target;
    private ReflectionMethod $method;
    private array $args;
    private Closure $proceed;

    public function __construct(object $target, ReflectionMethod $method, array $args, Closure $proceed)
    {
        $this->target = $target;
        $this->method = $method;
        $this->args = $args;
        $this->proceed = $proceed;
    }

    public function getTarget(): object { return $this->target; }
    public function getMethod(): ReflectionMethod { return $this->method; }
    public function getMethodName(): string { return $this->method->getName(); }
    public function getArgs(): array { return $this->args; }

    public function proceed(...$args)
    {
        $args = empty($args) ? $this->args : $args;
        return ($this->proceed)(...$args);
    }
}

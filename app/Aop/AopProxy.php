<?php
namespace App\Aop;

class AopProxy
{
    private object $target;
    private \ReflectionObject $ref;

    public function __construct(object $target)
    {
        $this->target = $target;
        $this->ref = new \ReflectionObject($target);
    }
public function __call($name, $arguments)
{
    if (!$this->ref->hasMethod($name)) {
        return $this->target->$name(...$arguments);
    }

    $method = $this->ref->getMethod($name);

    if (!$method->isPublic()) {
        return $method->invokeArgs($this->target, $arguments);
    }

    $attrs = array_map(fn($a) => $a->newInstance(), $method->getAttributes());

    $proceed = function(...$args) use ($method) {
        return $method->invokeArgs($this->target, $args);
    };

    $invocation = new \App\Aop\AopInvocation($this->target, $method, $arguments, \Closure::fromCallable($proceed));

    $default = function($inv) {
        return $inv->proceed();
    };

    $chain = array_reduce(
        array_reverse($attrs),
        function ($next, $attr) {
            if (method_exists($attr, 'around')) {
                return function($inv) use ($attr, $next) {
                    return $attr->around($inv, $next);
                };
            }
            return $next;
        },
        $default
    );

    return $chain($invocation);
}


    public function __get($name) { return $this->target->$name; }
    public function __set($name, $val) { $this->target->$name = $val; }
    public function __isset($name) { return isset($this->target->$name); }
}


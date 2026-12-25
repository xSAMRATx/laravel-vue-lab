<?php

/*
 * Every controller method declares its return type (level 96's lesson,
 * applied to the lab itself): a wrong return then fails loudly instead of
 * surprising the Vue side. This test keeps it that way for new controllers.
 */

namespace Tests\Feature;

use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class ControllerTypeHintTest extends TestCase
{
    public function test_every_controller_method_declares_a_return_type(): void
    {
        $missing = [];

        foreach (Finder::create()->files()->in(app_path('Http/Controllers'))->name('*.php') as $file) {
            $class = 'App\\Http\\Controllers\\'.str_replace('/', '\\', $file->getRelativePathname());
            $class = substr($class, 0, -4);

            if (! class_exists($class)) {
                continue;
            }

            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PRIVATE) as $method) {
                if ($method->getDeclaringClass()->getName() === $class
                    && $method->getName() !== '__construct'
                    && $method->getReturnType() === null) {
                    $missing[] = $class.'@'.$method->getName();
                }
            }
        }

        $this->assertSame([], $missing, 'Add a return type to: '.implode(', ', $missing));
    }
}

<?php
declare(strict_types=1);

namespace RunAsRoot\CliConstructorArgAutoProxy\Test\Unit\Preference\Framework\ObjectManager\Config\Reader\Dom;

use PHPUnit\Framework\TestCase;
use RunAsRoot\CliConstructorArgAutoProxy\ObjectManager\Config\Reader\Dom;
use RunAsRoot\CliConstructorArgAutoProxy\Preference\Framework\ObjectManager\Config\Reader\Dom\Interceptor;

/**
 * The former preference class must keep working for an outdated app/etc/cli_arg_auto_proxy/di.xml.
 */
final class InterceptorTest extends TestCase
{
    public function test_deprecated_preference_class_still_is_the_enriching_reader(): void
    {
        $this->assertTrue(is_subclass_of(Interceptor::class, Dom::class));
    }
}

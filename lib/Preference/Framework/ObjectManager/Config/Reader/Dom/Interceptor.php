<?php
declare(strict_types=1);

namespace RunAsRoot\CliConstructorArgAutoProxy\Preference\Framework\ObjectManager\Config\Reader\Dom;

use RunAsRoot\CliConstructorArgAutoProxy\ObjectManager\Config\Reader\Dom;

/**
 * @deprecated The DI config reader is no longer declared as a preference, as Magento >= 2.4.8 fails on it during
 *             setup:di:compile. Kept only so that an outdated app/etc/cli_arg_auto_proxy/di.xml, which still
 *             declares the preference, does not break the application. Will be removed in the next major version.
 * @see Dom
 */
class Interceptor extends Dom
{
}

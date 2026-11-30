<?php
declare(strict_types=1);

namespace RunAsRoot\CliConstructorArgAutoProxy\Validator;

use Magento\Framework\ObjectManagerInterface;
use RunAsRoot\CliConstructorArgAutoProxy\Enum\ProxyClassEntityInterfaceEnum;
use RunAsRoot\CliConstructorArgAutoProxy\Exception\ClassIsNotEligibleForProxyException;

class IsClassEligibleForProxyValidator
{
    /**
     * @throws ClassIsNotEligibleForProxyException
     */
    public function validate(?string $className): void
    {
        if ($className === '' || $className === null) {
            throw new ClassIsNotEligibleForProxyException('Class name is empty');
        }

        if (strpos($className, ProxyClassEntityInterfaceEnum::PROXY_CLASS_SUFFIX) > 0) {
            throw new ClassIsNotEligibleForProxyException('Class is already a Proxy');
        }

        // The object manager already exists when a command is built, so a Proxy gains nothing. It also breaks compiled
        // interceptors (Mage-OS 4), which reuse the command's object manager argument and expect its original type.
        if (ltrim($className, '\\') === ObjectManagerInterface::class) {
            throw new ClassIsNotEligibleForProxyException('The object manager is never proxied');
        }

        if (!class_exists($className) && !interface_exists($className)) {
            throw new ClassIsNotEligibleForProxyException('Class does not exist: ' . $className);
        }

        // A generated Proxy extends the original class. That is impossible for final classes and breaks for PHP's own
        // classes: e.g. \DateTimeImmutable\Proxy::__wakeup() lacks the parent's return type, so autoloading it below
        // raises a deprecation that Magento turns into a fatal error while bin/magento boots.
        $reflectionClass = new \ReflectionClass($className);
        if ($reflectionClass->isInternal() || $reflectionClass->isFinal()) {
            throw new ClassIsNotEligibleForProxyException('Class is internal or final: ' . $className);
        }

        // skip - in case Proxy exists and is not a child of original class
        if (!is_a(
            $className . ProxyClassEntityInterfaceEnum::PROXY_CLASS_SUFFIX,
            $className,
            true
        )) {
            throw new ClassIsNotEligibleForProxyException(
                'Proxy already exists and is not a child of original class: ' . $className
            );
        }
    }
}
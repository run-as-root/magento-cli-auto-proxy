<?php
declare(strict_types=1);

namespace RunAsRoot\CliConstructorArgAutoProxy\Test\Unit;

use PHPUnit\Framework\TestCase;
use RunAsRoot\CliConstructorArgAutoProxy\Exception\ClassIsNotEligibleForProxyException;
use RunAsRoot\CliConstructorArgAutoProxy\Test\Unit\Validator\Fixture\EligibleClass;
use RunAsRoot\CliConstructorArgAutoProxy\Test\Unit\Validator\Fixture\FinalClass;
use RunAsRoot\CliConstructorArgAutoProxy\Test\Unit\Validator\Fixture\ForeignProxyClass;
use RunAsRoot\CliConstructorArgAutoProxy\Validator\IsClassEligibleForProxyValidator;

final class IsClassEligibleForProxyValidatorTest extends TestCase
{
    private IsClassEligibleForProxyValidator $sut;

    /** @var string[] */
    private array $autoloadedClasses = [];

    private \Closure $autoloadSpy;

    protected function setUp(): void
    {
        $this->sut = new IsClassEligibleForProxyValidator();
        $this->autoloadSpy = function (string $className): void {
            $this->autoloadedClasses[] = $className;
        };
        spl_autoload_register($this->autoloadSpy);
    }

    protected function tearDown(): void
    {
        spl_autoload_unregister($this->autoloadSpy);
    }

    public function test_validate_accepts_class_with_generated_proxy(): void
    {
        $this->sut->validate(EligibleClass::class);

        $this->addToAssertionCount(1);
    }

    public function test_validate_rejects_empty_class_name(): void
    {
        $this->expectException(ClassIsNotEligibleForProxyException::class);

        $this->sut->validate('');
    }

    public function test_validate_rejects_null_class_name(): void
    {
        $this->expectException(ClassIsNotEligibleForProxyException::class);

        $this->sut->validate(null);
    }

    public function test_validate_rejects_proxy_class(): void
    {
        $this->expectException(ClassIsNotEligibleForProxyException::class);

        $this->sut->validate(EligibleClass\Proxy::class);
    }

    public function test_validate_rejects_unknown_class(): void
    {
        $this->expectException(ClassIsNotEligibleForProxyException::class);

        $this->sut->validate('Some\Unknown\ClassName');
    }

    public function test_validate_rejects_internal_class_without_loading_its_proxy(): void
    {
        try {
            $this->sut->validate(\DateTimeImmutable::class);
            $this->fail('Internal class must not be eligible for a proxy');
        } catch (ClassIsNotEligibleForProxyException $exception) {
            $this->assertNotContains('DateTimeImmutable\Proxy', $this->autoloadedClasses);
        }
    }

    public function test_validate_rejects_internal_interface(): void
    {
        $this->expectException(ClassIsNotEligibleForProxyException::class);

        $this->sut->validate(\DateTimeInterface::class);
    }

    public function test_validate_rejects_final_class_without_loading_its_proxy(): void
    {
        try {
            $this->sut->validate(FinalClass::class);
            $this->fail('Final class must not be eligible for a proxy');
        } catch (ClassIsNotEligibleForProxyException $exception) {
            $this->assertNotContains(FinalClass::class . '\Proxy', $this->autoloadedClasses);
        }
    }

    public function test_validate_rejects_object_manager(): void
    {
        $this->expectException(ClassIsNotEligibleForProxyException::class);
        $this->expectExceptionMessage('The object manager is never proxied');

        $this->sut->validate(\Magento\Framework\ObjectManagerInterface::class);
    }

    public function test_validate_rejects_existing_proxy_that_is_no_child(): void
    {
        $this->expectException(ClassIsNotEligibleForProxyException::class);

        $this->sut->validate(ForeignProxyClass::class);
    }
}

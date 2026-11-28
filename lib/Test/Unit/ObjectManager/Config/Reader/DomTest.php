<?php
declare(strict_types=1);

namespace RunAsRoot\CliConstructorArgAutoProxy\Test\Unit\ObjectManager\Config\Reader;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\Config\FileResolverInterface;
use Magento\Framework\Config\ValidationStateInterface;
use Magento\Framework\ObjectManager\Config\Mapper\Dom as DomMapper;
use Magento\Framework\ObjectManager\Config\Reader\Dom as FrameworkDom;
use Magento\Framework\ObjectManager\Config\SchemaLocator;
use Magento\Framework\ObjectManagerInterface;
use PHPUnit\Framework\TestCase;
use RunAsRoot\CliConstructorArgAutoProxy\ObjectManager\Config\Reader\Dom;
use RunAsRoot\CliConstructorArgAutoProxy\Plugin\Dom\EnrichCliConfigWithProxyPlugin;

final class DomTest extends TestCase
{
    private Dom $sut;

    protected function setUp(): void
    {
        $fileResolver = $this->createStub(FileResolverInterface::class);
        $fileResolver->method('get')->willReturn([]);

        $this->sut = new Dom(
            $fileResolver,
            $this->createStub(DomMapper::class),
            $this->createStub(SchemaLocator::class),
            $this->createStub(ValidationStateInterface::class)
        );
    }

    public function test_is_a_magento_di_config_reader(): void
    {
        $this->assertInstanceOf(FrameworkDom::class, $this->sut);
    }

    public function test_read_returns_config_enriched_by_plugin(): void
    {
        $enrichedConfig = ['some' => 'result'];

        $plugin = $this->createMock(EnrichCliConfigWithProxyPlugin::class);
        $plugin->expects($this->once())
            ->method('afterRead')
            ->with($this->sut, [], 'global')
            ->willReturn($enrichedConfig);

        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->expects($this->once())
            ->method('get')
            ->with(EnrichCliConfigWithProxyPlugin::class)
            ->willReturn($plugin);
        ObjectManager::setInstance($objectManager);

        $this->assertSame($enrichedConfig, $this->sut->read('global'));
    }
}

<?php
declare(strict_types=1);

namespace RunAsRoot\CliConstructorArgAutoProxy\Test\Unit\Component;

use DOMDocument;
use DOMNode;
use DOMXPath;
use Magento\Framework\App\ObjectManager\ConfigLoader;
use Magento\Framework\Config\Dom as ConfigDom;
use Magento\Framework\ObjectManager\Config\Reader\DomFactory;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use RunAsRoot\CliConstructorArgAutoProxy\ObjectManager\Config\Reader\Dom;

/**
 * Tests component/app/etc/cli_arg_auto_proxy/di.xml, which composer deploys to app/etc/cli_arg_auto_proxy/di.xml.
 */
final class DiXmlTest extends TestCase
{
    private const DI_XML_PATH = '/component/app/etc/cli_arg_auto_proxy/di.xml';
    private const SCHEMA = 'urn:magento:framework:ObjectManager/etc/config.xsd';

    private DOMDocument $dom;
    private DOMXPath $xpath;

    protected function setUp(): void
    {
        $this->dom = new DOMDocument();
        $this->assertTrue($this->dom->load(dirname(__DIR__, 4) . self::DI_XML_PATH));

        $this->xpath = new DOMXPath($this->dom);
        $this->xpath->registerNamespace('xsi', 'http://www.w3.org/2001/XMLSchema-instance');
    }

    public function test_di_xml_is_valid_against_magento_schema(): void
    {
        $this->assertSame([], ConfigDom::validateDomDocument($this->dom, self::SCHEMA));
    }

    /**
     * Magento >= 2.4.8 setup:di:compile fails for preferences pointing to classes outside DI compilation (#18).
     */
    public function test_di_xml_declares_no_preference(): void
    {
        $this->assertSame(0, $this->xpath->query('//preference')->length);
    }

    public function test_config_loader_reader_factory_creates_enriching_reader(): void
    {
        $readerFactory = $this->getSingleNode(sprintf(
            '/config/type[@name="%s"]/arguments/argument[@name="readerFactory"][@xsi:type="object"]',
            ConfigLoader::class
        ));
        $virtualType = $this->getSingleNode(sprintf('/config/virtualType[@name="%s"]', trim($readerFactory->nodeValue)));
        $this->assertSame(DomFactory::class, $virtualType->attributes->getNamedItem('type')->nodeValue);

        $instanceName = $this->getSingleNode('arguments/argument[@name="instanceName"][@xsi:type="string"]', $virtualType);
        $this->assertSame(Dom::class, trim($instanceName->nodeValue));
    }

    /**
     * Guards the constructor argument names configured in di.xml against changes of the installed Magento framework.
     */
    public function test_magento_framework_provides_configured_constructor_arguments(): void
    {
        $readerFactoryType = $this->getConstructorParameter(ConfigLoader::class, 'readerFactory')->getType();
        $this->assertInstanceOf(ReflectionNamedType::class, $readerFactoryType);
        $this->assertSame(DomFactory::class, $readerFactoryType->getName());

        $this->assertTrue($this->getConstructorParameter(DomFactory::class, 'instanceName')->isOptional());
    }

    private function getSingleNode(string $expression, ?DOMNode $contextNode = null): DOMNode
    {
        $nodes = $this->xpath->query($expression, $contextNode);
        $this->assertSame(1, $nodes->length, 'Expected exactly one node for: ' . $expression);

        return $nodes->item(0);
    }

    private function getConstructorParameter(string $className, string $parameterName): ReflectionParameter
    {
        $constructor = (new ReflectionClass($className))->getConstructor();
        $this->assertNotNull($constructor);

        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->getName() === $parameterName) {
                return $parameter;
            }
        }

        $this->fail(sprintf('%s::__construct() has no parameter $%s', $className, $parameterName));
    }
}

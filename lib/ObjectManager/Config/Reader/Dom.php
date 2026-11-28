<?php
declare(strict_types=1);

namespace RunAsRoot\CliConstructorArgAutoProxy\ObjectManager\Config\Reader;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\ObjectManager\Config\Reader\Dom as FrameworkDom;
use RunAsRoot\CliConstructorArgAutoProxy\Plugin\Dom\EnrichCliConfigWithProxyPlugin;

/**
 * DI config reader that enriches the read config with proxies for CLI command constructor arguments.
 *
 * It is handed to \Magento\Framework\App\ObjectManager\ConfigLoader via its "readerFactory" constructor argument
 * (see app/etc/cli_arg_auto_proxy/di.xml) instead of being declared as a preference: since Magento 2.4.8,
 * setup:di:compile rejects preferences for classes that are not part of DI compilation.
 */
class Dom extends FrameworkDom
{
    /**
     * @inheritDoc
     */
    public function read($scope = null)
    {
        $result = parent::read($scope);

        return $this->runPlugin($result, $scope);
    }

    /**
     * Workaround for plugin execution.
     * You can not define plugin over Dom config reader, as it is created before Magento plugin functionality starts.
     */
    private function runPlugin(array $result, ?string $scope): array
    {
        /** @var EnrichCliConfigWithProxyPlugin $enrichPlugin */
        $enrichPlugin = ObjectManager::getInstance()->get(EnrichCliConfigWithProxyPlugin::class);
        return $enrichPlugin->afterRead($this, $result, $scope);
    }
}

## **\[library\] Cli Constructor Arg Auto Proxy**

## Features

### Auto add proxies as arguments to CLI command classes

Automatically injects Proxy for any argument defined in CLI command class constructor.  
Entry point of functionality is based on DI config reader that is used in both cases - developer and production modes.

## Technical Specification

### Plugins

#### `\RunAsRoot\CliConstructorArgAutoProxy\Plugin\Dom\EnrichCliConfigWithProxyPlugin`
* responsible for enriching DI config with Proxies for CLI command constructor arguments;
* executed after DI config reading;
* plugin is executed in not trivial way - called by a custom DI config reader (see section bellow for more details)
* Caller class: `\RunAsRoot\CliConstructorArgAutoProxy\ObjectManager\Config\Reader\Dom`

### DI config reader

Configured in `app/etc/cli_arg_auto_proxy/di.xml`:

| type                                             | argument        | value                                                                                                                              |
|--------------------------------------------------|-----------------|------------------------------------------------------------------------------------------------------------------------------------|
| Magento\Framework\App\ObjectManager\ConfigLoader | `readerFactory` | `RunAsRootCliArgAutoProxyDomReaderFactory` - virtual type of `Magento\Framework\ObjectManager\Config\Reader\DomFactory` creating `...\ObjectManager\Config\Reader\Dom` |

#### `\RunAsRoot\CliConstructorArgAutoProxy\ObjectManager\Config\Reader\Dom`
Workaround for plugin execution.  
Extends the DOM config reader of DI and calls the plugin after the DI config has been read - same purpose as regular Magento 2 Interceptors.  
It is not possible to define plugin over DOM config reader, as it is created before Magento plugin functionality starts.  
The reader is deliberately not declared as a preference for `Magento\Framework\ObjectManager\Config\Reader\Dom`:
since Magento 2.4.8, `setup:di:compile` fails for preferences pointing to classes that are not part of DI compilation
(this package is not a Magento module), see [#18](https://github.com/run-as-root/magento-cli-auto-proxy/issues/18).  
The former preference class `...\Preference\Framework\ObjectManager\Config\Reader\Dom\Interceptor` is deprecated.

### Services

#### `\RunAsRoot\CliConstructorArgAutoProxy\Service\EnrichCliConfigWithProxyService`
Enrich provided DI config with proxies for CLI class commands only.

#### `\RunAsRoot\CliConstructorArgAutoProxy\Service\GetProxiedConstructArgsConfigService`
Receives CLI command constructor arguments types and reformat them to Proxy types.  
Using `IsClassEligibleForProxyValidator` to determine is class eligible to be Proxied.

### Validator

#### `\RunAsRoot\CliConstructorArgAutoProxy\Validator\IsClassEligibleForProxyValidator`
Check is Proxy applicable for this specific class.  

### Mapper

#### `\RunAsRoot\CliConstructorArgAutoProxy\Mapper\ProxiedConstructArgsToDiConfigMapper`
Adds Proxy DI configs for specific CLI class command to DI configs pool.

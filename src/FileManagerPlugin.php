<?php
declare(strict_types=1);

namespace FileManager;

use Cake\Console\CommandCollection;
use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\ContainerInterface;
use Cake\Core\PluginApplicationInterface;
use Cake\Http\MiddlewareQueue;
use Cake\ORM\TableRegistry;
use FileManager\Application\Port\BusinessUserProviderInterface;
use FileManager\Application\Port\ManagedFileServeInterface;
use FileManager\Infrastructure\Adapter\ManagedFileServeAdapter;
use FileManager\Infrastructure\DI\BusinessUserProviderBinding;
use FileManager\Service\FileAccessChecker;

/**
 * Plugin for FileManager
 *
 * Registers:
 *  - Admin routes under /admin/file-manager/
 *  - BusinessUserProviderInterface (BusinessUsersAdapter when plugin is loaded,
 *    NullBusinessUserProvider otherwise)
 *  - FileAccessChecker service
 *  - ManagedFileServeInterface (used by host MediaController)
 *  - Admin menu adapter
 */
class FileManagerPlugin extends BasePlugin
{
    public function bootstrap(PluginApplicationInterface $app): void
    {
        $adapters   = (array)Configure::read('Menu.adminAdapters', []);
        $adapters[] = \FileManager\Menu\AdminMenuAdapter::class;
        Configure::write('Menu.adminAdapters', array_values(array_unique($adapters)));
    }

    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        return $middlewareQueue;
    }

    public function console(CommandCollection $commands): CommandCollection
    {
        return parent::console($commands);
    }

    public function services(ContainerInterface $container): void
    {
        BusinessUserProviderBinding::register($container);

        // FileAccessChecker (internal service used by ManagedFileServeAdapter)
        $container->addShared(FileAccessChecker::class, function () use ($container) {
            /** @var \FileManager\Model\Table\FmFilesTable $filesTable */
            $filesTable = TableRegistry::getTableLocator()->get('FileManager.FmFiles');
            /** @var \FileManager\Application\Port\BusinessUserProviderInterface $businessUserProvider */
            $businessUserProvider = $container->get(BusinessUserProviderInterface::class);

            return new FileAccessChecker($filesTable, $businessUserProvider);
        });

        $container->addShared(ManagedFileServeInterface::class, function () use ($container) {
            /** @var \FileManager\Model\Table\FmFilesTable $filesTable */
            $filesTable = TableRegistry::getTableLocator()->get('FileManager.FmFiles');
            /** @var \FileManager\Service\FileAccessChecker $fileAccessChecker */
            $fileAccessChecker = $container->get(FileAccessChecker::class);

            return new ManagedFileServeAdapter($filesTable, $fileAccessChecker);
        });
    }
}

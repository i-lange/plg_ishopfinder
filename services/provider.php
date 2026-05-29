<?php
/**
 * @package    plg_ishopfinder
 * @author     Pavel Lange <pavel@ilange.ru>
 * @link       https://github.com/i-lange/plg_ishopfinder
 * @copyright  (C) 2025 Pavel Lange <https://ilange.ru>
 * @license    GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\SiteRouter;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Joomla\Plugin\Finder\Ishopfinder\Extension\Ishopfinder;

/**
 * Класс Service Provider для плагина plg_ishopfinder
 * @since 1.0.0
 */
return new class () implements ServiceProviderInterface
{
    /**
     * Регистрируем с помощью контейнера внедрения зависимостей
     * @param Container $container Контейнер DI
     * @return void
     * @since 1.0.0
     */
    public function register(Container $container)
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $dispatcher = $container->get(DispatcherInterface::class);
                $plugin     = new Ishopfinder(
                    $dispatcher,
                    (array) PluginHelper::getPlugin('finder', 'ishopfinder')
                );
                $plugin->setApplication(Factory::getApplication());
                $plugin->setSiteRouter($container->get(SiteRouter::class));
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            }
        );
    }
};
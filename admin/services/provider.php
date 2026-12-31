<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Component\DBExporter\Administrator\Extension\DBExporterComponent;
use Joomla\Component\DBExporter\Administrator\Helper\DBExporterHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

/**
 * The DB Exporter service provider.
 *
 * Registers the factories Joomla's MVC dispatcher needs (MVC factory,
 * component dispatcher factory and router factory) for our namespace,
 * exposes the helper that views/models use, and tells the container how
 * to instantiate the component itself. Without these registrations the
 * framework silently falls back to LegacyComponent, which expects a
 * single-entry file (com_dbexporter/dbexporter.php) and throws
 * "404 Component not found" when it is missing.
 *
 * @since  1.0.0
 */
return new class implements ServiceProviderInterface
{
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Joomla\\Component\\DBExporter'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Joomla\\Component\\DBExporter'));
        $container->registerServiceProvider(new RouterFactory('\\Joomla\\Component\\DBExporter'));

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new DBExporterComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));
                $component->setRouterFactory($container->get(RouterFactoryInterface::class));

                return $component;
            }
        );

        $container->set(
            DBExporterHelper::class,
            function (Container $container) {
                return new DBExporterHelper();
            }
        );
    }
};
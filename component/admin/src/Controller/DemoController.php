<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Demo;

\defined('_JEXEC') or die;

/** Loads and removes the example, from the dashboard. */
class DemoController extends BaseController
{
    public function load(): void
    {
        $demo = $this->getDemo();

        try {
            $isLoaded = $demo->load();
            $this->setMessage(Text::_($isLoaded ? 'COM_CORKWALL_DEMO_LOADED' : 'COM_CORKWALL_DEMO_ALREADY'), $isLoaded ? 'message' : 'warning');
        } catch (\RuntimeException | \UnexpectedValueException) {
            $this->setMessage(Text::_('COM_CORKWALL_DEMO_ERROR'), 'error');
        }
    }

    public function remove(): void
    {
        $kept = $this->getDemo()->remove();

        $this->setMessage(Text::_('COM_CORKWALL_DEMO_REMOVED'));

        if ($kept) {
            $titles = array_map(static fn (string $title): string => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'), $kept);
            $this->app->enqueueMessage(Text::sprintf('COM_CORKWALL_DEMO_KEPT', implode(', ', $titles)), 'info');
        }
    }

    private function getDemo(): Demo
    {
        $this->checkToken();

        if (!Demo::isAllowed($this->app->getIdentity())) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->setRedirect(Route::_('index.php?option=com_corkwall&view=dashboard', false));

        return new Demo(Factory::getContainer()->get(DatabaseInterface::class));
    }
}

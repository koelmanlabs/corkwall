<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\Corkwall\Example\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use KoelmanLabs\Plugin\Corkwall\Example\Helper\Example as Boards;

\defined('_JEXEC') or die;

/** Loads and removes the example, from the dashboard of CorkWall. */
final class Example extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return ['onCorkwallDashboard' => 'addSection', 'onAjaxExample' => 'handle'];
    }

    public function addSection(Event $event): void
    {
        if (!$this->isAllowed()) {
            return;
        }

        $this->loadLanguage();
        $example  = new Boards($this->getDatabase());
        $isLoaded = $example->isLoaded();
        $boards   = $example->getBoards();

        ob_start();
        include PluginHelper::getLayoutPath('corkwall', 'example');
        $event->setArgument('result', [...$event->getArgument('result', []), ob_get_clean()]);
    }

    /** The buttons of the section, through com_ajax. */
    public function handle(): void
    {
        $app = $this->getApplication();

        // com_ajax is there for visitors too.
        if (!$app->isClient('administrator')) {
            return;
        }

        if (!$this->isAllowed()) {
            $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
            $app->redirect(Route::_('index.php', false));
        }

        $url = Route::_('index.php?option=com_corkwall&view=dashboard', false);

        if (!Session::checkToken()) {
            $app->enqueueMessage(Text::_('JINVALID_TOKEN_NOTICE'), 'warning');
            $app->redirect($url);
        }

        $this->loadLanguage();
        $example = new Boards($this->getDatabase());

        match ($app->getInput()->post->getCmd('do')) {
            'load'   => $this->load($example),
            'remove' => $this->remove($example),
            default  => null,
        };

        $app->redirect($url);
    }

    private function load(Boards $example): void
    {
        try {
            $isLoaded = $example->load();
            $this->getApplication()->enqueueMessage(Text::_($isLoaded ? 'PLG_CORKWALL_EXAMPLE_LOADED' : 'PLG_CORKWALL_EXAMPLE_ALREADY'), $isLoaded ? 'message' : 'warning');
        } catch (\RuntimeException | \UnexpectedValueException) {
            $this->getApplication()->enqueueMessage(Text::_('PLG_CORKWALL_EXAMPLE_ERROR'), 'error');
        }
    }

    private function remove(Boards $example): void
    {
        $kept = $example->remove();
        $this->getApplication()->enqueueMessage(Text::_('PLG_CORKWALL_EXAMPLE_REMOVED'));

        if ($kept) {
            $titles = array_map(static fn (string $title): string => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'), $kept);
            $this->getApplication()->enqueueMessage(Text::sprintf('PLG_CORKWALL_EXAMPLE_KEPT', implode(', ', $titles)), 'info');
        }
    }

    private function isAllowed(): bool
    {
        $app = $this->getApplication();

        return $app->isClient('administrator') && ComponentHelper::isEnabled('com_corkwall')
            && $app->getIdentity()->authorise('core.manage', 'com_corkwall') && Boards::isAllowed($app->getIdentity());
    }
}

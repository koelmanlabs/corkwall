<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\Quickicon\Corkwall\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Module\Quickicon\Administrator\Event\QuickIconsEvent;

\defined('_JEXEC') or die;

/** Shows moderators on the home dashboard which notes wait for them. */
final class Corkwall extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return ['onGetIcons' => 'addIcons'];
    }

    public function addIcons(QuickIconsEvent $event): void
    {
        $app = $this->getApplication();

        // The module with the notices of Joomla, such as updates.
        if ($event->getContext() !== 'update_quickicon' || !ComponentHelper::isEnabled('com_corkwall') || !$app->getIdentity()->authorise('core.manage', 'com_corkwall')) {
            return;
        }

        // A fault here must not close the administrator.
        try {
            $waiting = $app->bootComponent('com_corkwall')->getMVCFactory()->createModel('Dashboard', 'Administrator', ['ignore_request' => true])->getWaiting();
        } catch (\Throwable $e) {
            Log::add('CorkWall: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return;
        }

        if ($waiting === null) {
            return;
        }

        $this->loadLanguage();
        $icons = [];

        foreach (['pending' => 'view=notes&filter[state]=0', 'reported' => 'view=reports'] as $name => $link) {
            if ($waiting[$name]) {
                $number  = array_sum($waiting[$name]);
                $key     = 'PLG_QUICKICON_CORKWALL_' . strtoupper($name);
                // The lists remember their filters, so the link always sets the board.
                $board   = \count($waiting[$name]) === 1 ? array_key_first($waiting[$name]) : '';
                $icons[] = $this->icon($name, $link . '&filter[search]=&filter[board_id]=' . $board, $number === 1 ? Text::_($key . '_1') : Text::sprintf($key, $number), 'warning');
            }
        }

        $result   = $event->getArgument('result', []);
        $result[] = $icons ?: [$this->icon('none', 'view=dashboard', Text::_('PLG_QUICKICON_CORKWALL_NONE'), 'success')];
        $event->setArgument('result', $result);
    }

    private function icon(string $name, string $link, string $text, string $class): array
    {
        return [
            'link'  => 'index.php?option=com_corkwall&amp;' . str_replace('&', '&amp;', $link),
            'image' => 'icon-' . ['pending' => 'file-alt', 'reported' => 'flag', 'none' => 'check'][$name],
            'icon'  => '',
            'text'  => $text,
            'id'    => 'plg_quickicon_corkwall_' . $name,
            'class' => $class,
            'group' => 'MOD_QUICKICON_MAINTENANCE',
        ];
    }
}

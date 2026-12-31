<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;

/** Tab for Community Builder with the notes of a user on the boards of CorkWall. */
class getCorkwallTab extends cbTabHandler
{
    /** The title in the language of the visitor, unless the administrator chose another one. */
    public function getTabTitle($tab, $user, $ui, $postdata, $reason = null)
    {
        if ($tab->title !== 'CorkWall') {
            return parent::getTabTitle($tab, $user, $ui, $postdata, $reason);
        }

        $this->loadTexts();

        return Text::_('COM_CORKWALL_PROFILE_TAB');
    }

    /** Null without notes: Community Builder then hides the tab. */
    public function getDisplayTab($tab, $user, $ui)
    {
        if (!ComponentHelper::isEnabled('com_corkwall')) {
            return null;
        }

        // A fault here must not break the profile.
        try {
            $app   = Factory::getApplication();
            $model = $app->bootComponent('com_corkwall')->getMVCFactory()->createModel('Profile', 'Site', ['ignore_request' => true]);
            $model->setCurrentUser($app->getIdentity());
            $notes = $model->getNotes((int) $user->id, (int) $this->params->get('limit', 20));

            if (!$notes) {
                return null;
            }

            $this->loadTexts();
            $assets = $app->getDocument()->getWebAssetManager();
            $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
            $assets->useStyle('com_corkwall.messages');

            return $this->render($notes);
        } catch (\Throwable $e) {
            Log::add('CorkWall, Community Builder: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return null;
        }
    }

    private function render(array $notes): string
    {
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $html   = '<ul class="corkwall-messages">';

        foreach ($notes as $note) {
            $html .= '<li class="corkwall-message' . ($note->state ? '' : ' is-pending') . '">'
                . '<div class="corkwall-message-head"><strong>' . $escape($note->board) . '</strong>'
                . '<time datetime="' . HTMLHelper::_('date', $note->created, 'c') . '">' . HTMLHelper::_('date', $note->created, Text::_('DATE_FORMAT_LC4')) . '</time></div>'
                . ($note->state ? '' : '<strong class="corkwall-status">' . Text::_('COM_CORKWALL_STATE_PENDING') . '</strong>')
                . Labels::render($note, $note)
                . Photos::render($note)
                . ($note->title === '' ? '' : '<h3 class="corkwall-title">' . $escape($note->title) . '</h3>')
                . '<p class="corkwall-text">' . nl2br($escape($note->text)) . '</p>'
                . '<p class="corkwall-write"><a href="' . Route::_(Uddeim::getNoteLink($note)) . '">' . Text::_('COM_CORKWALL_SHOW_ON_BOARD')
                . '<span class="visually-hidden">: ' . $escape(Uddeim::noteTitle($note)) . '</span></a></p></li>';
        }

        return $html . '</ul>';
    }

    private function loadTexts(): void
    {
        Factory::getApplication()->getLanguage()->load('com_corkwall', JPATH_SITE . '/components/com_corkwall');
    }
}

<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Log\Log;

\defined('_JEXEC') or die;

/**
 * Names, photos and profile links from Community Builder.
 * Community Builder decides what the current user may see. A fault in it must not break the board.
 */
final class Profiles
{
    private const FOUNDATION = JPATH_ADMINISTRATOR . '/components/com_comprofiler/plugin.foundation.php';

    private bool $isReady = false;

    private bool $hasLinks = false;

    /** @param int[] $userIds The users to load together. */
    public function __construct(array $userIds)
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));

        if (
            !$userIds || !ComponentHelper::getParams('com_corkwall')->get('community_builder', 1)
            || !ComponentHelper::isEnabled('com_comprofiler') || !is_file(self::FOUNDATION)
        ) {
            return;
        }

        $this->guard(function () use ($userIds): void {
            include_once self::FOUNDATION;

            cbimport('cb.html');
            cbimport('language.front');
            \CBuser::advanceNoticeOfUsersNeeded($userIds);
            $this->hasLinks = (bool) \CBuser::getMyInstance()->authoriseView('profile', $userIds[0]);
            $this->isReady  = true;
        });
    }

    /** Adds the name, photo and profile link of the author to a note. */
    public function complete(object $note): void
    {
        $id = (int) $note->created_by;

        if (!$this->isReady || !$id) {
            return;
        }

        $this->guard(function () use ($note, $id): void {
            $user = \CBuser::getInstance($id, false);

            if (!$user) {
                return;
            }

            // The site can show user names in place of real names.
            $name = html_entity_decode(strip_tags((string) $user->getField('formatname', '', 'csv', 'none', 'list')), ENT_QUOTES, 'UTF-8');

            if (trim($name) !== '') {
                $note->author = trim($name);
            }

            $data = $user->getUserData();

            // Without a photo of the user, the first letter of the name is clearer than an empty face.
            if ($data->avatar && (int) $data->avatarapproved === 1) {
                $note->avatar = (string) $user->getField('avatar', '', 'csv', 'none', 'list');
            }

            // The profile of a blocked user does not open.
            if ($this->hasLinks && (int) $note->user_active === 1) {
                global $_CB_framework;
                $note->profile = (string) $_CB_framework->userProfileUrl($id, false);
            }
        });
    }

    private function guard(callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            $this->isReady = false;
            Log::add('CorkWall, Community Builder: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');
        }
    }
}

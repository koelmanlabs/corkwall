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
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Mailer;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\MailTexts;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;

\defined('_JEXEC') or die;

/** The page "Mail templates": the texts, an example on the page, and a test mail. */
class MailsController extends BaseController
{
    public function save(): void
    {
        [$type, $tag, $texts] = $this->read();

        $this->texts()->save($type, Notices::language($tag), $texts);
        $this->back($type, $tag, Text::_('COM_CORKWALL_MAILS_SAVED'));
    }

    /** Back to the texts of CorkWall itself. */
    public function reset(): void
    {
        [$type, $tag] = $this->read();

        $this->texts()->reset($type, $tag);
        $this->back($type, $tag, Text::_('COM_CORKWALL_MAILS_RESET_DONE'));
    }

    /** Sends the mail as it is on the page now, also if it is not saved. */
    public function test(): void
    {
        [$type, $tag, $texts] = $this->read();

        $user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById((int) $this->app->getIdentity()->id);

        try {
            $isSent = Mailer::deliver($user, $this->example($type, $tag, $texts));
            $reason = '';
        } catch (\Throwable $e) {
            $isSent = false;
            $reason = $e->getMessage();
        }

        // The page opens again with what was not saved.
        $this->app->setUserState('com_corkwall.mails.draft', $texts);
        $this->back(
            $type,
            $tag,
            $isSent ? Text::sprintf('COM_CORKWALL_MAILS_TEST_SENT', $user->email) : trim(Text::sprintf('COM_CORKWALL_MAILS_TEST_FAILED', $user->email) . ' ' . $reason),
            $isSent ? 'message' : 'error'
        );
    }

    /** The example on the page, while somebody types. */
    public function preview(): void
    {
        try {
            [$type, $tag, $texts] = $this->read();

            $mail   = $this->example($type, $tag, $texts);
            $result = new JsonResponse(['subject' => $mail['subject'], 'text' => $mail['text'], 'html' => Mailer::forPage($mail)]);
        } catch (\Throwable $e) {
            $result = new JsonResponse($e);
        }

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo $result;
        $this->app->close();
    }

    private function example(string $type, string $tag, array $texts): array
    {
        return Mailer::example($type, MailTexts::clean($type, $texts, Notices::language($tag)), $this->app->getIdentity(), Notices::language($tag));
    }

    /** @return array{string, string, array} The kind of mail, the language and the texts from the form. */
    private function read(): array
    {
        if (!$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'), 403);
        }

        if (!MailTexts::mayEdit($this->app->getIdentity())) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $type = $this->input->post->getCmd('type', '');
        $tag  = $this->input->post->getCmd('lang', '');

        if (!isset(MailTexts::TYPES[$type], MailTexts::languages()[$tag])) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }

        return [$type, $tag, array_filter((array) $this->input->post->get('mail', [], 'raw'), 'is_string')];
    }

    private function texts(): MailTexts
    {
        return new MailTexts(Factory::getContainer()->get(DatabaseInterface::class));
    }

    private function back(string $type, string $tag, string $message, string $kind = 'message'): void
    {
        $this->setRedirect(Route::_('index.php?option=com_corkwall&view=mails&type=' . $type . '&lang=' . $tag, false), $message, $kind);
    }
}

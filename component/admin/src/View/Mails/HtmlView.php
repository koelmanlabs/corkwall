<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\View\Mails;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Mailer;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\MailTexts;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;

\defined('_JEXEC') or die;

/** The texts of one kind of mail in one language, with an example. */
class HtmlView extends BaseHtmlView
{
    protected string $type = '';

    protected string $language = '';

    /** @var array<string, string> */
    protected array $languages = [];

    /** @var array<string, string> The texts in the form */
    protected array $texts = [];

    /** @var array<string, true> The kinds of mail with an own text */
    protected array $changed = [];

    /** @var array{subject: string, text: string, html: string, logo: ?array} */
    protected array $example = [];

    protected bool $hasBrand = false;

    protected bool $hasUddeim = false;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        if (!MailTexts::mayEdit($this->getCurrentUser())) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $texts           = new MailTexts(Factory::getContainer()->get(DatabaseInterface::class));
        $type            = $app->getInput()->get->getCmd('type', '');
        $tag             = $app->getInput()->get->getCmd('lang', '') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $this->languages = MailTexts::languages();
        $this->type      = isset(MailTexts::TYPES[$type]) ? $type : (string) array_key_first(MailTexts::TYPES);
        $this->language  = isset($this->languages[$tag]) ? $tag : (string) array_key_first($this->languages);
        $language        = Notices::language($this->language);
        $draft           = $app->getUserState('com_corkwall.mails.draft');
        $app->setUserState('com_corkwall.mails.draft', null);

        $this->texts     = \is_array($draft) ? MailTexts::clean($this->type, $draft, $language) : $texts->get($this->type, $language);
        $this->changed   = $texts->changed($this->language);
        $this->example   = Mailer::example($this->type, $this->texts, $this->getCurrentUser(), $language);
        $this->hasBrand  = Brand::isOn();
        $this->hasUddeim = (bool) Uddeim::getApi();

        $this->getDocument()->getWebAssetManager()->useStyle('com_corkwall.admin')->useScript('com_corkwall.mails');
        ToolbarHelper::title('CorkWall: ' . Text::_('COM_CORKWALL_MENU_MAILS'), 'envelope');
        ToolbarHelper::apply('mails.save');
        ToolbarHelper::custom('mails.test', 'envelope', '', 'COM_CORKWALL_MAILS_TEST', false);

        if (isset($this->changed[$this->type])) {
            ToolbarHelper::custom('mails.reset', 'undo', '', 'COM_CORKWALL_MAILS_RESET', false);
        }

        $this->getDocument()->getToolbar()->preferences('com_corkwall');
        parent::display($tpl);
    }

    protected function link(string $type): string
    {
        return 'index.php?option=com_corkwall&view=mails&type=' . $type . '&lang=' . $this->language;
    }
}

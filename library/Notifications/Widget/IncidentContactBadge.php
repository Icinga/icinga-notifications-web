<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Notifications\Widget;

use Icinga\Module\Notifications\Common\Auth;
use Icinga\Module\Notifications\Common\Icons;
use Icinga\Module\Notifications\Common\Links;
use Icinga\Module\Notifications\Model\IncidentContact;
use ipl\Html\Attributes;
use ipl\Html\BaseHtmlElement;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\Html\TemplateString;
use ipl\I18n\Translation;
use ipl\Web\Widget\Icon;
use ipl\Web\Url;
use ipl\Web\Widget\Link;
use ipl\Html\Html;

class IncidentContactBadge extends BaseHtmlElement
{
    use Translation;
    use Auth;

    protected IncidentContact $contact;

    protected $tag = 'span';

    protected $defaultAttributes = ['class' => 'incident-contact-badge'];

    /** @var bool Whether the rendered item should not include a link to the contact or contact groups*/
    private bool $disableContactLink = false;

    /** @var bool Whether the rendered item should not include a link to the schedule */
    private bool $disableScheduleLink = false;

    /**
     * Set whether the rendered item should not include a link to the contact and contact groups
     *
     * @param bool $disableLink
     *
     * @return $this
     */
    public function disableContactLink(bool $disableLink): static
    {
        $this->disableContactLink = $disableLink;

        return $this;
    }

    /**
     * Set whether the rendered item should not include a link to the schedule
     *
     * @param bool $disableLink
     *
     * @return $this
     */
    public function disableScheduleLink(bool $disableLink): static
    {
        $this->disableScheduleLink = $disableLink;

        return $this;
    }

    /**
     * Create an incident contact item with source icon
     *
     * @param IncidentContact $contact
     */
    public function __construct(IncidentContact $contact)
    {
        $this->contact = $contact;
    }

    protected function assemble(): void
    {
        $this->disableContactLink(! $this->getAuth()->hasPermission('notifications/view/contacts')
            || ! $this->getAuth()->hasPermission('notifications/config/contacts'));

        $this->disableScheduleLink(! $this->getAuth()->hasPermission('notifications/config/schedules'));

        if (isset($this->contact->contact_id)) {
            $icon = $this->contact->role === 'manager' ? new Icon(Icons::USER_MANAGER) : new Icon(Icons::USER);
            $title = $this->contact->role === 'manager' ? $this->translate("Manager") : $this->translate("User");

            $name = Text::create($this->contact->contact->full_name);
            $link = Links::contact($this->contact->contact_id);
            $disableLink = $this->disableContactLink;
        } elseif (isset($this->contact->contactgroup_id)) {
            $icon = new Icon(Icons::CONTACTGROUP);
            $title = $this->translate("Contact Group");

            $name = Text::create($this->contact->contactgroup->name);
            $link = Links::contactGroup($this->contact->contactgroup_id);
            $disableLink = $this->disableContactLink;
        } elseif (isset($this->contact->schedule_id)) {
            $icon = new Icon(Icons::SCHEDULE);
            $title = $this->translate("Schedule");

            $name = Text::create($this->contact->schedule->name);
            $link = Links::schedule($this->contact->schedule_id);
            $disableLink = $this->disableScheduleLink;
        }

        $icon->addAttributes(Attributes::create(['class' => 'incident-contact-icon']));

        $badgeElements = [
            $icon,
            new HtmlElement(
                'span',
                Attributes::create(['class' => 'incident-contact-name']),
                $name
            )
        ];

        if (! $disableLink) {
            $badgeContent = new Link(
                $badgeElements,
                $link
            );
        } else {
            $badgeContent = (new HtmlElement('span'))
                ->addHtml($badgeElements);
        }

        $this
            ->addAttributes(Attributes::create([
                'title' => sprintf("[%s] %s", $title, $name)
            ]))
            ->addHtml(
                 $badgeContent
            );

        if ($this->isManager()) {
            $this->addHtml(new HtmlElement(
                'span',
                Attributes::create(['class' => 'manager-notice']),
                Text::create(' ' . $this->translate('manages this incident'))
            ));
        }
    }

    private function isManager(): ?string {
        return $this->contact->role === 'manager';
    }
}

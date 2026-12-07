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
use ipl\I18n\Translation;
use ipl\Web\Widget\Icon;
use ipl\Web\Widget\Link;

class IncidentContactBadge extends BaseHtmlElement
{
    use Translation;
    use Auth;

    protected IncidentContact $incidentContact;

    protected $tag = 'span';

    protected $defaultAttributes = ['class' => 'incident-contact-badge'];

    /** @var bool Whether the rendered item should not include a link to the contact or contact groups */
    private bool $disableContactLink = false;

    /** @var bool Whether the rendered item should not include a link to the schedule */
    private bool $disableScheduleLink = false;

    /**
     * Create an incident contact item with source icon
     *
     * @param IncidentContact $incidentContact
     */
    public function __construct(IncidentContact $incidentContact)
    {
        $this->incidentContact = $incidentContact;
    }

    /**
     * Set whether the rendered item should not include a link to the contact and contact groups
     *
     * @param bool $disableLink
     *
     * @return $this
     */
    private function disableContactLink(bool $disableLink): static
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
    private function disableScheduleLink(bool $disableLink): static
    {
        $this->disableScheduleLink = $disableLink;

        return $this;
    }

    protected function assemble(): void
    {
        $this->disableContactLink(! $this->getAuth()->hasPermission('notifications/view/contacts')
            || ! $this->getAuth()->hasPermission('notifications/config/contacts'));

        $this->disableScheduleLink(! $this->getAuth()->hasPermission('notifications/config/schedules'));

        if (isset($this->incidentContact->contact_id)) {
            $icon = $this->incidentContact->role === 'manager' ? new Icon(Icons::USER_MANAGER) : new Icon(Icons::USER);
            $title = $this->incidentContact->role === 'manager'
                ?
                $this->translate("Manager")
                :
                $this->translate("User");

            $name = Text::create($this->incidentContact->contact->full_name);
            $link = Links::contact($this->incidentContact->contact_id);
            $disableLink = $this->disableContactLink;
        } elseif (isset($this->incidentContact->contactgroup_id)) {
            $icon = new Icon(Icons::CONTACTGROUP);
            $title = $this->translate("Contact Group");

            $name = Text::create($this->incidentContact->contactgroup->name);
            $link = Links::contactGroup($this->incidentContact->contactgroup_id);
            $disableLink = $this->disableContactLink;
        } elseif (isset($this->incidentContact->schedule_id)) {
            $icon = new Icon(Icons::SCHEDULE);
            $title = $this->translate("Schedule");

            $name = Text::create($this->incidentContact->schedule->name);
            $link = Links::schedule($this->incidentContact->schedule_id);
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
                ->addAttributes(Attributes::create(['class' => 'incident-contact-content']))
                ->addHtml(...$badgeElements);
        }
        $badgeContent->addAttributes(Attributes::create(['class' => 'incident-contact-content']));

        $this
            ->addAttributes(Attributes::create([
                'title' => sprintf("[%s] %s", $title, $name)
            ]))
            ->addHtml(
                $badgeContent
            );

        if ($this->incidentContact->role === 'manager') {
            $this->addHtml(new HtmlElement(
                'span',
                Attributes::create(['class' => 'manager-notice']),
                Text::create(' ' . $this->translate('manages this incident'))
            ));
        }
    }
}

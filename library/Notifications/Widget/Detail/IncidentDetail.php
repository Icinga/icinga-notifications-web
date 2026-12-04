<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Notifications\Widget\Detail;

use Icinga\Application\ClassLoader;
use Icinga\Application\Config;
use Icinga\Module\Notifications\Common\Auth;
use Icinga\Module\Notifications\Common\SourceHookLocator;
use Icinga\Module\Notifications\Model\Incident;
use Icinga\Module\Notifications\View\IncidentHistoryRenderer;
use Icinga\Module\Notifications\Widget\IncidentContactBadge;
use Icinga\Module\Notifications\Widget\EventSourceBadge;
use Icinga\Module\Notifications\Widget\ItemList\ObjectList;
use ipl\Html\Attributes;
use ipl\Html\BaseHtmlElement;
use ipl\Html\Html;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\Html\ValidHtml;
use ipl\I18n\Translation;
use ipl\Web\Layout\MinimalItemLayout;
use ipl\Web\Url;
use ipl\Web\Widget\CopyToClipboard;
use ipl\Web\Widget\EmptyState;
use ipl\Web\Widget\HorizontalKeyValue;
use ipl\Web\Widget\Link;

class IncidentDetail extends BaseHtmlElement
{
    use Auth;
    use Translation;

    protected Incident $incident;

    protected $defaultAttributes = [
        'class'                         => 'incident-detail',
        'data-pdfexport-page-breaks-at' => 'h2'
    ];

    protected $tag = 'div';

    public function __construct(Incident $incident)
    {
        $this->incident = $incident;
    }

    /** @return ValidHtml[] */
    protected function createNotificationRecipients(): array
    {
        $subscribers = new HtmlElement('ul', Attributes::create(['class' => 'badge-list incident-contact-list']));

        $recipients = new HtmlElement('ul', Attributes::create(['class' => 'badge-list incident-contact-list']));

        $query = $this->incident->incident_contact
            ->with(['contact', 'contactgroup', 'schedule'])
            ->orderBy('role', SORT_DESC);

        foreach ($query as $incident_contact) {
            if ($incident_contact->role === "subscriber" || $incident_contact->role === "manager") {
                $subscribers->addHtml(new HtmlElement('li', null, new IncidentContactBadge($incident_contact)));

                if ($incident_contact->role === "manager") {
                    $subscribers->addHtml(new HtmlElement(
                        'li',
                        Attributes::create(['class' => 'manager-notice']),
                        new Text(' ' . $this->translate('is managing this incident.'))
                    ));
                }
            } else {
                $recipients->addHtml(new HtmlElement('li', null, new IncidentContactBadge($incident_contact)));
            }
        }
        if ($subscribers->isEmpty()) {
            $subscribers = new EmptyState($this->translate('No subscribers.'));
        }

        if ($recipients->isEmpty()) {
            $recipients = new EmptyState($this->translate('No recipients.'));
        }

        return [
            Html::tag('h2', $this->translate('Notification Recipients')),
            new HorizontalKeyValue($this->translate('Subscribers'), $subscribers),
            new HorizontalKeyValue($this->translate('Recipients'), $recipients),
        ];
    }

    /** @return ValidHtml[] */
    protected function createRelatedObject(): array
    {
        $object = $this->incident->object;
        $hook = null;
        foreach ($object->sources as $source) {
            $hook = SourceHookLocator::forType($source->type);
            if ($hook !== null) {
                break;
            }
        }

        $objectUrl = $hook?->createObjectLink($object->id_tags);
        if ($objectUrl === null) {
            if (! isset($object->url)) {
                return [];
            }

            $objectUrl = new Link(
                $object->name,
                Url::fromPath($object->url),
                ['data-base-target' => '_next']
            );
        } else {
            $objectUrl = new HtmlElement('div', Attributes::create([
                'data-base-target' => '_next',
                'class' => ['icinga-module', 'module-' . ClassLoader::extractModuleName($hook::class)]
            ]), $objectUrl);
        }

        return [
            new HtmlElement('h2', null, Text::create($this->translate('Related Object'))),
            $objectUrl
        ];
    }

    protected function createMessage(): array
    {
        $isEmpty = empty($this->incident->message);
        $message = new HtmlElement(
            'div',
            Attributes::create([
                'class' => ['message', $isEmpty ? 'empty' : '', 'collapsible'],
                'id' => 'persist-collapse-state',
                'data-visible-height' => 100
            ]),
            $isEmpty
                ? new EmptyState($this->translate('No message available'))
                : Text::create(
                    substr(
                        $this->incident->message,
                        0,
                        (int) Config::module('notifications')
                            ->get('settings', 'event_message_character_limit', 10000)
                    )
                )
        );

        if (! $isEmpty) {
            CopyToClipboard::attachTo($message);
        }

        return [
            new HtmlElement('h2', content: Text::create($this->translate('Message'))),
            $message
        ];
    }

    /** @return ValidHtml[] */
    protected function createHistory(): array
    {
        $query = $this->incident->incident_history
            ->with([
                'contact',
                'rule',
                'rule_entry',
                'contactgroup',
                'schedule',
            ])
            ->withColumns(['channel_label' => 'channel.available_channel_type.name']);

        return [
            Html::tag('h2', $this->translate('Incident History')),
            (new ObjectList($query, new IncidentHistoryRenderer()))
                ->setItemLayoutClass(MinimalItemLayout::class)
                ->setDetailActionsDisabled()
        ];
    }

    /** @return ValidHtml[] */
    protected function createSources(): array
    {
        $list = new HtmlElement('ul', Attributes::create(['class' => 'badge-list']));
        $openedByList = new HtmlElement('ul', Attributes::create(['class' => 'badge-list']));
        foreach ($this->incident->object->sources as $source) {
            if ($source->id === $this->incident->source_id) {
                $openedByList->addHtml((new HtmlElement(
                    'li',
                    null,
                    (new EventSourceBadge($source))
                        ->addAttributes(
                            Attributes::create(['class' => 'opened-by'])
                        )
                )));
                $openedByList->addHtml((new HtmlElement(
                    'li',
                    Attributes::create(['class' => 'opened-by-timestamp']),
                    new Text($this->incident->started_at->format('M d, G:i'))
                )));
            } else {
                $list->addHtml(new HtmlElement('li', null, new EventSourceBadge($source)));
            }
        }

        if ($openedByList->isEmpty()) {
            $openedByList = new EmptyState($this->translate('Source that opened this incident is no longer available'));
        }

        $sourceList = [
            Html::tag('h2', $this->translate('Event Sources')),
            new HorizontalKeyValue($this->translate('Opened by'), $openedByList),
        ];

        if (! $list->isEmpty()) {
            $sourceList[] = new HorizontalKeyValue($this->translate("Further sources"), $list);
        }

        return $sourceList;
    }

    /** @return ValidHtml[] */
    protected function createObjectTags(): array
    {
        $list = [];
        foreach ($this->incident->object->id_tags as $tag => $value) {
            $list[] = new HorizontalKeyValue($tag, $value);
        }

        return [
            Html::tag('h2', $this->translate('Tags')),
            $list
        ];
    }

    protected function assemble(): void
    {
        $this->add([
            $this->createNotificationRecipients(),
            $this->createHistory(),
            $this->createRelatedObject(),
            $this->createMessage(),
            $this->createSources(),
            $this->createObjectTags(),
        ]);
    }
}

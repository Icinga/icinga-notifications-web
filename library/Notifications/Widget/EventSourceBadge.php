<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Notifications\Widget;

use Icinga\Module\Notifications\Common\Auth;
use Icinga\Module\Notifications\Common\SourceHookLocator;
use Icinga\Module\Notifications\Model\Source;
use ipl\Html\Attributes;
use ipl\Html\TemplateString;
use ipl\Html\BaseHtmlElement;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\Web\Url;
use ipl\Web\Widget\Ball;
use ipl\Web\Widget\Link;

class EventSourceBadge extends BaseHtmlElement
{
    use Auth;

    protected Source $source;

    protected $tag = 'span';

    protected $defaultAttributes = ['class' => 'event-source-badge'];

    /**
     * Create an event source badge with source icon
     *
     * @param Source $source
     */
    public function __construct(Source $source)
    {
        $this->source = $source;
    }

    protected function assemble(): void
    {
        $visual = (new Ball(Ball::SIZE_LARGE))
            ->addAttributes(Attributes::create(['class' => 'source-icon']))
            ->addHtml($this->source->getIcon());
        $sourceName = new HtmlElement(
            'span',
            Attributes::create(['class' => 'source-name']),
            content: Text::create($this->source->name),
        );

        $badgeContent = (new HtmlElement(tag: 'span'))
            ->addHtml($visual)
            ->addHtml($sourceName);

        if ($this->getAuth()->hasPermission('config/modules')) {
            $badgeContent = new Link(
                [$visual, $sourceName],
                Url::fromPath('notifications/source', ['id' => $this->source->id]),
                ['data-base-target' => '_next']
            );
        }

        $this
            ->addAttributes(Attributes::create([
                'title' => sprintf('%s (%s)', $this->source->name, SourceHookLocator::labelFor($this->source->type))
            ]))
            ->addHtml(
                $badgeContent
            );
    }
}

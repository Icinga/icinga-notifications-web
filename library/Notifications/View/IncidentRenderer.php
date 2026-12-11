<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Notifications\View;

use Icinga\Module\Notifications\Common\Icons;
use Icinga\Module\Notifications\Common\Links;
use Icinga\Module\Notifications\Common\Severity;
use Icinga\Module\Notifications\Common\SourceHookLocator;
use Icinga\Module\Notifications\Model\Incident;
use ipl\Html\Attributes;
use ipl\Html\FormattedString;
use ipl\Html\Html;
use ipl\Html\HtmlDocument;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\I18n\Translation;
use ipl\Web\Common\ItemRenderer;
use ipl\Web\Widget\Ball;
use ipl\Web\Widget\Icon;
use ipl\Web\Widget\Link;
use ipl\Web\Widget\TimeAgo;
use ipl\Web\Widget\TimeSince;

/** @implements ItemRenderer<Incident> */
class IncidentRenderer implements ItemRenderer
{
    use Translation;

    public function assembleAttributes($item, Attributes $attributes, string $layout): void
    {
        $attributes->get('class')->addValue('incident');
    }

    public function assembleVisual($item, HtmlDocument $visual, string $layout): void
    {
        $content = $item->severity->getIcon();
        if ($item->severity === Severity::OK || $item->severity === Severity::ERROR) {
            $content->setStyle('fa-regular');
        }

        $visual->addHtml($content);
    }

    public function assembleTitle($item, HtmlDocument $title, string $layout): void
    {
        $title->addHtml(Html::tag('span', [], sprintf('#%d:', $item->id)));

        $title->addHtml(
            $layout === 'header'
            ? new HtmlElement('span', Attributes::create(['class' => 'subject']), new Text($item->object->name))
            : new Link($item->object->name, Links::incident($item->id), ['class' => 'subject'])
        );
    }

    public function assembleCaption($item, HtmlDocument $caption, string $layout): void
    {
        $caption->addHtml(new Text($item->summary));
    }

    public function assembleExtendedInfo($item, HtmlDocument $info, string $layout): void
    {
        if ($item->severity !== Severity::OK && $item->mute_reason !== null) {
            $info->addHtml(new Icon(Icons::MUTE, ['title' => $item->mute_reason]));
        }

        if ($item->recovered_at !== null) {
            $info->addHtml(FormattedString::create(
                $this->translate('closed %s', '(incident) ... <relative time>'),
                new TimeAgo($item->recovered_at->getTimestamp())
            ));
        } else {
            $info->addHtml(new TimeSince($item->started_at->getTimestamp()));
        }
    }

    public function assembleFooter($item, HtmlDocument $footer, string $layout): void
    {
        $icons = Html::tag('span', ['class' => 'source-icons'], null);

        if (empty($item->object->sources)) {
            $icons->addHtml(new Icon('circle-question', [
                'title' => $this->translate('No source information available')
            ]));
        } else {
            foreach ($item->object->sources as $source) {
                if ($item->source_id === $source->id) {
                    $icons->prepend(
                        (new Ball(Ball::SIZE_BIG))
                            ->addAttributes(
                                Attributes::create(
                                    [
                                        'class' => 'source-icon opened-by',
                                        'title' => sprintf(
                                            '%s (%s)',
                                            $source->name,
                                            SourceHookLocator::labelFor($source->type)
                                        )
                                    ]
                                )
                            )
                            ->addHtml($source->getIcon())
                    );
                } else {
                    $icons->addHtml(
                        (new Ball(Ball::SIZE_BIG))
                            ->addAttributes(
                                Attributes::create(
                                    [
                                        'class' => 'source-icon',
                                        'title' => sprintf(
                                            '%s (%s)',
                                            $source->name,
                                            SourceHookLocator::labelFor($source->type)
                                        )
                                    ]
                                )
                            )
                            ->addHtml($source->getIcon())
                    );
                }
            }

            $footer->addHtml($icons);
        }
    }

    public function assemble($item, string $name, HtmlDocument $element, string $layout): bool
    {
        return false; // no custom sections
    }
}

<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Notifications\Forms;

use ipl\Web\Common\CalloutType;
use ipl\Web\Common\CsrfCounterMeasure;
use ipl\Web\Compat\CompatForm;
use ipl\Web\Widget\Callout;

class DeleteEventRuleForm extends CompatForm
{
    use CsrfCounterMeasure;

    protected function assemble(): void
    {
        $this->applyDefaultElementDecorators();
        $this->addCsrfCounterMeasure();

        $this->addHtml(new Callout(
            CalloutType::Warning,
            $this->translate(
                'This notification rule can never match, as its source type provides no event types.'
                . ' It can only be deleted.'
            )
        ));

        $this->addElement('submit', 'delete', [
            'label' => $this->translate('Delete Event Rule'),
            'class' => 'btn-remove'
        ]);
    }
}

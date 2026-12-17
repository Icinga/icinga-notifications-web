<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Notifications\Controllers;

use Icinga\Module\Notifications\Common\JobTracker;
use Icinga\Module\Notifications\Model\JobQueue;
use Icinga\Web\Controller\ActionController;
use Icinga\Web\Session;

/**
 * Report the state of the jobs tracked by {@see JobTracker}
 *
 * Polled by quick-action.js for each quick action marked as pending, to reload it once the daemon has
 * processed the job.
 *
 * This class does not extend a module controller, because {@see static::stateAction()} must be available to users
 * without the `module/notifications` permission.
 */
class JobController extends ActionController
{
    /**
     * Report the state of the tracked job with the given id as JSON
     *
     * @return void
     */
    public function stateAction(): void
    {
        $jobId = $this->params->getRequired('id');
        $tracker = JobTracker::instance();
        $state = $tracker->getState($jobId);
        $action = $tracker->getAction($jobId);

        if ($state !== null && JobTracker::isFinished($state)) {
            $tracker->forget($jobId);
            Session::getSession()->write();
        }

        $messages = [
            'subscribe' => [
                'success' => $this->translate('You are now subscribed to this incident'),
                'failure' => $this->translate('Could not subscribe you to this incident')
            ],
            'unsubscribe' => [
                'success' => $this->translate('You have unsubscribed from this incident'),
                'failure' => $this->translate('Could not unsubscribe you from this incident')
            ],
            'manage' => [
                'success' => $this->translate('You are now managing this incident'),
                'failure' => $this->translate('Could not assign you as the manager of this incident')
            ],
            'unmanage' => [
                'success' => $this->translate('You are no longer managing this incident'),
                'failure' => $this->translate('Could not remove you as the manager of this incident')
            ],
        ];

        if ($state !== null) {
            switch ($state) {
                case JobQueue::STATE_ERROR:
                    $message = $messages[$action]['failure'] . ': '
                        . $this->translate('Check Icinga Notifications logs for details.');
                    $err = true;
                    break;
                case JobTracker::STATE_TIMED_OUT:
                    $message = $messages[$action]['failure'] . ': '
                        . $this->translate('Make sure Icinga Notifications is running.');
                    $err = true;
                    break;
                default:
                    $message = $messages[$action]['success'];
                    $err = false;
                    break;
            }

            $finished = Jobtracker::isFinished($state);
        } else {
            $message = null;
            $finished = true;
            $err = false;
        }

        $this->getResponse()->json()->setSuccessData([
            'finished' => $finished,
            'message' => $message,
            'error' => $err
        ])->sendResponse();
    }
}

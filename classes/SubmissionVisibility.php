<?php

/**
 * @file plugins/generic/reviewerDirectory/classes/SubmissionVisibility.php
 *
 * Copyright (c) 2026 OJSBR (https://ojsbr.com)
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class SubmissionVisibility
 *
 * @brief Which submissions the current user may see paired with their reviewers.
 *
 * The counts of a reviewer (reviews in progress, completed, declined) tell nobody who
 * reviews what, and the core shows them to every editor choosing a reviewer. The ids of
 * the submissions do: an editor learns from them who reviews a submission. The core shows
 * that only to the editors assigned to the submission, never to its authors nor to the
 * other reviewers of an anonymous review (AnonymizeData). The same rule applies here:
 *
 * - a journal manager or a site administrator sees every submission;
 * - any other editor sees the submissions they are assigned to as an editor;
 * - nobody sees a submission they are an author of or a reviewer of.
 */

namespace APP\plugins\generic\reviewerDirectory\classes;

use Illuminate\Support\Facades\DB;
use PKP\context\Context;
use PKP\security\Role;

class SubmissionVisibility
{
    protected bool $seesAll = false;

    /** @var array<int,true> Submission ids the user edits */
    protected array $edited = [];

    /** @var array<int,true> Submission ids the user wrote or reviews */
    protected array $excluded = [];

    public function __construct(Context $context, int $userId)
    {
        $now = time();
        $activeGroups = [];
        $memberships = DB::table('user_user_groups AS uug')
            ->join('user_groups AS ug', 'ug.user_group_id', '=', 'uug.user_group_id')
            ->where('uug.user_id', $userId)
            ->get(['uug.user_group_id', 'uug.date_start', 'uug.date_end', 'ug.role_id', 'ug.context_id']);
        foreach ($memberships as $membership) {
            if (($membership->date_start && strtotime((string) $membership->date_start) > $now)
                || ($membership->date_end && strtotime((string) $membership->date_end) <= $now)) {
                continue;
            }
            $activeGroups[(int) $membership->user_group_id] = true;
            if ((int) $membership->role_id === Role::ROLE_ID_SITE_ADMIN
                || ((int) $membership->role_id === Role::ROLE_ID_MANAGER && (int) $membership->context_id === (int) $context->getId())) {
                $this->seesAll = true;
            }
        }

        $assignments = DB::table('stage_assignments AS sa')
            ->join('user_groups AS ug', 'ug.user_group_id', '=', 'sa.user_group_id')
            ->join('submissions AS s', 's.submission_id', '=', 'sa.submission_id')
            ->where('s.context_id', $context->getId())
            ->where('sa.user_id', $userId)
            ->get(['sa.submission_id', 'sa.user_group_id', 'ug.role_id']);
        foreach ($assignments as $assignment) {
            $roleId = (int) $assignment->role_id;
            if ($roleId === Role::ROLE_ID_AUTHOR) {
                $this->excluded[(int) $assignment->submission_id] = true;
            } elseif (in_array($roleId, [Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR], true) && isset($activeGroups[(int) $assignment->user_group_id])) {
                $this->edited[(int) $assignment->submission_id] = true;
            }
        }

        $reviewed = DB::table('review_assignments AS ra')
            ->join('submissions AS s', 's.submission_id', '=', 'ra.submission_id')
            ->where('s.context_id', $context->getId())
            ->where('ra.reviewer_id', $userId)
            ->pluck('ra.submission_id');
        foreach ($reviewed as $submissionId) {
            $this->excluded[(int) $submissionId] = true;
        }
    }

    /**
     * Whether the user may see who reviews this submission.
     */
    public function canSee(int $submissionId): bool
    {
        if (isset($this->excluded[$submissionId])) {
            return false;
        }
        return $this->seesAll || isset($this->edited[$submissionId]);
    }
}

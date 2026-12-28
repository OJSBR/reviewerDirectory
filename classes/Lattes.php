<?php

/**
 * @file plugins/generic/reviewerDirectory/classes/Lattes.php
 *
 * Copyright (c) 2026 OJSBR (https://ojsbr.com)
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class Lattes
 *
 * @brief Recognizes a Lattes CV (the national CV database of Brazil) in the homepage URL
 *  of an account.
 *
 *  OJS and OMP have no field of their own for it: people type the link in the URL of their
 *  profile, in the short form of lattes.cnpq.br or as the address of the CV search. Any
 *  other address is not a Lattes CV and is left out.
 */

namespace APP\plugins\generic\reviewerDirectory\classes;

class Lattes
{
    /** The address of a CV: 16 digits. */
    protected const SHORT = '~^(?:https?://)?(?:www\.)?lattes\.cnpq\.br/(\d{16})/?(?:[?#].*)?$~i';

    /** The CV search, which takes the same 16 digits or the older identifier (K and nine characters). */
    protected const SEARCH = '~^(?:https?://)?(?:www\.)?buscatextual\.cnpq\.br/buscatextual/(?:cv|visualizacv\.(?:do|jsp))/?\?(?:[^#]*&)?id=(\d{16}|K[0-9A-Z]{9})(?:[&#].*)?$~i';

    /**
     * The identifier of the CV, or an empty string when the address is not one.
     */
    public static function idOf(?string $url): string
    {
        $url = preg_replace('/\s+/u', '', (string) $url) ?? '';
        return preg_match(self::SHORT, $url, $match) || preg_match(self::SEARCH, $url, $match)
            ? strtoupper($match[1])
            : '';
    }

    /**
     * The address of the CV, rebuilt from its identifier, never as it was typed.
     */
    public static function urlOf(string $id): string
    {
        return match (true) {
            $id === '' => '',
            ctype_digit($id) => 'https://lattes.cnpq.br/' . $id,
            default => 'https://buscatextual.cnpq.br/buscatextual/visualizacv.do?id=' . $id,
        };
    }

    /**
     * Whether any of the reviewers has one: the column is only offered then.
     *
     * @param array<array<string,mixed>> $reviewers
     */
    public static function isUsedBy(array $reviewers): bool
    {
        foreach ($reviewers as $reviewer) {
            if ($reviewer['lattesId'] !== '') {
                return true;
            }
        }
        return false;
    }
}

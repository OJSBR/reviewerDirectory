<?php

/**
 * @file plugins/generic/reviewerDirectory/tests/LattesTest.php
 *
 * Copyright (c) 2026 OJSBR (https://ojsbr.com)
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class LattesTest
 *
 * @brief Only a Lattes CV in the URL of the profile reaches the column, always as a clean address.
 */

namespace APP\plugins\generic\reviewerDirectory\tests;

use APP\plugins\generic\reviewerDirectory\classes\Lattes;
use PKP\tests\PKPTestCase;

class LattesTest extends PKPTestCase
{
    public function testRecognizesTheAddressesPeopleType(): void
    {
        foreach ([
            'http://lattes.cnpq.br/1234567890123456' => '1234567890123456',
            'https://lattes.cnpq.br/1234567890123456/' => '1234567890123456',
            ' lattes.cnpq.br/1234567890123456 ' => '1234567890123456',
            'http://www.lattes.cnpq.br/1234567890123456?x=1' => '1234567890123456',
            'http://buscatextual.cnpq.br/buscatextual/visualizacv.do?id=K4712345Z0' => 'K4712345Z0',
            'http://buscatextual.cnpq.br/buscatextual/visualizacv.do?id=k4712345z0&tokenCaptchar=03AGd_Bq-2' => 'K4712345Z0',
            'http://buscatextual.cnpq.br/buscatextual/visualizacv.do?metodo=apresentar&id=K4712345Z0' => 'K4712345Z0',
            'https://buscatextual.cnpq.br/buscatextual/cv?id=1234567890123456' => '1234567890123456',
        ] as $typed => $id) {
            $this->assertSame($id, Lattes::idOf($typed), $typed);
        }
    }

    public function testLeavesEveryOtherAddressOut(): void
    {
        foreach ([
            null, '', 'https://orcid.org/0000-0002-1825-0097', 'https://www.example.edu/~ana', 'http://lattes.cnpq.br/',
            'http://lattes.cnpq.br/12345', 'https://example.com/?u=http://lattes.cnpq.br/1234567890123456',
            'https://lattes.cnpq.br.example.com/1234567890123456', 'javascript:alert(1)//lattes.cnpq.br/1234567890123456',
            'http://buscatextual.cnpq.br/buscatextual/visualizacv.do?other=K4712345Z0',
        ] as $typed) {
            $this->assertSame('', Lattes::idOf($typed), (string) $typed);
        }
    }

    public function testTheAddressIsRebuiltFromTheIdentifier(): void
    {
        $this->assertSame('https://lattes.cnpq.br/1234567890123456', Lattes::urlOf('1234567890123456'));
        $this->assertSame('https://buscatextual.cnpq.br/buscatextual/visualizacv.do?id=K4712345Z0', Lattes::urlOf('K4712345Z0'));
        $this->assertSame('', Lattes::urlOf(''));
    }

    public function testTheColumnIsOnlyOfferedWhenSomeReviewerHasOne(): void
    {
        $this->assertFalse(Lattes::isUsedBy([]));
        $this->assertFalse(Lattes::isUsedBy([['lattesId' => '']]));
        $this->assertTrue(Lattes::isUsedBy([['lattesId' => ''], ['lattesId' => '1234567890123456']]));
    }
}

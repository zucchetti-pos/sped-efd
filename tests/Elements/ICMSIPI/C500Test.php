<?php

namespace NFePHP\EFD\Tests\Elements\ICMSIPI;

use NFePHP\EFD\Elements\ICMSIPI\C500;
use PHPUnit\Framework\TestCase;
use stdClass;

class C500Test extends TestCase
{
    public function testC500WithAlphanumericCnpj()
    {
        $std = new stdClass();
        $std->CHV_DOCe = '520604VL1J4ZDW000163550120000007801267301615';
        $std->CHV_DOCe_REF = '520604VL1J4ZDW000163550120000007801267301615';

        $std->VL_DOC = 1;
        $std->VL_FORN = 1;

        $element = new C500($std);

        $line = (string) $element;

        $this->assertEmpty($element->errors === [] ? [] : preg_grep('/CHV_DOCe/i', $element->errors));
        $this->assertEquals(2, substr_count($line, '520604VL1J4ZDW000163550120000007801267301615'));
    }
}

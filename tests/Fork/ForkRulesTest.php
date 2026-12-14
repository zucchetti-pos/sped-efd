<?php

namespace NFePHP\EFD\Tests\Fork;

use NFePHP\EFD\Blocks\ICMSIPI\Block0;
use NFePHP\EFD\Blocks\ICMSIPI\BlockE;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Regras específicas do fork zucchetti-pos.
 *
 * Os elementos são criados com a vigência do bloco, como na geração real, para que os
 * JSONs de storage/layouts (que sobrepõem as regras da classe) também sejam verificados.
 * Se um sync com o nfephp-org sobrescrever alguma regra, este teste falha.
 */
final class ForkRulesTest extends TestCase
{
    private const CNPJ = '12ABC34501DE35';
    private const CHAVE = '42261212ABC34501DE35550010000000011000000018';

    public static function acceptedValues(): array
    {
        return [
            'CRC curto' => ['Z0100', 'CRC', '038944'],
            'CRC vazio' => ['Z0100', 'CRC', ''],
            'CNPJ alfanumérico no 0000' => ['Z0000', 'CNPJ', self::CNPJ],
            'CNPJ alfanumérico no 0100' => ['Z0100', 'CNPJ', self::CNPJ],
            'CNPJ alfanumérico no 0150' => ['Z0150', 'CNPJ', self::CNPJ],
            'chave alfanumérica no C100' => ['C100', 'CHV_NFE', self::CHAVE],
            'chave alfanumérica no C500' => ['C500', 'CHV_DOCE', self::CHAVE],
            'chave alfanumérica no D100' => ['D100', 'CHV_CTE', self::CHAVE],
            'CST de serviço vazio no C190' => ['C190', 'CST_ICMS', ''],
            'CST com 2 dígitos no C190' => ['C190', 'CST_ICMS', '90'],
            'código de obrigação 001 no E116' => ['E116', 'COD_OR', '001'],
            'código de obrigação 999 no E250' => ['E250', 'COD_OR', '999'],
            'motivo de inventário 06' => ['H005', 'MOT_INV', '06'],
            'ordem de produção ausente no K230' => ['K230', 'COD_DOC_OP', null],
        ];
    }

    /**
     * @dataProvider acceptedValues
     */
    public function testForkRuleIsAccepted(string $register, string $field, ?string $value): void
    {
        $this->assertSame([], $this->errorsOf($register, $field, $value));
    }

    public function testProductionOrderCodeIsLimitedToThirtyCharacters(): void
    {
        $this->assertNotEmpty($this->errorsOf('K230', 'COD_DOC_OP', str_repeat('A', 31)));
    }

    public static function paymentRegisters(): array
    {
        return ['E116' => ['e116'], 'E250' => ['e250']];
    }

    /**
     * O webserver envia os dados de processo como string vazia quando não há processo.
     *
     * @dataProvider paymentRegisters
     */
    public function testPaymentWithEmptyProcessFieldsIsAccepted(string $register): void
    {
        $block = new BlockE();
        $block->$register((object) [
            'COD_OR' => '000',
            'VL_OR' => 10,
            'DT_VCTO' => '10022026',
            'COD_REC' => '1449',
            'NUM_PROC' => '',
            'IND_PROC' => '',
            'PROC' => '',
            'TXT_COMPL' => '',
            'MES_REF' => '012026',
        ]);

        $this->assertStringContainsString('|000|10,00|10022026|1449|||||012026|', $block->get());
    }

    public function testBlockThrowsWhenARegisterIsInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CRC');

        (new Block0())->z0100((object) ['CRC' => str_repeat('1', 16)]);
    }

    /**
     * @return string[] erros do elemento que se referem ao campo informado
     */
    private function errorsOf(string $register, string $field, ?string $value): array
    {
        $vigencia = new \ReflectionProperty(Block0::class, 'vigencia');
        $vigencia->setAccessible(true);

        $std = new stdClass();
        $std->{$field} = $value;
        $std->VL_DOC = 1;
        $std->VL_FORN = 1;

        $class = 'NFePHP\\EFD\\Elements\\ICMSIPI\\' . $register;
        $element = @new $class($std, $vigencia->getValue(new Block0()));

        return array_values(preg_grep('/campo: ' . $field . '\b/i', $element->errors));
    }
}

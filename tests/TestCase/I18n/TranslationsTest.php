<?php
declare(strict_types=1);

namespace App\Test\TestCase\I18n;

use Cake\I18n\Parser\PoFileParser;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Guards the Japanese translation file.
 *
 * If someone adds __('New text') and runs `bin/cake i18n extract` but forgets
 * the Japanese translation, this test fails in CI.
 */
#[CoversNothing]
class TranslationsTest extends TestCase
{
    /**
     * @return void
     */
    public function testEveryMessageHasAJapaneseTranslation(): void
    {
        $parser = new PoFileParser();
        $template = $parser->parse(RESOURCES . 'locales' . DS . 'default.pot');
        $japanese = $parser->parse(RESOURCES . 'locales' . DS . 'ja' . DS . 'default.po');

        $missing = [];
        foreach (array_keys($template) as $msgid) {
            if ($msgid === '') {
                continue;
            }
            $translation = $japanese[$msgid]['_context'][''] ?? '';
            if ($translation === '') {
                $missing[] = $msgid;
            }
        }

        $this->assertNotEmpty($template, 'default.pot should not be empty');
        $this->assertSame([], $missing, 'Messages without a Japanese translation');
    }

    /**
     * Placeholders like {0} must survive translation, or values disappear.
     *
     * @return void
     */
    public function testPlaceholdersAreKept(): void
    {
        $japanese = (new PoFileParser())->parse(RESOURCES . 'locales' . DS . 'ja' . DS . 'default.po');

        foreach ($japanese as $msgid => $data) {
            $translation = $data['_context'][''] ?? '';
            preg_match_all('/\{\d+\}|\{\{\w+\}\}/', (string)$msgid, $expected);
            preg_match_all('/\{\d+\}|\{\{\w+\}\}/', (string)$translation, $actual);
            sort($expected[0]);
            sort($actual[0]);
            $this->assertSame($expected[0], $actual[0], "Placeholders differ in: {$msgid}");
        }
    }
}

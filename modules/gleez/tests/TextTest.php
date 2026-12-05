<?php

/**
 * Tests XML escaping in Gleez_Text.
 *
 * @group gleez
 * @group gleez.core
 * @group gleez.core.text
 * @package     Gleez
 * @author      Loong <loong2460@gmail.com>
 * @copyright   (c) 2026 Muffet Lab
 */
class Gleez_TextTest extends Unittest_TestCase
{
    public function provider_xml(): array
    {
        return [
            // Named HTML entities decode to real characters
            ['Hello&nbsp;world', 'Hello' . "\u{00A0}" . 'world'],
            ['a &copy; b', 'a © b'],
            ['a &mdash; b', 'a — b'],

            // Numeric entities decode to real characters
            ['&#169; &#x2014;', '© —'],

            // Predefined XML entities survive unchanged
            ['A &amp; B &lt; C &gt; D &quot;E&quot;', 'A &amp; B &lt; C &gt; D &quot;E&quot;'],

            // Raw XML reserved characters get escaped
            ['<em>x</em> & raw', '&lt;em&gt;x&lt;/em&gt; &amp; raw'],

            // Unknown named entities are escaped, not left as invalid XML
            ['&foo;', '&amp;foo;'],

            // Multibyte UTF-8 text passes through untouched
            ['中文 é', '中文 é'],

            // Empty string
            ['', ''],
        ];
    }

    /**
     * @dataProvider provider_xml
     */
    public function test_xml($text, $expected)
    {
        $this->assertSame($expected, Text::xml($text));
    }

    /**
     * Single quote escaping form differs between PHP versions: 8.1+ outputs &apos;, older versions output &#039;. Both
     * are valid XML, so assert the result is XML-safe in either form.
     */
    public function test_xml_escapes_quotes()
    {
        $result = Text::xml('quote " and \'');

        $this->assertSame(1, preg_match('/^quote &quot; and (?:&apos;|&#039;)$/', $result));
    }

    /**
     * Output must never contain an entity reference that XML does not define, otherwise feed readers fail with "Entity
     * 'xxx' not defined".
     */
    public function test_xml_output_contains_only_predefined_entities()
    {
        $text = Text::xml('First&nbsp;para &copy; 2026 &amp; <em>more</em> &unknown;');

        $this->assertSame(0, preg_match('/&(?!amp;|lt;|gt;|quot;|apos;|#)/', $text));
    }
}

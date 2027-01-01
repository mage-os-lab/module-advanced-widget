<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use InvalidArgumentException;
use Magento\Framework\Data\Wysiwyg\Normalizer;
use Magento\Widget\Helper\Conditions;
use RuntimeException;

/**
 * Turns the rows of a repeatable parameter into a value that fits in a widget directive attribute, and back.
 *
 * The format is the one of Magento's Conditions helper (JSON whose reserved characters are replaced: `{` -> `^[`, `}`
 * -> `^]`, `"` -> backtick, `\` -> `|`). That replacement is not reversible when the text itself contains a backtick,
 * `|`, `^[` or `^]`, so before it every such character inside the JSON strings is written as a JSON unicode escape (a
 * backslash, `u` and the four-digit hex code; also for braces inside strings). The same is done for `%` (Magento's
 * directive parser url-decodes parameters) and for `< > & " '` (so HTML escaping applied to the stored content can't
 * change the value).
 *
 * The slash of every `media/` is written as a unicode escape as well: Magento's media content sync looks for images in
 * saved content with patterns such as `src=".*\/media\/(.*?)"`, which matched an image path inside the rows and read on
 * to the end of the attribute (`There is no such media asset with path "wysiwyg/a.jpg`,`title`:..."` in the log).
 *
 * The result only contains characters that survive the directive unchanged, and it is still read by the unchanged
 * Conditions::decode(): values saved before this change decode as before, and older versions of the module read new
 * values.
 */
class RepeatableValueEncoder
{
    /**
     * Characters that never appear in JSON syntax, only inside strings: escaped everywhere.
     */
    private const STRING_ESCAPED_CHARACTERS = ['`', '|', '^', '%'];

    /**
     * Braces are JSON syntax too: escaped only inside strings.
     */
    private const BRACE_CHARACTERS = ['{', '}'];

    /**
     * Text that Magento's media content patterns read as the start of a media path (`/media/`, `media/` at the start).
     */
    private const MEDIA_PATH = 'media/';

    /**
     * Constructor
     *
     * @param Conditions $conditions
     * @param Normalizer $normalizer
     */
    public function __construct(
        protected Conditions $conditions,
        protected Normalizer $normalizer
    ) {
    }

    /**
     * Encodes the rows for a widget directive attribute.
     *
     * @param array<int|string,mixed> $rows
     * @return string
     * @throws RuntimeException when the rows can't be encoded: saving nothing instead would delete them
     */
    public function encode(array $rows): string
    {
        $json = json_encode(
            $rows,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
        $json = strtr($json, $this->unicodeEscapes(self::STRING_ESCAPED_CHARACTERS));
        // "media/" only occurs inside strings (JSON syntax has no letters outside them except true/false/null)
        $json = str_replace(self::MEDIA_PATH, 'media' . $this->unicodeEscapes(['/'])['/'], $json);
        $braces = $this->unicodeEscapes(self::BRACE_CHARACTERS);
        // possessive: with backtracking a text of 8 KB uses up the stack of the regular expression
        $json = preg_replace_callback(
            '/"(?:[^"\\\\]++|\\\\.)*+"/u',
            static fn (array $match): string => strtr($match[0], $braces),
            $json
        );
        if ($json === null) {
            throw new RuntimeException('The rows could not be encoded: ' . preg_last_error_msg());
        }

        return $this->normalizer->replaceReservedCharacters($json);
    }

    /**
     * Map of ASCII characters to their JSON unicode escapes (backslash, "u", four hex digits).
     *
     * @param string[] $characters
     * @return array<string, string>
     */
    private function unicodeEscapes(array $characters): array
    {
        $map = [];
        foreach ($characters as $character) {
            $map[$character] = '\\' . sprintf('u%04x', ord($character));
        }
        return $map;
    }

    /**
     * Decode
     *
     * Decodes a stored value: an encoded string (this format or the earlier one) or an array (widget instances keep the
     * parameters as arrays). An empty value gives no rows.
     *
     * @param mixed $value
     * @return array<int|string, mixed>
     * @throws InvalidArgumentException when the value can't be decoded (for example text saved by an earlier version
     *                                  that contained a backtick or `|`)
     */
    public function decode(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return [];
        }
        /** @var mixed $rows a value that was never one of rows ("5") can be valid JSON too */
        $rows = $this->conditions->decode($value);
        if (!is_array($rows)) {
            throw new InvalidArgumentException('The value has no rows.');
        }

        return $rows;
    }
}

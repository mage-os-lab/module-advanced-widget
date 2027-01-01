<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use HTMLPurifier;
use HTMLPurifier_Config;
use Magento\Framework\Escaper;

/**
 * Prepares stored widget values for output.
 *
 * A value can reach the block HTML-escaped once or more: the Page Builder "CMS Widget" element escapes text parameters
 * before building the directive, and Page Builder stores the directive as text, which escapes it again. A widget
 * inserted another way (editor "Insert Widget", widget instances) arrives with fewer layers. decode() removes all of
 * them.
 *
 * Limitation: an entity the editor typed on purpose (for example the text `&lt;`) is decoded too.
 */
class FieldValue
{
    /**
     * Upper bound of escaping layers that are removed.
     */
    private const MAX_LAYERS = 5;

    /**
     * @var HTMLPurifier|null
     */
    private ?HTMLPurifier $purifier = null;

    /**
     * The HTML that html() keeps by default (HTMLPurifier "HTML.Allowed")
     */
    private const ALLOWED_HTML = 'p,br,div,span,strong,b,em,i,u,s,sub,sup,small,blockquote,pre,code,'
        . 'h1,h2,h3,h4,h5,h6,ul,ol,li,hr,table,thead,tbody,tfoot,tr,th[colspan|rowspan],td[colspan|rowspan],'
        . 'a[href|title|target|rel],img[src|alt|title|width|height],*[class|style]';

    /**
     * @param Escaper $escaper
     * @param string $allowedHtml HTMLPurifier "HTML.Allowed" list of the HTML that html() keeps
     * @param string[] $allowedSchemes URI schemes allowed in links and images (relative URLs are always allowed)
     */
    public function __construct(
        protected Escaper $escaper,
        protected string $allowedHtml = self::ALLOWED_HTML,
        protected array $allowedSchemes = ['http', 'https', 'mailto', 'tel']
    ) {
    }

    /**
     * The value as the editor entered it: every escaping layer removed. Escape it for the output context.
     *
     * @param mixed $value
     * @return string
     */
    public function decode(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = (string)$value;
        for ($i = 0; $i < self::MAX_LAYERS; $i++) {
            if (!str_contains($value, '&')) {
                break;
            }
            // phpcs:ignore Magento2.Functions.DiscouragedFunction -- decoding the stored escaping layers is the point
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decoded === $value) {
                break;
            }
            $value = $decoded;
        }

        return $value;
    }

    /**
     * Decoded HTML, sanitized against the allow-list (scripts, event handlers and unsafe URLs are removed).
     *
     * `{{media url="..."}}` directives (images inserted into an editor) are turned into URLs on $mediaUrl, because
     * the CMS filter doesn't process directives inside a widget parameter.
     *
     * @param mixed $value
     * @param bool $sanitize false returns the decoded HTML as entered (only for trusted content)
     * @param string|null $mediaUrl media base URL used for `{{media}}` directives; null leaves them as they are
     * @return string
     */
    public function html(mixed $value, bool $sanitize = true, ?string $mediaUrl = null): string
    {
        $html = $this->decode($value);
        if ($mediaUrl !== null) {
            $html = $this->expandMediaDirectives($html, $mediaUrl);
        }
        if (!$sanitize || trim($html) === '') {
            return $html;
        }

        return $this->getPurifier()->purify($html);
    }

    /**
     * Replaces `{{media url="path"}}` with the URL of the file on $mediaUrl.
     *
     * @param string $html decoded HTML
     * @param string $mediaUrl
     * @return string
     */
    public function expandMediaDirectives(string $html, string $mediaUrl): string
    {
        return (string)preg_replace_callback(
            '/\{\{media\s+url\s*=\s*(["\'])(.*?)\1\s*\}\}|\{\{media\s+url\s*=\s*([^\s"\'}]+)\s*\}\}/i',
            static fn (array $match): string => rtrim($mediaUrl, '/') . '/'
                . ltrim(($match[3] ?? '') !== '' ? $match[3] : $match[2], '/'),
            $html
        );
    }

    /**
     * A link for `href`, or an empty string when it has a scheme that isn't allowed (`javascript:`, `data:`)
     *
     * @param string $url decoded
     * @return string
     */
    public function safeUrl(string $url): string
    {
        // browsers ignore control characters ("java\nscript:")
        $url = trim((string)preg_replace('/[\x00-\x1f\x7f]+/', '', $url));
        if (preg_match('/^([^\/?#:]*):/', $url, $match)
            && !in_array(strtolower($match[1]), $this->allowedSchemes, true)
        ) {
            return '';
        }

        return $url;
    }

    /**
     * Decoded plain text, escaped, with line breaks turned into `<br />`.
     *
     * @param mixed $value
     * @return string
     */
    public function textWithBreaks(mixed $value): string
    {
        return nl2br((string)$this->escaper->escapeHtml($this->decode($value)));
    }

    /**
     * HTML Purifier configured for the HTML of wysiwyg fields
     *
     * @return HTMLPurifier
     */
    private function getPurifier(): HTMLPurifier
    {
        if ($this->purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.DefinitionImpl', null);
            $config->set('HTML.Allowed', $this->allowedHtml);
            $config->set('Attr.AllowedFrameTargets', ['_blank', '_self']);
            $config->set('Attr.AllowedRel', ['nofollow', 'noopener', 'noreferrer']);
            $config->set('URI.AllowedSchemes', array_fill_keys($this->allowedSchemes, true));
            $this->purifier = new HTMLPurifier($config);
        }

        return $this->purifier;
    }
}

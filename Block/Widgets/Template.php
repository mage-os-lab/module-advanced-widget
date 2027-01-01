<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Widgets;

class Template extends \Magento\Framework\View\Element\Template implements \Magento\Widget\Block\BlockInterface
{
    /**
     * The tags stripTags() keeps by default
     */
    private const ALLOWED_TAGS = '<div><h1><h2><h3><h4><h5><h6><p><ul><ol><li><img><svg><br><hr><span><strong>'
        . '<em><i><b><s><mark><sup><del>';

    /**
     * CSS classes from expressions and their conditions, separated by spaces
     *
     * @param array<int|string,mixed> $expressions class names, or expressions mapped to their condition
     * @param array<int|string,mixed> $params
     * @return string|null
     */
    public function resolveExpression(array $expressions, array $params): ?string
    {
        $output = [];

        foreach ($expressions as $expression => $condition) {
            if (!$condition) {
                continue;
            }
            if (is_string($expression)) {
                $params['0'] = $condition;
            } else {
                $expression = (string)$condition;
            }
            $expression = $this->evaluateExpression($expression, $params);
            if ($expression !== '') {
                $output[] = $expression;
            }
        }

        return $output ? join(' ', $output) : null;
    }

    /**
     * Parse expression string.
     *
     * @param string $expression
     *
     * @return array{0: string, 1: array<int, array<int, string>>, 2: string[]}
     */
    protected function parseExpression($expression): array
    {
        static $expressions;

        if (isset($expressions[$expression])) {
            return $expressions[$expression];
        }

        $optionals = [];

        // match all optionals
        $output = preg_replace_callback(
            '/\[((?:[^\[\]]+|(?R))*)\]/',
            function ($matches) use (&$optionals) {
                return $this->optionalMark(array_push($optionals, $matches[1]));
            },
            $expression,
        ) ?? '';

        // match all parameters
        preg_match_all(
            '/\{\s*(@?)(!?)(\w+)\s*(?::\s*([^{}]*(?:\{(?-1)\}[^{}]*)*))?\}/',
            $output,
            $parameters,
            PREG_SET_ORDER,
        );

        return $expressions[$expression] = [$output, $parameters, $optionals];
    }

    /**
     * The place of an optional part in an expression, as text that a class name or a value can't contain
     *
     * @param int $number
     * @return string
     */
    private function optionalMark(int $number): string
    {
        return "\0" . $number . "\0";
    }

    /**
     * Evaluate expression string.
     *
     * @param string $expression
     * @param array<int|string,mixed> $params
     *
     * @return string
     */
    protected function evaluateExpression(string $expression, array $params = []): string
    {
        if (!str_contains($expression, '{')) {
            return trim($expression);
        }

        [$output, $parameters, $optionals] = $this->parseExpression($expression);

        foreach ($parameters as $match) {
            [$parameter, $empty, $negate, $name] = $match;

            $regex = isset($match[4]) ? "/^({$match[4]})$/" : '';
            $value = $params[(string)$name] ?? '';
            // a number or `true` is printed as text; a list can't be
            $value = is_scalar($value) || $value instanceof \Stringable ? (string)$value : '';
            $result = $regex
                ? preg_match($regex, $value)
                : $value !== '';

            if ($result xor $negate) {
                $output = str_replace($parameter, $empty ? '' : $value, $output);
            } else {
                return '';
            }
        }

        if ($optionals) {
            $values = [];

            foreach ($optionals as $index => $match) {
                $values[$this->optionalMark($index + 1)] = $this->evaluateExpression($match, $params);
            }

            $output = strtr($output, $values);
        }

        return trim($output);
    }

    // phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod -- the override changes the default allowed tags
    /**
     * The data with only the allowed tags
     *
     * @param string $data
     * @param string|null $allowableTags
     * @param bool $allowHtmlEntities
     * @return string
     */
    public function stripTags(
        $data,
        $allowableTags = self::ALLOWED_TAGS,
        $allowHtmlEntities = false
    ): string {
        return parent::stripTags($data, $allowableTags, $allowHtmlEntities);
    }
    // phpcs:enable Generic.CodeAnalysis.UselessOverridingMethod
}

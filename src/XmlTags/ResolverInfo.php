<?php

namespace Lucinda\STDERR\XmlTags;

use Lucinda\MVC\XmlTags\ResolverInfo as AbstractResolverInfo;
use Lucinda\MVC\XmlReader\Element;
use Lucinda\MVC\Exceptions\XmlReader\Exception;

/**
 * Overrides default ResolverInfo by also covering "content_type" & "charset"
 * XML attributes by default
 */
final class ResolverInfo extends AbstractResolverInfo
{
    /**
     * MIME media type associated with the selected response format
     */
    private string $contentType = "";
    /**
     * Character encoding declared for the selected output format
     */
    private string $characterEncoding = "";

    /**
     * Bootstraps detection process
     *
     * @param Element $element Parsed element whose attributes and children are
     * being processed
     */
    public function __construct(Element $element)
    {
        parent::__construct($element);

        $attributes = $element->getAttributes();
        $this->setContentType($attributes);
        $this->setCharacterEncoding($attributes);
    }

    /**
     * Sets content type
     *
     * @param array<string, string> $attributes XML or markup attributes indexed
     * by attribute name
     * @throws Exception If XML is misconfigured.
     */
    private function setContentType(array $attributes): void
    {
        if (empty($attributes["content_type"])) {
            throw new Exception(
                "Attribute 'content_type' is mandatory for 'resolver' tag"
            );
        }
        $this->contentType = $attributes["content_type"];
    }

    /**
     * Gets content type
     *
     * @return string MIME media type associated with the selected response
     * format
     * @example application/json
     */
    public function getContentType(): string
    {
        return $this->contentType;
    }

    /**
     * Sets character encoding (if present)
     *
     * @param array<string, string> $attributes XML or markup attributes indexed
     * by attribute name
     * @throws Exception If XML is misconfigured.
     */
    private function setCharacterEncoding(array $attributes): void
    {
        $this->characterEncoding = $attributes["charset"] ?? "";
    }

    /**
     * Gets character encoding (charset)
     *
     * @return string Character encoding declared for the selected output format
     */
    public function getCharacterEncoding(): string
    {
        return $this->characterEncoding;
    }
}

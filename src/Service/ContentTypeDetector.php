<?php

namespace Lucinda\STDERR\Service;

use Lucinda\STDERR\XmlTags\ResolverInfo;

/**
 * Detects default response content type based on information in ResolverInfo
 * object
 */
final class ContentTypeDetector
{
    /**
     * MIME media type associated with the selected response format
     */
    private string $contentType;

    /**
     * Bootstraps detection process.
     *
     * @param ResolverInfo $resolverInfo Configured resolver class and output
     * options for the selected format
     */
    public function __construct(ResolverInfo $resolverInfo)
    {
        $this->setContentType($resolverInfo);
    }

    /**
     * Sets default content type
     *
     * @param ResolverInfo $resolverInfo Configured resolver class and output
     * options for the selected format
     */
    private function setContentType(ResolverInfo $resolverInfo): void
    {
        $charset = $resolverInfo->getCharacterEncoding();
        $this->contentType = $resolverInfo->getContentType()
            . ($charset ? "; charset=" . $charset : "");
    }

    /**
     * Gets detected content type
     *
     * @return string MIME media type associated with the selected response
     * format
     */
    public function getContentType(): string
    {
        return $this->contentType;
    }
}

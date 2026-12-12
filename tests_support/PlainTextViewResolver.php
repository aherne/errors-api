<?php

namespace Test\Lucinda\STDERR\Support;

use Lucinda\MVC\Response\View;
use Lucinda\MVC\Response\ViewResolver;

/**
 * Produces text output from the controlled error view
 */
class PlainTextViewResolver implements ViewResolver
{
    /**
     * Resolves the selected input into its output representation
     *
     * @param View $view View data and optional template selected for rendering
     * @return string Resolved resolve produced by this plain text view resolver
     */
    public function resolve(View $view): string
    {
        $contents = file_get_contents($view->getFile());
        if ($contents === false) {
            return "";
        }

        foreach ($view->getData() as $key => $value) {
            $contents = str_replace(
                "{{" . $key . "}}",
                (string) $value,
                $contents
            );
        }

        return $contents;
    }
}

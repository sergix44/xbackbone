<?php

namespace XBB\Features;

class MarkdownRenderLimit
{
    public string $name = 'markdown-render-limit';

    /**
     * Resolve the feature's initial value, in KB.
     */
    public function resolve(mixed $scope): mixed
    {
        return 128;
    }
}

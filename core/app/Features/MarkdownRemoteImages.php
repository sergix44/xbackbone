<?php

namespace XBB\Features;

class MarkdownRemoteImages
{
    public string $name = 'markdown-remote-images';

    /**
     * Resolve the feature's initial value.
     */
    public function resolve(mixed $scope): mixed
    {
        return true;
    }
}

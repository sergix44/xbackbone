<?php

namespace XBB\Events\Resource;

use XBB\Models\Resource;
use XBB\Models\User;

class ResourceContentUpdated
{
    public function __construct(
        public readonly Resource $resource,
        public readonly ?User $causer,
    ) {}
}

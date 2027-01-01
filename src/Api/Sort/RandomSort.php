<?php

namespace Wszdb\PostAlbums\Api\Sort;

use Tobyz\JsonApiServer\Context;
use Tobyz\JsonApiServer\Schema\Sort;

class RandomSort extends Sort
{
    public function apply(object $query, string $direction, Context $context): void
    {
        $seed = crc32(date('Y-m-d'));

        $query->orderByRaw('CASE WHEN items_count > 0 THEN 0 ELSE 1 END')
            ->orderByRaw("((id * {$seed}) % 999983)");
    }
}

<?php

namespace Wszdb\PostAlbums\Api\Endpoint;

use Flarum\Api\Endpoint\Index;
use Wszdb\PostAlbums\Helper\SettingsHelper;

class AlbumIndexEndpoint extends Index
{
    public function defaultExtracts(\Tobyz\JsonApiServer\Context $context): array
    {
        $sort = SettingsHelper::getString('postalbums.default_sort', '-created_at');

        $map = [
            '-created_at' => '-createdAt',
            '-followers' => '-followersCount',
            '-followers_count' => '-followersCount',
            'random' => 'random',
            'created_at' => 'createdAt',
            'followers' => 'followersCount',
            'followers_count' => 'followersCount',
        ];

        $this->defaultSort = $map[$sort] ?? '-createdAt';

        $extracts = parent::defaultExtracts($context);

        // Filters are applied in AlbumResource::scope() from the raw query
        // string, so the generic endpoint filter validation must not reject
        // the legacy filter[...] parameters used by the frontend.
        $extracts['filter'] = [];

        return $extracts;
    }
}

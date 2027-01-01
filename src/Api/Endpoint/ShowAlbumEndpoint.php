<?php

namespace Wszdb\PostAlbums\Api\Endpoint;

use Flarum\Api\Context;
use Flarum\Api\Endpoint\Show;
use Flarum\Foundation\ValidationException;
use Wszdb\PostAlbums\Helper\SettingsHelper;

class ShowAlbumEndpoint extends Show
{
    public function setUp(): void
    {
        parent::setUp();

        $this->action(function (Context $context): ?object {
            $album = $context->model;
            $actor = $context->getActor();

            if ($actor->isGuest() && ! SettingsHelper::getBool('postalbums.guest_access', false)) {
                throw new ValidationException([
                    'message' => '需要登录才能访问专辑',
                ]);
            }

            $page = $context->request->getQueryParams()['page'] ?? [];
            $max = SettingsHelper::getInt('postalbums.items_per_page', 10);
            $limit = max(1, min((int) ($page['limit'] ?? $max), $max));
            $offset = max(0, (int) ($page['offset'] ?? 0));

            $items = $album->items()
                ->with(['post.discussion'])
                ->skip($offset)
                ->take($limit)
                ->get();

            $album->setRelation('items', $items);

            return $album;
        });
    }
}

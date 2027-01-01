<?php

namespace Wszdb\PostAlbums\Api\Endpoint;

use Flarum\Api\Context;
use Flarum\Api\Endpoint\Endpoint;
use Flarum\Foundation\ValidationException;
use Nyholm\Psr7\Response;
use Wszdb\PostAlbums\Model\AlbumFollow;

class UnfollowAlbumEndpoint extends Endpoint
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'unfollow');
    }

    protected function setUp(): void
    {
        $this->route('DELETE', '/{id}/follow')
            ->authenticated()
            ->action(function (Context $context): null {
                $actor = $context->getActor();
                $album = $context->model;

                $follow = AlbumFollow::where('album_id', $album->id)
                    ->where('user_id', $actor->id)
                    ->first();

                if (! $follow) {
                    throw new ValidationException([
                        'message' => '您未关注此专辑',
                    ]);
                }

                $follow->delete();
                $album->decrementFollowersCount();

                return null;
            })
            ->response(function () {
                return new Response(204);
            });
    }
}

<?php

namespace Wszdb\PostAlbums\Api\Endpoint;

use Carbon\Carbon;
use Flarum\Api\Context;
use Flarum\Api\Endpoint\Endpoint;
use Flarum\Foundation\ValidationException;
use Wszdb\PostAlbums\Model\AlbumFollow;

class FollowAlbumEndpoint extends Endpoint
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'follow');
    }

    protected function setUp(): void
    {
        $this->route('POST', '/{id}/follow')
            ->authenticated()
            ->action(function (Context $context): object {
                $actor = $context->getActor();
                $album = $context->model;

                if ($album->items_count == 0) {
                    throw new ValidationException([
                        'message' => '空专辑不能被关注，请等待专辑有收藏内容后再关注',
                    ]);
                }

                $existing = AlbumFollow::where('album_id', $album->id)
                    ->where('user_id', $actor->id)
                    ->first();

                if ($existing) {
                    throw new ValidationException([
                        'message' => '您已经关注了这个专辑',
                    ]);
                }

                $follow = new AlbumFollow();
                $follow->album_id = $album->id;
                $follow->user_id = $actor->id;
                $follow->created_at = Carbon::now();
                $follow->save();

                $album->incrementFollowersCount();

                return $album;
            });
    }
}

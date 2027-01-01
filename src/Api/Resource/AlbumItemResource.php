<?php

namespace Wszdb\PostAlbums\Api\Resource;

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Foundation\ValidationException;
use Tobyz\JsonApiServer\Context as JsonApiContext;
use Wszdb\PostAlbums\Helper\SettingsHelper;
use Wszdb\PostAlbums\Model\AlbumItem;

/**
 * @extends AbstractDatabaseResource<AlbumItem>
 */
class AlbumItemResource extends AbstractDatabaseResource
{
    public function type(): string
    {
        return 'album-items';
    }

    public function model(): string
    {
        return AlbumItem::class;
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Create::make()->authenticated(),
            Endpoint\Update::make()->authenticated(),
            Endpoint\Delete::make()->authenticated(),
        ];
    }

    public function fields(): array
    {
        $titleMax = SettingsHelper::getInt('postalbums.item_title_length', 200);

        return [
            Schema\Relationship\ToOne::make('album')
                ->type('albums')
                ->writable(fn ($item, Context $context): bool => $context->creating())
                ->requiredOnCreate()
                ->includable(),
            Schema\Relationship\ToOne::make('post')
                ->type('posts')
                ->writable(fn ($item, Context $context): bool => $context->creating())
                ->requiredOnCreate()
                ->includable(),
            Schema\Str::make('customTitle')
                ->property('custom_title')
                ->writable()
                ->nullable()
                ->maxLength($titleMax),
            Schema\Str::make('postType')
                ->property('post_type'),
            Schema\Integer::make('albumId')
                ->property('album_id'),
            Schema\Integer::make('postId')
                ->property('post_id'),
            Schema\Str::make('displayTitle')
                ->get(fn (AlbumItem $item): string => $item->getDisplayTitle()),
            Schema\Integer::make('discussionId')
                ->get(fn (AlbumItem $item): ?int => $item->post?->discussion?->id)
                ->nullable(),
            Schema\Integer::make('postNumber')
                ->get(fn (AlbumItem $item): ?int => $item->post?->number)
                ->nullable(),
            Schema\DateTime::make('createdAt')
                ->property('created_at'),
            Schema\DateTime::make('updatedAt')
                ->property('updated_at'),
            Schema\Boolean::make('canEdit')
                ->get(function (AlbumItem $item, Context $context): bool {
                    $actor = $context->getActor();
                    $album = $item->album;

                    return $album !== null && ($actor->id === $album->user_id || $actor->isAdmin());
                }),
            Schema\Boolean::make('canDelete')
                ->get(function (AlbumItem $item, Context $context): bool {
                    $actor = $context->getActor();
                    $album = $item->album;

                    return $album !== null && ($actor->id === $album->user_id || $actor->isAdmin());
                }),
        ];
    }

    public function saving(object $model, JsonApiContext $context): ?object
    {
        $actor = $context->getActor();
        $album = $model->album;

        if (! $album) {
            throw new ValidationException([
                'message' => '专辑不存在',
            ]);
        }

        if ($actor->id !== $album->user_id && ! $actor->isAdmin()) {
            throw new ValidationException([
                'message' => $context->creating() ? '您没有权限向此专辑添加内容' : '您没有权限编辑此收藏项',
            ]);
        }

        if ($context->creating()) {
            $existing = AlbumItem::where('album_id', $album->id)
                ->where('post_id', $model->post_id)
                ->first();

            if ($existing) {
                throw new ValidationException([
                    'message' => '该帖子已经在此专辑中',
                ]);
            }

            $model->user_id = $actor->id;
        }

        if (! $model->post_type && $model->post) {
            $model->post_type = $model->post->number == 1 ? 'discussion' : 'post';
        }

        return $model;
    }

    public function deleting(object $model, JsonApiContext $context): void
    {
        $actor = $context->getActor();
        $album = $model->album;

        if ($album && $actor->id !== $album->user_id && ! $actor->isAdmin()) {
            throw new ValidationException([
                'message' => '您没有权限删除此收藏项',
            ]);
        }
    }

    public function created(object $model, JsonApiContext $context): ?object
    {
        $model->album?->incrementItemsCount();

        return parent::created($model, $context);
    }

    public function deleted(object $model, JsonApiContext $context): void
    {
        $model->album?->decrementItemsCount();

        parent::deleted($model, $context);
    }
}

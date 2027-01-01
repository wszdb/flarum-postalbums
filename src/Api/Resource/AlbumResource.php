<?php

namespace Wszdb\PostAlbums\Api\Resource;

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Flarum\Foundation\ValidationException;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context as JsonApiContext;
use Wszdb\PostAlbums\Api\Endpoint\AlbumIndexEndpoint;
use Wszdb\PostAlbums\Api\Endpoint\FollowAlbumEndpoint;
use Wszdb\PostAlbums\Api\Endpoint\ShowAlbumEndpoint;
use Wszdb\PostAlbums\Api\Endpoint\UnfollowAlbumEndpoint;
use Wszdb\PostAlbums\Api\Sort\RandomSort;
use Wszdb\PostAlbums\Helper\SettingsHelper;
use Wszdb\PostAlbums\Model\Album;

/**
 * @extends AbstractDatabaseResource<Album>
 */
class AlbumResource extends AbstractDatabaseResource
{
    public function __construct(protected SettingsRepositoryInterface $settings)
    {
    }

    public function type(): string
    {
        return 'albums';
    }

    public function model(): string
    {
        return Album::class;
    }

    public function scope(Builder $query, JsonApiContext $context): void
    {
        $actor = $context->getActor();
        $filters = $context->request->getQueryParams()['filter'] ?? [];

        if (! empty($filters['mine'])) {
            $actor->assertRegistered();
            $query->where('user_id', $actor->id);
        }

        if (! empty($filters['following'])) {
            $actor->assertRegistered();
            $query->whereHas('follows', function (Builder $q) use ($actor) {
                $q->where('user_id', $actor->id);
            });
        }

        if ($q = ($filters['q'] ?? null)) {
            $query->where(function (Builder $query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }
    }

    public function endpoints(): array
    {
        return [
            AlbumIndexEndpoint::make()
                ->defaultInclude(['user'])
                ->paginate(20, 100),
            ShowAlbumEndpoint::make()
                ->defaultInclude(['user']),
            Endpoint\Create::make()->authenticated(),
            Endpoint\Update::make()->authenticated(),
            Endpoint\Delete::make()->authenticated(),
            FollowAlbumEndpoint::make(),
            UnfollowAlbumEndpoint::make(),
        ];
    }

    public function fields(): array
    {
        $titleMax = (int) $this->settings->get('postalbums.album_title_length', 100);
        $descriptionMax = (int) $this->settings->get('postalbums.album_description_length', 500);

        return [
            Schema\Str::make('title')
                ->writable()
                ->required()
                ->maxLength($titleMax)
                ->validationMessages([
                    'title.required' => '专辑标题不能为空',
                    'title.max' => '专辑标题长度超出限制',
                ]),
            Schema\Str::make('description')
                ->writable()
                ->nullable()
                ->maxLength($descriptionMax)
                ->validationMessages([
                    'description.max' => '专辑简介长度超出限制',
                ]),
            Schema\Integer::make('followersCount')
                ->property('followers_count'),
            Schema\Integer::make('itemsCount')
                ->property('items_count'),
            Schema\DateTime::make('createdAt')
                ->property('created_at'),
            Schema\DateTime::make('updatedAt')
                ->property('updated_at'),
            Schema\Boolean::make('canEdit')
                ->get(function (Album $album, Context $context): bool {
                    $actor = $context->getActor();

                    return $actor->id === $album->user_id || $actor->isAdmin();
                }),
            Schema\Boolean::make('canDelete')
                ->get(function (Album $album, Context $context): bool {
                    $actor = $context->getActor();

                    return $actor->id === $album->user_id || $actor->isAdmin();
                }),
            Schema\Boolean::make('isFollowed')
                ->get(function (Album $album, Context $context): bool {
                    $actor = $context->getActor();

                    if ($actor->isGuest()) {
                        return false;
                    }

                    return $album->isFollowedBy($actor);
                }),
            Schema\Relationship\ToOne::make('user')
                ->type('users')
                ->includable(),
            Schema\Relationship\ToMany::make('items')
                ->type('album-items')
                ->includable(),
        ];
    }

    public function sorts(): array
    {
        return [
            SortColumn::make('createdAt')->column('created_at'),
            SortColumn::make('followersCount')->column('followers_count'),
            SortColumn::make('itemsCount')->column('items_count'),
            new RandomSort('random'),
        ];
    }

    public function creating(object $model, JsonApiContext $context): ?object
    {
        $actor = $context->getActor();

        $model->user_id = $actor->id;

        $minDiscussions = (int) $this->settings->get('postalbums.min_discussions_to_create', 0);
        if ($minDiscussions > 0) {
            $discussionCount = $actor->discussion_count ?? 0;

            if ($discussionCount < $minDiscussions) {
                throw new ValidationException([
                    'message' => "您需要发布至少 {$minDiscussions} 个主题帖才能创建专辑。当前已发布 {$discussionCount} 个主题帖。",
                ]);
            }
        }

        $maxAlbums = SettingsHelper::getInt('postalbums.max_albums_per_user', 10);
        if (Album::where('user_id', $actor->id)->count() >= $maxAlbums) {
            throw new ValidationException([
                'message' => "您已达到专辑数量上限（{$maxAlbums}个）",
            ]);
        }

        return $model;
    }

    public function saving(object $model, JsonApiContext $context): ?object
    {
        if ($context->updating()) {
            $actor = $context->getActor();

            if ($actor->id !== $model->user_id && ! $actor->isAdmin()) {
                throw new ValidationException([
                    'message' => '您没有权限编辑此专辑',
                ]);
            }
        }

        return $model;
    }

    public function deleting(object $model, JsonApiContext $context): void
    {
        $actor = $context->getActor();

        if ($actor->id !== $model->user_id && ! $actor->isAdmin()) {
            throw new ValidationException([
                'message' => '您没有权限删除此专辑',
            ]);
        }
    }
}

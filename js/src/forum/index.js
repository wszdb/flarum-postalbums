import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import IndexSidebar from 'flarum/forum/components/IndexSidebar';
import LinkButton from 'flarum/common/components/LinkButton';
import Button from 'flarum/common/components/Button';
import CommentPost from 'flarum/forum/components/CommentPost';
import AlbumsPage from './components/AlbumsPage';
import AlbumDetailPage from './components/AlbumDetailPage';
import AddToAlbumModal from './components/AddToAlbumModal';
import RecommendedAlbums from './components/RecommendedAlbums';


app.initializers.add('wszdb/flarum-postalbums', () => {
  // 注册路由
  app.routes.albums = {
    path: '/albums',
    component: AlbumsPage
  };

  app.routes['albums.show'] = {
    path: '/albums/:id',
    component: AlbumDetailPage
  };

  // 在侧边栏添加链接
  extend(IndexSidebar.prototype, 'navItems', function (items) {
    const displayName = app.forum.attribute('postalbums.display_name') || '帖子专辑';
    
    items.add(
      'albums',
      <LinkButton href={app.route('albums')} icon="fas fa-book">
        {displayName}
      </LinkButton>,
      85
    );
  });

  // 在帖子控制栏添加"+专辑"按钮
  extend(CommentPost.prototype, 'actionItems', function (items) {
    const post = this.attrs.post;

    // 只有登录用户才能看到
    if (!app.session.user) {
      return;
    }

    items.add(
      'addToAlbum',
      <Button
        className="Button Button--link"
        onclick={() => {
          app.modal.show(AddToAlbumModal, {
            post: post
          });
        }}
      >
        {app.forum.attribute('postalbums.add_to_album_text') || '+专辑'}
      </Button>,
      -10
    );
  });

  // PostStream is lazy-loaded in Flarum 2; extend by module path so the
  // callbacks are applied once the class has loaded.
  extend('flarum/forum/components/PostStream', 'afterFirstPostItems', function (items) {
    if (!app.forum.attribute('postalbums.show_recommendations')) {
      return;
    }

    if (app.forum.attribute('postalbums.recommendations_position') === 'first_post') {
      items.add('postalbums-recommendations', <RecommendedAlbums key="postalbums-recommendations-first" />);
    }
  });

  extend('flarum/forum/components/PostStream', 'afterPostItems', function (items, post) {
    if (!app.forum.attribute('postalbums.show_recommendations')) {
      return;
    }

    if (app.forum.attribute('postalbums.recommendations_position') !== 'last_post') {
      return;
    }

    const lastPostId = this.discussion?.data?.relationships?.lastPost?.data?.id;

    if (lastPostId && post.id() === lastPostId) {
      items.add('postalbums-recommendations', <RecommendedAlbums key="postalbums-recommendations-last" />);
    }
  });

  extend('flarum/forum/components/PostStream', 'endItems', function (items) {
    if (!app.forum.attribute('postalbums.show_recommendations')) {
      return;
    }

    if (app.forum.attribute('postalbums.recommendations_position') === 'reply_block') {
      items.add('postalbums-recommendations', <RecommendedAlbums key="postalbums-recommendations-reply" />);
    }
  });
});
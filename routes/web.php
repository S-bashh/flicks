<?php
use App\Controllers\Admin\{DashboardController as AdminDashboard, GenreController as AdminGenres, HomepageController as AdminHomepage, ImportController as AdminImport, LinkController as AdminLinks, LogController as AdminLogs, MovieController as AdminMovies, SeasonController as AdminSeasons, SettingsController as AdminSettings, TvShowController as AdminTv, UserController as AdminUsers};
use App\Controllers\Admin\InboxController as AdminInbox;
use App\Controllers\{AccountController, PageController, SeoController, AuthController, CatalogController, GenreController, HomeController, SearchController, WatchlistController};
use App\Middleware\{CsrfMiddleware, RequireAuth, RequirePermission};

/** @var App\Core\Router $router */
$csrf = [CsrfMiddleware::class];
$auth = [RequireAuth::class];
$authPost = [CsrfMiddleware::class, RequireAuth::class];

$router->get('/', [HomeController::class, 'index']);
$router->get('/robots.txt', [SeoController::class, 'robots']);
$router->get('/sitemap.xml', [SeoController::class, 'index']);
$router->get('/sitemap-{part}.xml', [SeoController::class, 'part']);
$router->get('/about', [PageController::class, 'show']);
$router->get('/contact', [PageController::class, 'contact']);
$router->post('/contact', [PageController::class, 'sendContact'], [CsrfMiddleware::class]);
$router->get('/movies', [CatalogController::class, 'movies']);
$router->get('/movies/{slug}', [CatalogController::class, 'movie']);
$router->get('/tv-shows', [CatalogController::class, 'tvShows']);
$router->get('/tv-shows/{slug}', [CatalogController::class, 'tvShow']);
$router->get('/genre/{slug}', [GenreController::class, 'show']);
$router->get('/search', [SearchController::class, 'index']);
$router->get('/search/suggest', [SearchController::class, 'suggest']);
// Authentication
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register'], $csrf);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login'], $csrf);
$router->get('/oauth/{provider}', [AuthController::class, 'oauthStart']);
$router->get('/oauth/google/callback', [AuthController::class, 'googleCallback']);
// Apple's form_post callback uses state validation in AuthController instead of the site's form CSRF token.
$router->post('/oauth/apple/callback', [AuthController::class, 'appleCallback']);
$router->post('/logout', [AuthController::class, 'logout'], $csrf);
$router->get('/verify-email/{token}', [AuthController::class, 'verify']);
$router->post('/resend-verification', [AuthController::class, 'resend'], $csrf);
$router->get('/forgot-password', [AuthController::class, 'forgotForm']);
$router->post('/forgot-password', [AuthController::class, 'forgot'], $csrf);
$router->get('/reset-password/{token}', [AuthController::class, 'resetForm']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset'], $csrf);

// User dashboard
$router->get('/account', [AccountController::class, 'index'], $auth);
$router->get('/account/watchlist', [AccountController::class, 'watchlist'], $auth);
$router->get('/account/recent', [AccountController::class, 'recent'], $auth);
$router->post('/account/history/clear', [AccountController::class, 'clearHistory'], $authPost);
$router->get('/account/settings', [AccountController::class, 'settings'], $auth);
$router->post('/account/settings', [AccountController::class, 'saveSettings'], $authPost);
$router->get('/account/password', [AccountController::class, 'passwordForm'], $auth);
$router->post('/account/password', [AccountController::class, 'changePassword'], $authPost);
$router->get('/account/delete', [AccountController::class, 'deleteForm'], $auth);
$router->post('/account/delete', [AccountController::class, 'delete'], $authPost);
$router->post('/watchlist/toggle', [WatchlistController::class, 'toggle'], $authPost);

// Admin area: every route requires sign-in and a permission; every POST requires a CSRF token.
$perm = static fn (string $p, bool $post = false) => array_merge($post ? [CsrfMiddleware::class] : [], [RequireAuth::class, RequirePermission::class . ':' . $p]);
$router->get('/admin', [AdminDashboard::class, 'index'], $perm('*'));

$router->get('/admin/movies', [AdminMovies::class, 'index'], $perm('content.manage'));
$router->get('/admin/movies/new', [AdminMovies::class, 'create'], $perm('content.manage'));
$router->post('/admin/movies', [AdminMovies::class, 'store'], $perm('content.manage', true));
$router->get('/admin/movies/{id}/edit', [AdminMovies::class, 'edit'], $perm('content.manage'));
$router->post('/admin/movies/{id}', [AdminMovies::class, 'update'], $perm('content.manage', true));
$router->post('/admin/movies/{id}/delete', [AdminMovies::class, 'destroy'], $perm('content.manage', true));

$router->post('/admin/links/{type}/{id}/add', [AdminLinks::class, 'store'], $perm('links.manage', true));
$router->post('/admin/links/{type}/{id}/update', [AdminLinks::class, 'update'], $perm('links.manage', true));
$router->post('/admin/links/{type}/{id}/toggle', [AdminLinks::class, 'toggle'], $perm('links.manage', true));
$router->post('/admin/links/{type}/{id}/delete', [AdminLinks::class, 'destroy'], $perm('links.manage', true));

$router->get('/admin/genres', [AdminGenres::class, 'index'], $perm('content.manage'));
$router->post('/admin/genres', [AdminGenres::class, 'store'], $perm('content.manage', true));
$router->post('/admin/genres/{id}', [AdminGenres::class, 'update'], $perm('content.manage', true));
$router->post('/admin/genres/{id}/delete', [AdminGenres::class, 'destroy'], $perm('content.manage', true));

// TV shows, seasons, episodes
$router->get('/admin/tv-shows', [AdminTv::class, 'index'], $perm('content.manage'));
$router->get('/admin/tv-shows/new', [AdminTv::class, 'create'], $perm('content.manage'));
$router->post('/admin/tv-shows', [AdminTv::class, 'store'], $perm('content.manage', true));
$router->get('/admin/tv-shows/{id}/edit', [AdminTv::class, 'edit'], $perm('content.manage'));
$router->post('/admin/tv-shows/{id}', [AdminTv::class, 'update'], $perm('content.manage', true));
$router->post('/admin/tv-shows/{id}/delete', [AdminTv::class, 'destroy'], $perm('content.manage', true));
$router->post('/admin/tv-shows/{id}/seasons', [AdminSeasons::class, 'storeSeason'], $perm('content.manage', true));
$router->post('/admin/seasons/{id}/update', [AdminSeasons::class, 'updateSeason'], $perm('content.manage', true));
$router->post('/admin/seasons/{id}/delete', [AdminSeasons::class, 'destroySeason'], $perm('content.manage', true));
$router->post('/admin/seasons/{id}/episodes', [AdminSeasons::class, 'storeEpisode'], $perm('content.manage', true));
$router->post('/admin/episodes/{id}/update', [AdminSeasons::class, 'updateEpisode'], $perm('content.manage', true));
$router->post('/admin/episodes/{id}/delete', [AdminSeasons::class, 'destroyEpisode'], $perm('content.manage', true));

// Users and roles
$router->get('/admin/users', [AdminUsers::class, 'index'], $perm('users.manage'));
$router->get('/admin/users/{id}', [AdminUsers::class, 'show'], $perm('users.manage'));
$router->post('/admin/users/{id}/status', [AdminUsers::class, 'status'], $perm('users.manage', true));
$router->post('/admin/users/{id}/force-password', [AdminUsers::class, 'forcePassword'], $perm('users.manage', true));
$router->post('/admin/users/{id}/delete', [AdminUsers::class, 'destroy'], $perm('users.manage', true));
$router->post('/admin/users/{id}/roles', [AdminUsers::class, 'roles'], $perm('roles.assign', true));

// Settings, homepage, logs
$router->get('/admin/settings', [AdminSettings::class, 'index'], $perm('settings.manage'));
$router->post('/admin/settings', [AdminSettings::class, 'save'], $perm('settings.manage', true));
$router->get('/admin/homepage', [AdminHomepage::class, 'index'], $perm('settings.manage'));
$router->post('/admin/homepage/sections', [AdminHomepage::class, 'saveSections'], $perm('settings.manage', true));
$router->post('/admin/homepage/featured', [AdminHomepage::class, 'addFeatured'], $perm('settings.manage', true));
$router->post('/admin/homepage/featured/{id}/update', [AdminHomepage::class, 'updateFeatured'], $perm('settings.manage', true));
$router->post('/admin/homepage/featured/{id}/delete', [AdminHomepage::class, 'deleteFeatured'], $perm('settings.manage', true));
$router->get('/admin/logs', [AdminLogs::class, 'index'], $perm('logs.view'));

// TMDB import: search or browse a TMDB list, then publish selected titles directly
$router->get('/admin/import', [AdminImport::class, 'index'], $perm('metadata.import'));
$router->post('/admin/import/bulk/{type}', [AdminImport::class, 'bulkStore'], $perm('metadata.import', true));
$router->post('/admin/import/{type}/{id}', [AdminImport::class, 'store'], $perm('metadata.import', true));

// Inbox: contact messages and content-removal requests
$router->get('/admin/inbox', [AdminInbox::class, 'index'], $perm('inbox.manage'));
$router->get('/admin/inbox/removal/{id}', [AdminInbox::class, 'removal'], $perm('inbox.manage'));
$router->post('/admin/inbox/removal/{id}', [AdminInbox::class, 'updateRemoval'], $perm('inbox.manage', true));
$router->post('/admin/inbox/messages/{id}/status', [AdminInbox::class, 'messageStatus'], $perm('inbox.manage', true));
$router->post('/admin/inbox/messages/{id}/delete', [AdminInbox::class, 'deleteMessage'], $perm('inbox.manage', true));

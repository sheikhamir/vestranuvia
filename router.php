<?php
/**
 * Router - Handles slug URL routing with MVC architecture
 * Routes clean URLs to their corresponding controllers and actions
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/helpers.php';
require_once __DIR__ . '/app/Core/View.php';
require_once __DIR__ . '/app/Core/Controller.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Core/Router.php';

// Load models first
require_once __DIR__ . '/app/Models/User.php';
require_once __DIR__ . '/app/Models/VolumeSpike.php';
require_once __DIR__ . '/app/Models/VolumeAnomalySignal.php';
require_once __DIR__ . '/app/Models/PriceAlert.php';
require_once __DIR__ . '/app/Models/SignalAnalysis.php';
require_once __DIR__ . '/app/Models/TradingSignal.php';
require_once __DIR__ . '/app/Models/BotPerformance.php';
require_once __DIR__ . '/app/Models/TrajectoryAlert.php';
require_once __DIR__ . '/app/Models/ExchangeIntegration.php';
require_once __DIR__ . '/app/Models/Trade.php';
require_once __DIR__ . '/app/Models/TradeEdit.php';
require_once __DIR__ . '/app/Models/WalletSnapshot.php';
require_once __DIR__ . '/app/Models/IntegrationConfig.php';

// Load services
require_once __DIR__ . '/app/Services/PushBulletService.php';
require_once __DIR__ . '/app/Services/OneSignalService.php';
require_once __DIR__ . '/app/Services/BybitPositionService.php';

// Load controllers
require_once __DIR__ . '/app/Controllers/HomeController.php';
require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/DashboardController.php';
require_once __DIR__ . '/app/Controllers/SpikesController.php';
require_once __DIR__ . '/app/Controllers/SignalsController.php';
require_once __DIR__ . '/app/Controllers/AlertsController.php';
require_once __DIR__ . '/app/Controllers/SettingsController.php';
require_once __DIR__ . '/app/Controllers/IntegrationsController.php';
require_once __DIR__ . '/app/Controllers/PortfolioController.php';
require_once __DIR__ . '/app/Controllers/SubscriptionController.php';
require_once __DIR__ . '/app/Controllers/ApiController.php';
require_once __DIR__ . '/app/Controllers/NotificationApiController.php';
require_once __DIR__ . '/app/Controllers/TradeApiController.php';
require_once __DIR__ . '/app/Controllers/WebSocketAuthController.php';
require_once __DIR__ . '/app/Controllers/TradeOverrideController.php';
require_once __DIR__ . '/app/Controllers/TradesAdminController.php';
require_once __DIR__ . '/app/Controllers/AnalyticsController.php';
require_once __DIR__ . '/app/Controllers/IntegrationConfigController.php';

// Load middleware
require_once __DIR__ . '/app/Middleware/ApiAuthMiddleware.php';

// Create router instance
$router = new App\Core\Router();

// Define routes
$router->any('', 'HomeController', 'index');
$router->get('login', 'AuthController', 'login');
$router->post('login', 'AuthController', 'login');
$router->any('logout', 'AuthController', 'logout');
$router->any('dashboard', 'DashboardController', 'index');
$router->get('api/dashboard/wallet-balance', 'DashboardController', 'walletBalance');
$router->get('api/dashboard/wallet-history', 'DashboardController', 'walletHistory');

// Spikes routes (Volume Spike Monitor)
$router->get('spikes/data', 'SpikesController', 'getData'); // AJAX data endpoint
$router->any('spikes', 'SpikesController', 'index');
$router->any('spikes/{pair}', 'SpikesController', 'show');

// Portfolio routes
$router->get('portfolio/data', 'PortfolioController', 'getData'); // AJAX data endpoint
$router->any('portfolio', 'PortfolioController', 'index');
$router->get('portfolio/trade/{id}', 'PortfolioController', 'show');
$router->post('api/portfolio/trade/update', 'PortfolioController', 'updateTradeField'); // Edit trade field API

// Signals routes
$router->get('signals/data', 'SignalsController', 'getData'); // AJAX data endpoint
$router->any('signals', 'SignalsController', 'index');
$router->any('signals/performance', 'SignalsController', 'performance');
$router->any('signals/{pair}', 'SignalsController', 'show');
// Signal analysis API
$router->post('api/signals/analyze/start/{id}', 'SignalsController', 'startAnalysis');
$router->get('api/signals/analyze/status/{id}', 'SignalsController', 'analysisStatus');
$router->post('api/signals/analyze/save-settings/{id}', 'SignalsController', 'saveAnalysisSettings');

// Alerts routes
$router->get('alerts/data', 'AlertsController', 'getData'); // AJAX data endpoint
$router->any('alerts', 'AlertsController', 'index');
$router->get('alerts/create', 'AlertsController', 'create');
$router->post('alerts/store', 'AlertsController', 'store');
$router->get('alerts/edit', 'AlertsController', 'edit');
$router->post('alerts/update', 'AlertsController', 'update');
$router->post('alerts/toggle', 'AlertsController', 'toggle');
$router->post('alerts/delete', 'AlertsController', 'delete');

// Settings routes
$router->any('settings', 'SettingsController', 'index');
$router->post('settings/profile', 'SettingsController', 'updateProfile');
$router->post('settings/password', 'SettingsController', 'updatePassword');
$router->post('settings/pushbullet', 'SettingsController', 'updatePushBullet');
$router->post('settings/pushbullet/test', 'SettingsController', 'testPushBullet');
$router->post('settings/pushbullet/toggle', 'SettingsController', 'togglePushBullet');

// Subscription routes
$router->any('subscription', 'SubscriptionController', 'index');

// Exchange integration routes
$router->any('integrations', 'IntegrationsController', 'index');
$router->get('integrations/exchange/(\d+)', 'IntegrationsController', 'configPage');
$router->post('integrations/exchange/add', 'IntegrationsController', 'addExchange');
$router->post('integrations/exchange/update', 'IntegrationsController', 'updateExchange');
$router->post('integrations/exchange/delete', 'IntegrationsController', 'deleteExchange');
$router->post('integrations/exchange/test', 'IntegrationsController', 'testExchange');
$router->post('integrations/exchange/toggle', 'IntegrationsController', 'toggleExchange');
$router->any('integrations/exchange/config', 'IntegrationsController', 'config');

// API routes for OneSignal
$router->post('api/save-onesignal-player', 'ApiController', 'saveOneSignalPlayer');
$router->post('api/remove-onesignal-player', 'ApiController', 'removeOneSignalPlayer');
$router->post('api/test-notification', 'ApiController', 'testNotification');
$router->get('api/notification-status', 'ApiController', 'notificationStatus');
$router->post('api/toggle-notifications', 'ApiController', 'toggleNotifications');

// Secure Notification Broadcast API (requires API token)
$router->post('api/v1/broadcast', 'NotificationApiController', 'broadcast');
$router->get('api/v1/notification/{id}', 'NotificationApiController', 'status');
$router->get('api/v1/subscribers/stats', 'NotificationApiController', 'stats');

// Trade API routes
$router->any('api/trades/sync-positions', 'TradeApiController', 'syncPositions');
$router->get('api/trades/active', 'TradeApiController', 'getActiveTrades');

// WebSocket authentication
$router->get('api/websocket/auth', 'WebSocketAuthController', 'getCredentials');

// Analytics routes
$router->get('analytics/data', 'AnalyticsController', 'getData'); // AJAX data endpoint
$router->any('analytics', 'AnalyticsController', 'index');

// Trade Override (hidden admin page)
$router->any('trade-override', 'TradeOverrideController', 'index');
$router->get('trade-override/data', 'TradeOverrideController', 'getData');
$router->post('trade-override/reset', 'TradeOverrideController', 'reset');
$router->post('trade-override/reset-all', 'TradeOverrideController', 'resetAll');

// Trades Admin (admin-only section)
$router->any('trades-admin/closed', 'TradesAdminController', 'closedIndex');
$router->get('trades-admin/closed/data', 'TradesAdminController', 'closedData');
$router->get('trades-admin/get', 'TradesAdminController', 'getById');
$router->post('trades-admin/update', 'TradesAdminController', 'updateTrade');
$router->any('trades-admin/exchanges', 'TradesAdminController', 'exchangesIndex');
$router->get('trades-admin/exchanges/balance', 'TradesAdminController', 'exchangeBalance');

// Admin: Integration Config CRUD
$router->any('admin/integration-config', 'IntegrationConfigController', 'index');
$router->post('admin/integration-config/store', 'IntegrationConfigController', 'store');
$router->post('admin/integration-config/update', 'IntegrationConfigController', 'update');
$router->post('admin/integration-config/delete', 'IntegrationConfigController', 'destroy');

// Get the route from URL
$route = $_GET['route'] ?? '';

// Dispatch the request
$router->dispatch($route);


<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Trade;

/**
 * AnalyticsController
 * Serves the Analytics page and its AJAX data endpoint.
 */
class AnalyticsController extends Controller {

    /**
     * Render the Analytics page with default data (last 12 months, grouped by month).
     */
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }

        $groupBy = 'month';
        $to      = date('Y-m-d');
        $from    = date('Y-m-d', strtotime('-12 months'));

        $this->view('analytics/index', [
            'title'   => 'Analytics',
            'groupBy' => $groupBy,
            'from'    => $from,
            'to'      => $to,
        ]);
    }

    /**
     * AJAX data endpoint.
     * Accepts: GET ?group=day|week|month&from=Y-m-d&to=Y-m-d
     */
    public function getData() {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        $userId  = (int)$_SESSION['user_id'];
        $allowed = ['day', 'week', 'month', '1hour', '2hour', '4hour', '6hour'];
        $groupBy = in_array($_GET['group'] ?? '', $allowed) ? $_GET['group'] : 'month';
        $from    = !empty($_GET['from']) ? $_GET['from'] : null;
        $to      = !empty($_GET['to'])   ? $_GET['to']   : null;

        $tradeModel = new Trade();
        $data = $tradeModel->getAnalyticsData($userId, $groupBy, $from, $to);

        echo json_encode($data);
    }
}

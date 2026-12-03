<?php
namespace GameserverApp\Composers;

use Illuminate\View\View;
use GameserverApp\Api\Client;

class PanelsTop5Referrers
{
    /**
     * @var Client
     */
    private $api;

    public function __construct()
    {
        $this->api = app(Client::class);
    }

    public function compose(View $view)
    {
        try {
            $data = $this->api->userStats('top-referrers');
        } catch (\Exception $e) {
            $data = collect([]);
        }

        $view->with([
            'users' => $data
        ]);
    }
}

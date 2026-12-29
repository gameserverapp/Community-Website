<?php namespace App\Http\Controllers;


use Bugsnag;
use GameserverApp\Helpers\SiteHelper;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use Illuminate\Http\Request;
use GameserverApp\Api\Client;

class ShopController extends Controller
{
    /**
     * @var Client
     */
    private $client;

    /**
     * TokenController constructor.
     *
     * @param Client $client
     */
    public function __construct(Client $client)
    {

        $this->client = $client;
    }

    public function index(Request $request)
    {
        if(! SiteHelper::featureEnabled('shop')) {
            return view('pages.v3.shop.disabled');
        }

        $this->validate($request, [
            'cluster' => 'nullable|uuid',
            'gameserver' => 'nullable|integer',
            'filter' => [
                'nullable',
                'string',
                'regex:/^[a-z0-9_+\-& ]+$/i'
            ],
            'search' => [
                'nullable',
                'string',
                'regex:/^[a-z0-9_+\-& ]+$/i'
            ],
            'page' => 'nullable|integer',
        ]);

        $packs = [];

        try {
            $packs = $this->client->shopItems(route('shop.index'), []);
        } catch (ClientException $e) {

            if($e->getCode() == 422) {
                $error = json_decode($e->getResponse()->getBody()->getContents());
                return redirectBackWithAlert($error->message, 'danger');
            }

            if($e->getCode() == 403) {
                return redirectBackWithAlert('Illegal action.', 'danger');
            }

            Bugsnag::notifyException($e);
        }

        $clusters = false;
        $gameservers = false;
        $filters = false;

        if(isset($packs->clusters)) {
            $clusters = $packs->clusters;
        }

        if(isset($packs->gameservers)) {
            $gameservers = $packs->gameservers;
        }

        if(isset($packs->filters)) {
            $filters = $packs->filters;
        }

        if($request->has('status') == 'success') {
            session()->flash('alert', [
                'status'  => 'success',
                'message' => 'Thank you for your order! Your orders is being processed.',
                'stay'    => true
            ]);
        }

        return view('pages.v3.shop.index', [
            'packs' => $packs,
            'clusters' => $clusters,
            'gameservers' => $gameservers,
            'filters' => $filters
        ]);
    }

    public function show(Request $request, $id)
    {
        if(! SiteHelper::featureEnabled('shop')) {
            return view('pages.v3.shop.disabled');
        }

        try {
            $pack = $this->client->shopItem($id);
        } catch (ConnectException $e) {
            abort(500);
        }

        if($pack->isCollection()) {

            $filters = [];

            if($pack->hasChildren()) {

                foreach ($pack->children() as $child) {

                    if(!$child->hasLabel()) {
                        $filters[-1] = 'No label';
                    } else {
                        $label = $child->label(false);

                        if(is_array($label)) {
                            foreach($label as $l) {
                                $filters[$l] = $l;
                            }
                        } elseif(!empty($label)) {
                            $filters[$label] = $label;
                        }
                    }
                }

                ksort($filters);
            }

            return view('pages.v3.shop.show-collection', [
                'package' => $pack,
                'filters' => $filters
            ]);
        }

        return view('pages.v3.shop.show-single', [
            'package' => $pack
        ]);
    }

    public function orders()
    {
        return redirect(route('user.order-history', auth()->user()->id));
    }

    public function purchase(Request $request, $id)
    {
        try {
            $response = $this->client->purchaseShopItem(
                $id,
                $request->input('character_id', null),
                $request->input('gameserver_id', null)
            );
        } catch (ClientException | ServerException $exception) {
            return Client::exceptionToAlert($exception);
        }

        session()->flash('alert', [
            'status'  => 'success',
            'message' => $response->data,
            'stay'    => true
        ]);

        return redirect()->back();
    }
}
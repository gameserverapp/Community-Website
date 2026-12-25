<?php

namespace GameserverApp\Api;

use App\GameserverApp\Transformers\ReviewTransformer;
use App\Http\Controllers\SupporterTierController;
use GameserverApp\Models\Character;
use GameserverApp\Transformers\CalendarTransformer;
use GameserverApp\Transformers\DeliveryTransformer;
use GameserverApp\Transformers\SaleTransformer;
use GameserverApp\Transformers\SubscriptionTransformer;
use GameserverApp\Transformers\SupportTierTransformer;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use GameserverApp\Models\Model;
use GameserverApp\Models\Group;
use GameserverApp\Models\User;
use GameserverApp\Transformers\CharacterTransformer;
use GameserverApp\Transformers\MessageTransformer;
use GameserverApp\Transformers\NewsTransformer;
use GameserverApp\Transformers\OrderTransformer;
use GameserverApp\Transformers\PageTransformer;
use GameserverApp\Transformers\ServerTransformer;
use GameserverApp\Transformers\ShopTransformer;
use GameserverApp\Transformers\TokenTransformer;
use GameserverApp\Transformers\TransactionTransformer;
use GameserverApp\Transformers\GroupTransformer;
use GameserverApp\Transformers\UserTransformer;
use Illuminate\Support\Facades\Cache;

class Client
{

    private static $domain = null;

    public function me()
    {
        return UserTransformer::transform(
            $this->api()->authRequest(
                'get',
                'user/me',
                OauthApi::requestOriginInfo()
            )
        );
    }

    public function referrals()
    {
        return $this->api()->authRequest('get', 'user/me/referrals');
    }

    public function claimReferral($initiatorId)
    {
        $response = $this->api()->authRequest('post', 'user/me/referrals/claim', [
            'form_params' => [
                'initiator_id' => $initiatorId
            ]
        ]);

        $this->api()->clearCache('get', 'user/me/referrals', [], true);

        if ($response instanceof \Psr\Http\Message\ResponseInterface) {
            return json_decode($response->getBody());
        }

        return $response;
    }

    public function submitForm($formId, array $formContent)
    {
        return $this->api()->authRequest('post', 'form/' . $formId, [
            'form_params' => $formContent
        ]);
    }

    public function submitReport($content)
    {
        return $this->api()->authRequest('post', 'report', [
            'form_params' => $content
        ]);
    }

    public function allServers($status = false)
    {
        $args = [];

        if ($status) {
            $args['query']['status'] = true;
        }

        return ServerTransformer::transformMultiple(
            $this->api()->guestRequest('get', 'servers', $args)
        );
    }

    public function server($id)
    {
        $server = $this->api()->guestRequest('get', 'server/' . $id, [], 1);

        if (! isset($server->id)) {
            return false;
        }

        return ServerTransformer::transform($server);
    }

    public function serverClaimVote($id)
    {
        return $this->api()->authRequest('post', 'server/' . $id . '/claim-vote');
    }

    public function recentReviews()
    {
        return ReviewTransformer::transformMultiple(
            $this->api()->guestRequest('get', 'reviews/carousel')
        );
    }

    public function reviewSummary()
    {
        return $this->api()->guestRequest('get', 'reviews/summary');
    }

    public function characters($sub = false)
    {
        if ($sub) {
            $characters = $this->api()->guestRequest('get', 'characters/' . $sub);
        } else {
            $characters = $this->api()->guestRequest('get', 'characters');
        }

        if (isset($characters->total_online)) {
            $totalOnline = $characters->total_online;

            unset($characters->total_online);

            return (object)[
                'characters'  => CharacterTransformer::transformMultiple($characters),
                'totalOnline' => $totalOnline
            ];
        }

        return CharacterTransformer::transformMultiple($characters);
    }

    public function character($id)
    {
        $data = $this->api()->guestRequest('get', 'character/' . $id);

        return CharacterTransformer::transform($data);
    }

    public function userStats($type)
    {
        $data = $this->api()->guestRequest('get', 'user/general-stats/' . $type);

        return UserTransformer::transformMultiple($data);
    }

    public function saleStats($type)
    {
        $data = $this->api()->guestRequest('get', 'sale/stats/' . $type);

        return SaleTransformer::transformMultiple($data);
    }

    public function monthlyTarget()
    {
        return $this->api()->guestRequest('get', 'sale/stats/monthly-target');
    }

    public function saveCharacterAbout(Character $character, $about, $file = false)
    {
        $this->clearCache('get', 'character/' . $character->id, []);

        if ($file) {
            return $this->api()->authRequest('post', 'character/' . $character->id . '/about', [
                'multipart' => [
                    [
                        'name'     => 'about',
                        'contents' => $about
                    ],
                    [
                        'name'     => 'file',
                        'contents' => fopen($file, 'r'),
                        'filename' => $file->getClientOriginalName() . '.' . $file->getExtension()
                    ]
                ]
            ]);
        } else {
            return $this->api()->authRequest('post', 'character/' . $character->id . '/about', [
                'form_params' => [
                    'about' => $about
                ]
            ]);
        }
    }

    public function group($id, $with = [])
    {
        $query = '';

        if (count($with)) {
            $queryWith = $with;
            unset($queryWith['auth']);

            $query = '?' . http_build_query($queryWith);
        }

        if (isset($with['auth']) and $with['auth']) {
            $data = $this->api()->authRequest('get', 'group/' . $id . $query);
        } else {
            $data = $this->api()->guestRequest('get', 'group/' . $id . $query);
        }

        return GroupTransformer::transform($data);
    }

    public function user($id)
    {
        $data = $this->api()->guestRequest(
            'get',
            'user/' . $id,
            OauthApi::requestOriginInfo()
        );

        return UserTransformer::transform($data);
    }

//    public function userActivity($id, $page = 1)
//    {
//        $isMe = (auth()->check() and auth()->user()->id == $id);
//
//        $data = $this->api()->guestRequest(
//            'get',
//            'user/' . $id . '/activity?page=' . $page,
//            [],
//            !$isMe
//        );
//
//        $user = $data->user;
//        unset($data->user);
//
//        $data->items = PostTransformer::transformMultiple($data->items);
//
//        return [
//            'user'     => UserTransformer::transform($user),
//            'activity' => $this->paginatedResponse($data)
//        ];
//    }

    public function updateUser($data)
    {
        return $this->api()->authRequest('post', 'user/me/settings', [
            'form_params' => $data
        ]);
    }

    public function groupLog($id, $route, $page = 1)
    {
        $response = $this->api()->authRequest('get', 'group/' . $id . '/log?page=' . $page, [], 2);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        return $this->paginatedResponse($response, $route);
    }

    public function messages($box, $route)
    {
        $response = $this->api()->authRequest('get', 'messages/' . $box . '?page=' . request('page', 1), [], false);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = MessageTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function message($id)
    {
        return MessageTransformer::transform($this->api()->authRequest('get', 'message/' . $id));
    }

    public function page($id, $args = false)
    {
        if(auth()->check()) {
            $data = $this->api()->authRequest('get', 'page/' . $id, [
                'query' => $args
            ]);
        } else {
            $data = $this->api()->guestRequest('get', 'page/' . $id, [
                'query' => $args
            ]);
        }
        
        $content = json_encode($data->content);

        if(stripos($content, '"type":"shop_page"') !== false) {
            self::clearCache('get', 'page/' . $id, [
                'query' => $args
            ]);
        }

        return PageTransformer::transform($data);
    }

    public function news($id)
    {
        return NewsTransformer::transform($this->api()->guestRequest('get', 'news/' . $id, [], 2));
    }

    public function calendarFeed($start, $end)
    {
        return $this->api()->guestRequest('get', 'calendar-feed?start=' . $start . '&end=' . $end, [], 2);
    }

    public function calendar($id)
    {
        return CalendarTransformer::transform($this->api()->authRequest('get', 'calendar/' . $id, [], 2));
    }

    public function participateCalendarEvent($id)
    {
        $this->clearCache('get', 'calendar/' . $id);

        return $this->api()->authRequest('post', 'calendar/' . $id . '/participate');
    }

    public function relatedNews($id)
    {
        return NewsTransformer::transformMultiple(
            $this->api()->guestRequest('get', 'news/' . $id . '/related', [], 2)
        );
    }

    public function relatedCalendarEvents($id)
    {
        return CalendarTransformer::transformMultiple(
            $this->api()->guestRequest('get', 'calendar/' . $id . '/related', [], 2)
        );
    }

    public function allNews($route, $args = [])
    {
        $response = $this->api()->guestRequest('get', 'news?' . http_build_query($args), [], 2);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = NewsTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function latestNews()
    {
        $response = $this->api()->guestRequest('get', 'news/latest', [], 2);

        if (isset($response->data) and ! count($response->data)) {
            return [];
        }

        return NewsTransformer::transformMultiple($response);
    }

    public function token($id)
    {
        return TokenTransformer::transform($this->api()->guestRequest('get', 'token/' . $id));
    }

    public function supporterTier($id)
    {
        $options = [];

        if (
            request()->has('coupon') and
            strlen(request('coupon')) < 15
        ) {
            $options['query']['coupon'] = request('coupon');
        }

        return SupportTierTransformer::transform(
            $this->api()->authRequest('get', 'supporter-tier/' . $id, $options, false)
        );
    }

    public function allSupporterTiers($route, $page = 1)
    {
        $options = [];

        if (
            request()->has('coupon') and
            strlen(request('coupon')) < 15
        ) {
            $options['query']['coupon'] = request('coupon');
        }

        $response = $this->api()->authRequest('get', 'supporter-tier?page=' . $page, $options, false);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = SupportTierTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function allUserTransactions($route)
    {
        $response = $this->api()->authRequest('get', 'user/me/transactions?page=' . request()->get('page', null), [],
            false);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = TransactionTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function allUserSubscriptions($route)
    {
        $response = $this->api()->authRequest(
            'get',
            'user/me/subscriptions?page=' . request()->get('page', null),
            [],
            false
        );

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = SubscriptionTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function changeSubscriptionCharacter($uuid, $characterId)
    {
        return $this->api()->authRequest('post', 'user/me/subscriptions/' . $uuid . '/change_character', [
            'form_params' => [
                'character_id' => $characterId
            ]
        ]);
    }

    public function changeSubscriptionGameserver($uuid, $gameserverId)
    {
        return $this->api()->authRequest('post', 'user/me/subscriptions/' . $uuid . '/change_gameserver', [
            'form_params' => [
                'gameserver_id' => $gameserverId
            ]
        ]);
    }

    public function cancelSubscription($uuid)
    {
        return $this->api()->authRequest('post', 'user/me/subscriptions/' . $uuid . '/cancel');
    }

    public function shopItems($route, $query = [])
    {
        $query = array_merge($query, [
            'page'       => request()->get('page', null),
            'cluster'    => request()->get('cluster', null),
            'gameserver' => request()->get('gameserver', null),
            'filter'     => request()->get('filter', null),
            'search'     => request()->get('search', null),
        ]);

        $response = $this->api()->authRequest('get', 'shop', [
            'query' => $query
        ], false);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                12,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = ShopTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function shopItem($id)
    {
        $options = [];

        if (
            request()->has('quantity') and
            is_numeric(request('quantity'))
        ) {
            $options['query']['quantity'] = request('quantity');
        }

        $data = $this->api()->authRequest('get', 'shop/' . $id, $options, false);

        return ShopTransformer::transform($data);
    }

    public function purchaseShopItem($id, $characterId, $gameserverId)
    {
        $this->api()->clearCache('get', 'shop/' . $id, [], true);
        $this->api()->clearCache('get', 'shop', [], true);

        $params = [
            'character_id'  => $characterId,
            'gameserver_id' => $gameserverId
        ];

        if (
            request()->has('quantity') and
            is_numeric(request('quantity'))
        ) {
            $params['quantity'] = request('quantity', 1);
        }

        return $this->api()->authRequest('post', 'shop/' . $id . '/purchase', [
            'form_params' => $params
        ]);
    }

    public function shopOrders($route)
    {
        $response = $this->api()->authRequest('get', 'user/me/orders?page=' . request()->get('page', null));

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = OrderTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function deliveries($route)
    {
        $response = $this->api()->authRequest('get', 'user/me/deliveries?page=' . request()->get('page', null), [],
            false);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = DeliveryTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function invoices($route)
    {
        $response = $this->api()->authRequest('get', 'user/me/invoices?page=' . request()->get('page', null), [],
            false);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => $route
                ]
            );
        }

        $response->items = SaleTransformer::transformMultiple($response->items);

        return $this->paginatedResponse($response, $route);
    }

    public function downloadInvoice($invoiceId)
    {
        $data = $this->api()->authRequest('post', 'user/me/invoices/' . $invoiceId . '/download');

        if (isset($data->invoice)) {
            $data->invoice = SaleTransformer::transform($data->invoice);
        }

        return $data;
    }

    public function modList($value)
    {
        return $this->api()->authRequest('get', 'servers/mod-list/' . $value);
    }

    public function sendMessage($receiverId, $subject, $content)
    {
        return $this->api()->authRequest('post', 'message/send/' . $receiverId, [
            'form_params' => [
                'subject' => $subject,
                'content' => $content
            ]
        ]);
    }

    public function sendTokens($uuid, $amount, $message)
    {
        $this->api()->clearCache('get', 'user/me/transactions', [], true);
        $this->api()->clearCache(
            'get',
            'user/me',
            OauthApi::requestOriginInfo(),
            true
        );

        return $this->api()->authRequest('post', 'user/' . $uuid . '/send_tokens', [
            'form_params' => [
                'amount'  => $amount,
                'message' => $message
            ]
        ]);
    }

    public function saveGroupSettings(Group $group, $data)
    {
        $this->clearCache('get', 'group/' . $group->id, []);
        $this->clearCache('get', 'group/' . $group->id . '?settings=1', []);

        return $this->api()->authRequest('post', 'group/' . $group->id . '/settings', [
            'form_params' => $data
        ]);
    }

    public function uploadGroupVisuals(Group $group, $type, UploadedFile $file)
    {
        $this->clearCache('get', 'group/' . $group->id, []);
        $this->clearCache('get', 'group/' . $group->id . '?settings=1', []);

        return $this->api()->authRequest('post', 'group/' . $group->id . '/upload/' . $type, [
            'multipart' => [
                [
                    'name'     => 'file',
                    'contents' => fopen($file, 'r'),
                    'filename' => $file->getClientOriginalName() . '.' . $file->getExtension()
                ]
            ]
        ]);
    }

    public function saveGroupDiscordChannel(Group $group, $data)
    {
        return $this->api()->authRequest('post', 'group/' . $group->id . '/discord', [
            'form_params' => $data
        ]);
    }

    public function disconnectGroupDiscordChannel(Group $group)
    {
        return $this->api()->authRequest('post', 'group/' . $group->id . '/discord/disconnect');
    }

    public function clearCache($method, $route, $options = [])
    {
        $this->api()->clearCache($method, $route, $options, true);
        $this->api()->clearCache($method, $route, $options);

        $this->api()->clearCache($method, $route, [
            'query' => $options
        ], true);

        $this->api()->clearCache($method, $route, [
            'query' => $options
        ]);
    }

    public function clearAllCacheForSite()
    {
        $this->api()->clearAllCache();
    }

    public function myContacts()
    {
        return UserTransformer::transformMultiple(
            $this->api()->authRequest('get', 'messages/contacts')
        );
    }

    public function connectSubUser($code)
    {
        return $this->api()->authRequest('post', 'user/me/sub_users/connect', [
            'form_params' => [
                'code' => $code
            ]
        ]);
    }

    public function disconnectSubUser($uuid)
    {
        return $this->api()->authRequest('post', 'user/me/sub_users/disconnect/' . $uuid);
    }

    public function issueReverseConnectCode($accountId)
    {
        return $this->api()->authRequest('post', 'user/me/sub_users/connect-reverse', [
            'form_params' => [
                'service_id' => $accountId
            ]
        ]);
    }

    public function kickUser()
    {
        return $this->api()->authRequest('post', 'user/me/kick');
    }

    public function confirmEmail($code)
    {
        return $this->api()->authRequest('post', 'user/me/confirm_email', [
            'form_params' => [
                'code' => $code
            ]
        ]);
    }

    public function resendConfirmEmail()
    {
        return $this->api()->authRequest('post', 'user/me/confirm_email/resend');
    }

    public function acceptRules($accessGroupId)
    {
        return $this->api()->authRequest('post', 'user/me/accept_rules/' . $accessGroupId);
    }

    public function spotlight($type = false)
    {
        switch ($type) {
            case 'group':
                return GroupTransformer::transformMultiple(
                    $this->api()->guestRequest('get', 'groups/spotlight')
                );

            case 'character':
                return CharacterTransformer::transformMultiple(
                    $this->api()->guestRequest('get', 'characters/spotlight')
                );

            default:
                throw new \Exception('Unknown type');
        }
    }

    public function stats($model, $type, $id = false)
    {
        if ($model === 'tribe') {
            $model = 'group';
        }

        $allowedModels = ['domain', 'cluster', 'server', 'character', 'group'];

        if (! in_array($model, $allowedModels, true)) {
            throw new \InvalidArgumentException('Invalid stats model');
        }

        if (! is_string($type) || ! preg_match('/^[a-z0-9-]+$/', $type)) {
            throw new \InvalidArgumentException('Invalid stats type');
        }

        if ($id !== false && $id !== null && $id !== '') {
            if (! is_scalar($id) || ! preg_match('/^[a-zA-Z0-9-]+$/', (string) $id)) {
                throw new \InvalidArgumentException('Invalid stats id');
            }

            $url = $model . '/' . rawurlencode((string) $id) . '/stats/' . rawurlencode($type);
        } else {
            $url = $model . '/stats/' . rawurlencode($type);
        }

        $stat = $this->api()->guestRequest('get', $url);

        return graphColorTweak($stat);
    }

    public static function domain($key = false, $default = null)
    {
        try {
            $settings = self::getDomainSettings();

            if ($key) {
                if (isset($settings->{$key})) {
                    return $settings->{$key};
                }

                return $default;
            }

            return $settings;
        } catch (\Exception $e) {

            if($key !== false) {
                return $default;
            }

            abort(424);

            return [];
        }
    }

    private static function getDomainSettings()
    {
        $key = 'domain-settings';

        return Cache::store('array')
                    ->rememberForever($key, function () {
                        return app(OAuthApi::class)->guestRequest(
                            'get',
                            'domain/settings',
                            [
                                'query' => [
                                    'url' => base64_encode(request()->getHost())
                                ]
                            ],
                            10);
                    });
    }

    public static function verifyDomain($code)
    {
        return app(OAuthApi::class)->guestRequest('post', 'domain/verify', [
            'form_params' => [
                'code' => $code
            ]
        ]);
    }

    public function search(array $options)
    {
        $response = $this->api()->guestRequest('get', 'search', [
            'query' => $options
        ]);

        if (! isset($response->items)) {
            return new LengthAwarePaginator(
                [],
                0,
                8,
                0,
                [
                    'path' => route('inspector.index')
                ]
            );
        }

        if (
            isset($options['search_type']) and
            $options['search_type'] == 'tribe'
        ) {
            $items = GroupTransformer::transformMultiple($response->items);
        } else {
            $items = CharacterTransformer::transformMultiple($response->items);
        }

        $response->items = $items;

        return $this->paginatedResponse($response, route('inspector.index'));
    }

    public static function exceptionToAlert(\Throwable $exception)
    {
        try {
            $error = json_decode($exception->getResponse()->getBody());

            if (
                isset($error->message) and
                isset($error->errors)
            ) {
                return redirect()->back()
                                 ->withErrors($error->errors)
                                 ->withInput();
            } elseif (
                isset($error->message) and
                ! isset($error->errors)
            ) {
                return redirect()->back()
                                 ->withErrors($error->message)
                                 ->withInput();
            }
        } catch (\Exception $e) {}

        return redirectBackWithAlert('Something went wrong. Please try again or contact the admin.', 'danger')->withInput();
    }

    private function api()
    {
        return app(OAuthApi::class);
    }

    private function paginatedResponse($response, $path = null)
    {
        $class = new LengthAwarePaginator(
            $response->items,
            $response->total,
            $response->per_page,
            $response->current_page,
            [
                'path' => $path
            ]
        );

        if (isset($response->clusters)) {
            $class->clusters = $response->clusters;
        }

        if (isset($response->gameservers)) {
            $class->gameservers = $response->gameservers;
        }

        if (isset($response->filters)) {
            $class->filters = $response->filters;
        }

        return $class;
    }
}
<?php
use GameserverApp\Helpers\SiteHelper;
?>

<header>
    <div class="row display-table">
        <div class="col-md-12 table-cell">

            <div class="row display-table">
                <div class="col-sm-4 col-lg-3 logo table-cell text-center">
                    <img src="{{$user->avatar()}}">
                </div>
                <div class="col-sm-8 col-lg-9 title table-cell">
                    <h1 class="main-title">{!! $user->showName() !!}</h1>

                    <div class="meta">
                        <div class="founded">
                            Joined {{$user->date('created_at')->format('F Y')}}
                        </div>

                        @if( $user->hoursPlayed() > 0.5 )
                            <span class="divider">|</span>

                            <div class="hours-played">
                                Played <strong>{{$user->hoursPlayed()}} hours</strong>
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>

    </div>

    <?php

    $menu = [];

    if(SiteHelper::featureEnabled('user_page')) {
        $menu = [
            [
                'title' => 'Activity',
                'route' => route('user.activity', $user->id)
            ]
        ];
    }

    if ($user->hasCharacters()) {
        $characters = $user->characters->map(function ($char) {
            $name = '<span class="char_pic" style="background-image:url(' . e($char->image()) . ')"></span>' . $char->showName();

            if ($char->hasServer()) {
                $name .= $char->server->displayLabel();
            }

            return [
                'title' => $name,
                'route' => route('character.show', $char->id)
            ];
        });

        if(SiteHelper::featureEnabled('character_page')) {
            $menu[] = [
                'title'    => 'Characters',
                'dropdown' => $characters
            ];
        }

        $groups = $user->characters->filter(function($character) {
            return $character->hasGroup();
        })->flatMap(function ($char) {
            return $char->groups;
        })->unique(function($item) {
            return $item->id;
        })->map(function($item) {
            return [
                'title' => e($item->name) . ' ' . $item->displayServerClusterLabel(),
                'route' => route('group.show', $item->id)
            ];
        });


        if(
            SiteHelper::featureEnabled('tribe_page') and
            $groups->count()
            ) {
            $menu[] = [
                'title'    => 'Groups',
                'dropdown' => $groups
            ];
        }
    }

    $right = [];

    if (
        auth()->check() and
        !in_array($user->id, auth()->user()->allUserIds()) and
        SiteHelper::featureEnabled('referrals')
    ) {
        try {
            $referrals = app(\GameserverApp\Api\Client::class)->referrals();
        } catch (\Throwable $e) {
            $referrals = null;
        }

        if (
            isset($referrals) and
            is_null($referrals->referred_by ?? null)
        ) {
            if (!empty($referrals->can_be_referred)) {
                $right[] = [
                    'title' => translate('this_player_referred_me', 'This player referred me'),
                    'route' => route('user.referrals.claim'),
                    'post'  => [
                        'initiator_id' => $user->id
                    ]
                ];
            } else {
                $right[] = [
                    'title'    => translate('this_player_referred_me', 'This player referred me'),
                    'route'    => '#',
                    'disabled' => true,
                    'tooltip'  => $referrals->ineligible_reason ?? null
                ];
            }
        }
    }

    if (
        ! auth()->check() or
        (
            auth()->user()->canSendTokens() and
            !in_array($user->id, auth()->user()->allUserIds())
        )
    ) {
        $right[] = [
            'title' => 'Send tokens',
            'route' => route('token.send', $user->id)
        ];
    }

    if (
        ! auth()->check() or
        (
            auth()->user()->canSendMessage() and
            !in_array($user->id, auth()->user()->allUserIds())
        )
    ) {
        $right[] = [
            'title' => 'Send message',
            'route' => route('message.create', $user->id)
        ];
    }

    if (
        auth()->check() and
        in_array($user->id, auth()->user()->allUserIds())
    ) {

        if (SiteHelper::featureEnabled('messages')) {

            $right[] = [
                'title'    => 'Messages <span class="badge">' . auth()->user()->unreadMessagesCount() . '</span>',
                'route'    => [
                    route('message.inbox'),
                    route('message.outbox'),
                    '/user/me/message*'
                ],
                'dropdown' => [
                    [
                        'title' => 'Inbox <span class="badge">' . auth()->user()->unreadMessagesCount() . '</span>',
                        'route' => route('message.inbox')
                    ],
                    [
                        'title' => 'Outbox',
                        'route' => route('message.outbox')
                    ]
                ]
            ];
        }

        if (SiteHelper::featureEnabled('tokens')) {

            $dropdown = [
                [
                    'title' => 'Transactions',
                    'route' => route('token.index')
                ]
            ];

            if (SiteHelper::featureEnabled('supporter_tiers')) {
                $dropdown[] = [
                    'title' => 'Get tokens',
                    'route' => GameserverApp\Helpers\RouteHelper::token()
                ];
            }

            $right[] = [
                'title'    => 'Tokens <span class="badge">' . auth()->user()->tokenBalance() . '</span>',
                'route'    => route('token.index'),
                'dropdown' => $dropdown
            ];
        }

        if (SiteHelper::featureEnabled('shop')) {

            $right[] = [
                'title' => 'Deliveries',
                'route' => route('user.deliveries')
            ];
        }

        if (SiteHelper::featureEnabled('referrals')) {
            $right[] = [
                'title' => 'Referrals',
                'route' => route('user.referrals')
            ];
        }

        if(SiteHelper::featureEnabled('supporter_tiers')) {
            $right[] = [
                'title' => 'Subscriptions',
                'route' => route('subscription.index')
            ];

            $right[] = [
                'title' => 'Invoices',
                'route' => route('user.invoices')
            ];
        }

        $right[] = [
            'title' => 'Settings',
            'route' => route('user.settings')
        ];
    }
    ?>

    @include('partials.v3.custom-nav', [
        'menu' => $menu,
        'right' => $right
    ])

</header>
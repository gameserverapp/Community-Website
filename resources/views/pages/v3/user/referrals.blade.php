@extends('layouts.v3.default', [
    'page' => [
        'title' => translate('referrals', 'Referrals'),
        'description' => 'Your referrals',
        'class' => 'user-single',
        'attributes' => ''
    ],
])

@section('page_content')
    @include('pages.v3.user._header')

    <div class="row">
        <div class="col-md-10 center-block">

            @if(!empty($error))
                <div class="alert alert-danger">
                    {{$error}}
                </div>
            @endif

            <?php
            $statusLabel = function ($status) {
                switch ($status) {
                    case 'pending':
                        return '<span class="label label-warning">Pending</span>';
                    case 'active':
                        return '<span class="label label-primary">Active</span>';
                    case 'completed':
                        return '<span class="label label-success">Completed</span>';
                    case 'rejected':
                        return '<span class="label label-danger">Rejected</span>';
                    default:
                        return '<span class="label label-default">' . e(ucfirst((string) $status)) . '</span>';
                }
            };

            $referredBy = $referrals->referred_by ?? null;
            $referredPlayers = $referrals->referred_players ?? [];
            ?>

            @if(!empty($referredBy))
                <?php
                $initiator = $referredBy->initiator ?? $referredBy;
                $initiatorId = $initiator->id ?? null;
                $initiatorName = $initiator->name ?? 'Unknown';
                $referredByStatus = $referredBy->status ?? null;
                ?>
                @component('partials.v3.frame', ['class' => 'no-padding'])
                    <table class="table">
                        <thead>
                        <tr>
                            <th>Referred by</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Activated</th>
                            <th>Completed</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>
                                @if(!empty($initiatorId))
                                    <a href="{{route('user.show', $initiatorId)}}">{{$initiatorName}}</a>
                                @else
                                    {{$initiatorName}}
                                @endif
                            </td>
                            <td>
                                @if(!empty($referredByStatus))
                                    {!! $statusLabel($referredByStatus) !!}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                {{!empty($referredBy->created_at) ? \Carbon\Carbon::parse($referredBy->created_at)->format('d F Y H:i') : '-'}}
                            </td>
                            <td>
                                {{!empty($referredBy->activated_at) ? \Carbon\Carbon::parse($referredBy->activated_at)->format('d F Y H:i') : '-'}}
                            </td>
                            <td>
                                {{!empty($referredBy->completed_at) ? \Carbon\Carbon::parse($referredBy->completed_at)->format('d F Y H:i') : '-'}}
                            </td>
                        </tr>
                        </tbody>
                    </table>
                @endcomponent
                <br>
            @endif

            @component('partials.v3.frame', ['class' => 'no-padding'])
                <table class="table">
                    <thead>
                    <tr>
                        <th>Player</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Activated</th>
                        <th>Completed</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($referredPlayers as $referral)
                        <?php
                        $player = $referral->referred ?? $referral;
                        $playerId = $player->id ?? null;
                        $playerName = $player->name ?? 'Unknown';
                        $status = $referral->status ?? '';
                        ?>
                        <tr>
                            <td>
                                @if(!empty($playerId))
                                    <a href="{{route('user.show', $playerId)}}">{{$playerName}}</a>
                                @else
                                    {{$playerName}}
                                @endif
                            </td>
                            <td>
                                {!! $statusLabel($status) !!}
                            </td>
                            <td>
                                {{!empty($referral->created_at) ? \Carbon\Carbon::parse($referral->created_at)->format('d F Y H:i') : '-'}}
                            </td>
                            <td>
                                {{!empty($referral->activated_at) ? \Carbon\Carbon::parse($referral->activated_at)->format('d F Y H:i') : '-'}}
                            </td>
                            <td>
                                {{!empty($referral->completed_at) ? \Carbon\Carbon::parse($referral->completed_at)->format('d F Y H:i') : '-'}}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><em>No referrals yet.</em></td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            @endcomponent

        </div>
    </div>

@endsection

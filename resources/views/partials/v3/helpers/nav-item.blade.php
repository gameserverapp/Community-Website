@isset($item['dropdown'])

    <?php
    $active = false;

    if(isset($item['route'])) {

        if(is_array($item['route'])) {

            $active = false;

            foreach($item['route'] as $route) {
                $active = GameserverApp\Helpers\RouteHelper::isCurrentUrl($route);

                if($active) {
                    break;
                }
            }
        } else {
            $active = GameserverApp\Helpers\RouteHelper::isCurrentUrl($item['route']);
        }
    }
    ?>

    <li class="dropdown {{ $active ? 'active' : '' }}">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">{!! $item['title'] !!} <span class="caret"></span></a>
        <ul class="dropdown-menu">

            @forelse($item['dropdown'] as $subItem)
                @isset($subItem['type'])
                    @if($subItem['type'] == 'separator')
                        <li role="separator" class="divider"></li>
                    @endif
                @else
                    @if(!empty($subItem['disabled']))
                        <li class="disabled" @if(!empty($subItem['tooltip'])) title="{{ $subItem['tooltip'] }}" @endif>
                            <a href="javascript:void(0);" onclick="return false;" tabindex="-1" aria-disabled="true">{!! $subItem['title'] !!}</a>
                        </li>
                    @elseif(isset($subItem['post']) && is_array($subItem['post']))
                        <?php
                        $formId = 'nav-post-' . md5($subItem['route'] . serialize($subItem['post']));
                        ?>
                        <li>
                            <a href="{{ $subItem['route'] }}" onclick="event.preventDefault(); if (this.dataset.submitting) { return; } this.dataset.submitting = '1'; this.parentElement.classList.add('disabled'); document.getElementById('{{ $formId }}').submit();">{!! $subItem['title'] !!}</a>
                            <form id="{{ $formId }}" action="{{ $subItem['route'] }}" method="POST" style="display: none;">
                                {{ csrf_field() }}
                                @foreach($subItem['post'] as $key => $value)
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endforeach
                            </form>
                        </li>
                    @else
                        <?php
                        $subActive = GameserverApp\Helpers\RouteHelper::isCurrentUrl($subItem['route']);
                        ?>
                        <li class="{{ $subActive ? 'active' : '' }}">
                            <a href="{{$subItem['route']}}">{!! $subItem['title'] !!}</a>
                        </li>
                    @endif
                @endisset
            @empty

            @endforelse
        </ul>
    </li>
@else
    @if(!empty($item['disabled']))
        <li class="disabled" @if(!empty($item['tooltip'])) title="{{ $item['tooltip'] }}" @endif>
            <a href="javascript:void(0);" onclick="return false;" tabindex="-1" aria-disabled="true">{!! $item['title'] !!}</a>
        </li>
    @elseif(isset($item['post']) && is_array($item['post']))
        <?php
        $formId = 'nav-post-' . md5($item['route'] . serialize($item['post']));
        ?>
        <li>
            <a href="{{ $item['route'] }}" onclick="event.preventDefault(); if (this.dataset.submitting) { return; } this.dataset.submitting = '1'; this.parentElement.classList.add('disabled'); document.getElementById('{{ $formId }}').submit();">{!! $item['title'] !!}</a>
            <form id="{{ $formId }}" action="{{ $item['route'] }}" method="POST" style="display: none;">
                {{ csrf_field() }}
                @foreach($item['post'] as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
            </form>
        </li>
    @else
        <?php
        $active = GameserverApp\Helpers\RouteHelper::isCurrentUrl($item['route']);
        ?>

        <li class="{{ $active ? 'active' : '' }}">
            <a href="{{$item['route']}}">{!! $item['title'] !!}@if($active)<span class="sr-only">(current)</span>@endif</a>
        </li>
    @endif
@endisset

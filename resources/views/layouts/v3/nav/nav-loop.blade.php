<?php

use GameserverApp\Helpers\SiteHelper;

?>

@foreach(SiteHelper::customMenuItems() as $item)
    <?php $itemUrl = safe_url($item->url); ?>
    <li class="@if(isset($item->children) and is_array($item->children) and count($item->children)) has_child @endif">
        <a href="{{ $itemUrl }}" @if($item->new_window) target="_blank" rel="noopener noreferrer"
           @endif class="{{ '/' . request()->path() == $itemUrl ? 'active' : '' }}">
            {{$item->title}}
        </a>

        @if(
            isset($item->children) and
            is_array($item->children) and
            count($item->children)
        )
            <ul class="submenu dropdown-menu">
                @foreach($item->children as $child)
                    <?php $childUrl = safe_url($child->url); ?>
                    <li class="@if(isset($child->children) and is_array($child->children) and count($child->children)) has_child @endif">
                        <a href="{{ $childUrl }}" @if($child->new_window) target="_blank" rel="noopener noreferrer"
                           @endif class="{{ '/' . request()->path() == $childUrl ? 'active' : '' }}">
                            {{$child->title}}
                        </a>

                        @if(
                            isset($child->children) and
                            is_array($child->children) and
                            count($child->children)
                        )
                            <ul class="submenu dropdown-menu">
                                @foreach($child->children as $grandchild)
                                    <?php $grandchildUrl = safe_url($grandchild->url); ?>
                                    <li>
                                        <a href="{{ $grandchildUrl }}" @if($grandchild->new_window) target="_blank" rel="noopener noreferrer"
                                           @endif class="{{ '/' . request()->path() == $grandchildUrl ? 'active' : '' }}">
                                            {{$grandchild->title}}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </li>
@endforeach
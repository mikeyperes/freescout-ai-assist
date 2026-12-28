{{-- panel menu presentation. --}}
<li class="dropdown-submenu hc-ui {{ request()->is('hexaweb/ai*') ? 'active' : '' }}">
    <a href="{{ url('/hexaweb/ai/settings') }}"><i class="glyphicon glyphicon-flash"></i> AI Assist</a>
    <ul class="dropdown-menu">
        @foreach($items as $part => $label)
            <li class="{{ request()->is('hexaweb/ai/'.$part.'*') ? 'active' : '' }}">
                <a href="{{ url('/hexaweb/ai/'.$part) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>
</li>

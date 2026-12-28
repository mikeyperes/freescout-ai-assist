{{-- logs balances presentation. --}}
@foreach($balances as $id => $item)
  <a href="{{ $item['url'] }}" style="color:var(--hc-link);font-size:11px;margin-right:8px" title="{{ $item['date'] }}">
    {{ $item['label'] }} {{ $item['amount'] !== '' ? '$'.$item['amount'].' avail' : 'Balance' }}
  </a>
@endforeach

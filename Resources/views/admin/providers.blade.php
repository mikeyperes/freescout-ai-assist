{{-- admin providers presentation. --}}
<section id="providers" class="panel panel-default">
    <div class="panel-heading">Providers</div>
    <div class="panel-body">
        @foreach($integrated as $id => $provider)
          <fieldset>
            <legend>{{ $provider['label'] }} · {{ $provider['model'] }}</legend>
            <label>Maximum tokens
              <input class="form-control" type="number" min="1" required name="{{ $id }}_limit" value="{{ $provider['limit'] }}">
            </label>
            <label>System prompt</label>
            <textarea class="form-control" name="{{ $id }}_system">{{ $provider['system'] }}</textarea>
          </fieldset>
        @endforeach
        @if($balances)
          @include('hexawebaiassist::logs.balances')
          @foreach($balances as $id => $credit)
            @if(!empty($credit['granted']))
              <p>{{ $credit['label'] }} credits granted ${{ $credit['granted'] }} · Used ${{ $credit['used'] }} · {{ $credit['date'] }}</p>
            @endif
            @if($credit['manual'])
              <label>{{ $credit['label'] }} balance (USD)
                <input type="number" step="0.01" min="0" name="{{ $credit['manual'] }}" value="{{ $credit['amount'] }}">
              </label>
            @endif
            @if(!$credit['refresh'])
              @foreach($credit['links'] as $label => $url)
                <a href="{{ $url }}">{{ $label }}</a>
              @endforeach
            @endif
          @endforeach
        @endif
    </div>
</section>

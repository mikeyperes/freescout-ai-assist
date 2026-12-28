{{-- admin providers presentation. --}}
<section id="providers" class="panel panel-default">
    <div class="panel-heading">Providers</div>
    <div class="panel-body">
        @foreach($providers as $id => $provider)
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
          @if(!empty($balances['gpt']['granted']))
            <p>GPT credits granted ${{ $balances['gpt']['granted'] }} · Used ${{ $balances['gpt']['used'] }} · {{ $balances['gpt']['date'] }}</p>
          @endif
          @if(isset($balances['claude']))
            <label>Claude balance (USD)
              <input type="number" step="0.01" min="0" name="manual_balance" value="{{ $balances['claude']['amount'] }}">
            </label>
            <a href="https://console.anthropic.com/settings/billing">Claude billing</a>
          @endif
        @endif
    </div>
</section>

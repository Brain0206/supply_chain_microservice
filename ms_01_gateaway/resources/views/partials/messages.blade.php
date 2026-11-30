@if ($notice) <p class="msg ok" role="status">{{ $notice }}</p> @endif
@if ($failure) <p class="msg bad" role="alert">{{ $failure }}</p> @endif
@if ($errors->any())
    <div class="msg bad" role="alert">@foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach</div>
@endif

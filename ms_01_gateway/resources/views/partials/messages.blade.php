{{-- Validation errors stay next to the form; other notifications are toasts (Page::rendering). --}}
@if ($errors->any())
    <div class="alert alert-error alert-soft" role="alert"><div>@foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach</div></div>
@endif

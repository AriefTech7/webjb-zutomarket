@foreach($accounts as $account)
    @include('catalog.account-card', ['account' => $account, 'actions' => true])
@endforeach

@extends('liteback.layout')
@section('page_title', 'Backup & Update')
@section('content')
<div class="container-fluid">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
    <div class="card"><div class="card-body">
        <h4>Backup <small class="text-muted">Recommended before updates</small></h4>
        <p>Create a core-code ZIP with a database export. Vendor, legacy games, Cedar assets, uploads and environment secrets are excluded. Keep your environment file and uploads separately. Backup and restoration are your responsibility.</p>
        <form method="POST" action="{{ route('liteback.maintenance.backup') }}">@csrf<button class="btn btn-outline-primary" type="submit">Create backup</button></form>
        @foreach($backups as $backup)<div class="mt-2"><a href="{{ route('liteback.maintenance.backup.download', basename($backup)) }}">Download {{ basename($backup) }}</a> <small>{{ number_format(filesize($backup)/1048576, 1) }} MB</small></div>@endforeach
    </div></div>
    <p>Core version <strong>{{ $version }}</strong>. <a href="https://github.com/promexdotme/laravel-social-gaming/releases">Core releases</a></p>
</div>
@endsection

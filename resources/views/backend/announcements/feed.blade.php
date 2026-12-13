@extends('backend.layouts.master')

@section('pageTitle') Notice Board @endsection

@section('pageContent')
<section class="content-header">
    <h1>School Notice Board</h1>
</section>
<section class="content">
    @forelse($announcements as $ann)
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $ann->title }}</h3>
                <span class="label label-info pull-right">{{ $ann->published_at ? $ann->published_at->format('Y-m-d') : '' }}</span>
            </div>
            <div class="box-body">
                <p style="white-space: pre-line;">{{ $ann->body }}</p>
            </div>
        </div>
    @empty
        <div class="callout callout-info">No active school announcements at this time.</div>
    @endforelse
    <div class="text-right">{{ $announcements->links() }}</div>
</section>
@endsection

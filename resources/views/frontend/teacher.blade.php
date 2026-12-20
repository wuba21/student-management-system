@extends('frontend.layouts.master')
@section('pageTitle') @lang('site.menu_teachers') @endsection

@section('pageBreadCrumb')
	<!-- page title -->
	<div class="page-title">
		<div class="grid-row">
			<h1>@lang('site.menu_teachers')</h1>
			<nav class="bread-crumb">
				<a href="{{URL::route('home')}}">@lang('site.menu_home')</a>
				<i class="fa fa-long-arrow-right"></i>
				<a href="#">@lang('site.menu_teachers')</a>
			</nav>
		</div>
	</div>
	<!-- / page title -->
@endsection

@section('pageContent')
	<!-- content -->
	<div class="page-content">
		<main>
			<div class="container">
				<section class="clear-fix">
					<h2>@lang('site.meet_teacher')</h2>
					<div class="grid-col-row">
						@php $counter = 0; @endphp
						@forelse($profiles as $profile)

							@php
								++$counter;
                                if($counter>6) {
                                    $counter = 1;
                                }

							@endphp
							<div class="grid-col grid-col-6 @if($loop->iteration > 2) margin-top-20 @endif">
								<div class="item-instructor bg-color-{{$counter}}">
									<span class="instructor-avatar">
										<img src="@if($profile->image){{asset('storage/teacher_profile/'.$profile->image)}} @else {{ asset('images/avatar.jpg')}} @endif" alt="{{$profile->name}}">
									</span>
									<div class="info-box">
										<h3>{{$profile->name}}</h3>
										<span class="instructor-profession">{{$profile->designation}}</span>
										<div class="divider"></div>
										<p>{{$profile->description}}</p>
										<div class="social-link">
											@if(!empty($profile->facebook))
											<a target="_blank" rel="noopener noreferrer" href="{{$profile->facebook}}" class="fa fa-facebook"></a>
											@endif
											@if(!empty($profile->instagram))
											<a target="_blank" rel="noopener noreferrer" href="{{$profile->instagram}}" class="fa fa-instagram"></a>
											@endif
											@if(!empty($profile->twitter))
											<a target="_blank" rel="noopener noreferrer" href="{{$profile->twitter}}" class="fa fa-twitter"></a>
											@endif
										</div>
									</div>
								</div>
							</div>
						@empty
							<div class="grid-col grid-col-12">
								<div class="info-boxes warning-message">
									<p>@lang('site.empty_content')</p>
								</div>
							</div>
						@endforelse
					</div>

				</section>
				@if($profiles->hasPages())
				<!-- pagination -->
				<div class="page-pagination clear-fix">

					<a title="prev"  @if($profiles->previousPageUrl()) href="{{$profiles->previousPageUrl()}}" @else href="javascript:void(0)"  class="disabled" @endif>
						<i class="fa fa-angle-double-left"></i>
					</a>
					<a href="javascript:void(0)" class="active">
						{{AppHelper::translateNumber($profiles->currentPage())}}
					</a>
					<a title="next" @if($profiles->nextPageUrl()) href="{{$profiles->nextPageUrl()}}" @else href="javascript:void(0)"  class="disabled" @endif>
						<i class="fa fa-angle-double-right"></i>
					</a>


				</div>
				<!-- / pagination -->
				@endif
			</div>
		</main>
	</div>
	<!-- / content -->

@endsection

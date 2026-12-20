<header>
	<!-- header top panel -->
	<div class="page-header-top">
		<div class="grid-row clear-fix">
			<address>
				<a href="tel:{{$siteInfo['phone']}}" class="phone-number">
					<i class="fa fa-phone"></i>{{$siteInfo['phone']}}</a>
				<a href="mailto:{{$siteInfo['email']}}" class="email hidden-xs">
					<i class="fa fa-envelope-o"></i>
					<span class="">{{$siteInfo['email']}}</span>
				</a>
			</address>
			<div class="header-top-panel">
				<a title="@lang('site.portal_login')" href="{{route('login')}}" class="fa fa-sign-in login-icon"></a>
				@php
					$hasSocialLinks = !empty($siteInfo['facebook']) || !empty($siteInfo['instagram']) || !empty($siteInfo['twitter']) || !empty($siteInfo['youtube']);
				@endphp
				@if($hasSocialLinks)
				<div title="social links" id="top_social_links_wrapper">
					<div class="share-toggle-button">
						<i class="share-icon fa fa-share-alt"></i>
					</div>
					<div class="cws_social_links">
						@if(!empty($siteInfo['facebook']))
						<a target="_blank" rel="noopener noreferrer" href="{{$siteInfo['facebook']}}" class="cws_social_link" title="Facebook">
							<i class="share-icon fa fa-facebook"></i>
						</a>
						@endif
						@if(!empty($siteInfo['instagram']))
						<a target="_blank" rel="noopener noreferrer" href="{{$siteInfo['instagram']}}" class="cws_social_link" title="Instagram">
							<i class="share-icon fa fa-instagram" style="transform: matrix(0, 0, 0, 0, 0, 0);"></i>
						</a>
						@endif
						@if(!empty($siteInfo['twitter']))
						<a target="_blank" rel="noopener noreferrer" href="{{$siteInfo['twitter']}}" class="cws_social_link" title="Twitter">
							<i class="share-icon fa fa-twitter"></i>
						</a>
						@endif
						@if(!empty($siteInfo['youtube']))
						<a target="_blank" rel="noopener noreferrer" href="{{$siteInfo['youtube']}}" class="cws_social_link" title="Youtube">
							<i class="share-icon fa fa-youtube"></i>
						</a>
						@endif
					</div>

				</div>
				@endif
				<div title="language" id="top_lang_links_wrapper">
					<div class="lang-toggle-button">
						<i class="fa fa-language"></i>
					</div>

					<div class="cws_lang_links">
						<a href="{{route('setLocale','am')}}" class="cws_lang_link" title="አማርኛ">
							<span class="lang-icon">አማ</span>
						</a>
						<a href="{{route('setLocale','en')}}" class="cws_lang_link" title="English">
							<span class="lang-icon">EN</span>
						</a>
					</div>
				</div>


			</div>
		</div>
	</div>
	<!-- / header top panel -->
	<!-- sticky menu -->
	<div class="sticky-wrapper">
		<div class="sticky-menu">
			<div class="grid-row clear-fix">
				<!-- logo -->
				<a href="{{URL::route('home')}}" class="logo">

					<img src="{{ $siteInfo['logo_url'] ?? (!empty($siteInfo['logo']) ? asset('storage/site/'.$siteInfo['logo']) : asset('frontend/img/logo.png')) }}" alt="{{$siteInfo['name']}}">
					<h1>{{$siteInfo['name']}}</h1>
				</a>
				<!-- / logo -->
				<nav class="main-nav">
					<ul class="clear-fix">
						<li>
							<a href="{{URL::route('home')}}" >@lang('site.menu_home')</a>
						</li>
						<li>
							<a href="{{URL::route('site.class_profile')}}"> @lang('site.menu_class') </a>
						</li>
						<li>
							<a href="{{URL::route('site.teacher_profile')}}" >@lang('site.menu_teachers')</a>
						</li>
						<li>
							<a href="{{URL::route('site.event')}}">@lang('site.menu_events')</a>

						</li>
						<li>
							<a href="{{URL::route('site.gallery_view')}}" >@lang('site.menu_gallery')</a>
						</li>
						<li>
							<a href="{{route('report.marksheet_pub')}}">@lang('site.menu_result')</a>
						</li>
						<li>
							<a href="{{URL::route('site.contact_us_view')}}">@lang('site.menu_contact_us')</a>
						</li>
						<li>
							<a href="{{route('login')}}">@lang('site.portal_login')</a>
						</li>
					</ul>
				</nav>
			</div>
		</div>
	</div>
	<!-- sticky menu -->
	<!-- BEGIN Bread Crumb-->
	@yield('pageBreadCrumb')
	<!-- End Bread Crumb-->
</header>
    
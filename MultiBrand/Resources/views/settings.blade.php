@extends('layouts.app')

@section('title_full', __('Brand & Domain').' - '.$mailbox->name)

@section('body_attrs')@parent data-mailbox_id="{{ $mailbox->id }}"@endsection

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('mailboxes/sidebar_menu')
@endsection

@section('content')
    <div class="section-heading">
        {{ __('Brand & Domain') }}
    </div>

    @php
        $s = $settings;
        $old = old('settings', []);
        $val = function ($key) use ($s, $old) { return array_key_exists($key, $old) ? $old[$key] : $s[$key]; };
        $domain = $val('domain') !== '' ? $val('domain') : '';
    @endphp

    <div class="col-xs-12">
        @if ($errors->has('settings'))
            <div class="alert alert-danger margin-top">{{ $errors->first('settings') }}</div>
        @endif

        <p class="text-help margin-top">
            {{ __('Give the customer-facing pages of this mailbox (End-User Portal and Knowledge Base) their own domain and look. Agent pages are not changed.') }}
        </p>

        <form class="form-horizontal margin-top margin-bottom" method="POST" action="" enctype="multipart/form-data" autocomplete="off">
            {{ csrf_field() }}

            <h3 class="subheader">{{ __('Domain') }}</h3>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Custom domain') }}</label>
                <div class="col-sm-6">
                    <input type="text" class="form-control input-sized-lg" name="settings[domain]" value="{{ $domain }}" placeholder="{{ $kb_domain ?: 'support.example.com' }}" />
                    <p class="form-help">
                        {{ __('Point this domain to the FreeScout server (DNS) and serve it with HTTPS, like the main domain. Only the portal and knowledge base of this mailbox are available on it.') }}
                        @if ($kb_domain && $kb_domain !== $domain)
                            <br/>{{ __('The knowledge base of this mailbox uses :domain: use the same domain here.', ['domain' => $kb_domain]) }}
                        @endif
                        @if ($has_kb && $domain !== '' && $kb_domain !== $domain)
                            <br/>{{ __('Also set this domain in the Knowledge Base settings of the mailbox.') }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Domain home') }}</label>
                <div class="col-sm-6">
                    <select class="form-control input-sized-lg" name="settings[home]">
                        <option value="portal" @if ($val('home') !== 'kb') selected @endif>{{ __('End-User Portal') }}</option>
                        <option value="kb" @if ($val('home') === 'kb') selected @endif>{{ __('Knowledge Base') }}</option>
                    </select>
                    <p class="form-help">{{ __('Page opened when a visitor goes to the root of the custom domain.') }}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Use everywhere') }}</label>
                <div class="col-sm-6">
                    <div class="controls">
                        <input type="hidden" name="settings[redirect]" value="0" />
                        <label class="checkbox inline plain"><input type="checkbox" name="settings[redirect]" value="1" @if ($val('redirect')) checked @endif /> {{ __('Redirect the portal from the main domain to the custom domain, and use the custom domain in links sent to customers by e-mail') }}</label>
                    </div>
                </div>
            </div>

            @if ($has_portal || $has_kb)
                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Addresses') }}</label>
                    <div class="col-sm-6">
                        @php $base = $domain !== '' ? 'https://'.$domain : rtrim(config('app.url'), '/'); @endphp
                        @if ($has_portal)
                            <div class="form-control-static"><small style="word-break: break-all;">{{ __('End-User Portal') }}: <a href="{{ $base }}/help/{{ $encoded_id }}" target="_blank">{{ $base }}/help/{{ $encoded_id }}</a></small></div>
                        @endif
                        @if ($has_kb)
                            <div class="form-control-static"><small style="word-break: break-all;">{{ __('Knowledge Base') }}: <a href="{{ $base }}/hc/{{ $encoded_id }}" target="_blank">{{ $base }}/hc/{{ $encoded_id }}</a></small></div>
                        @endif
                    </div>
                </div>
            @endif

            @if ($has_portal)
                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Portal menu') }}</label>
                    <div class="col-sm-6">
                        <textarea class="form-control" name="settings[menu]" rows="2" placeholder="[{{ __('Knowledge Base') }}]({{ $base }}/hc/{{ $encoded_id }})">{{ $val('menu') }}</textarea>
                        <p class="form-help">{{ __('Links added to the navigation bar of the End-User Portal, as [Text](URL). The Knowledge Base has its own menu setting.') }}</p>
                    </div>
                </div>
            @endif

            <h3 class="subheader">{{ __('Look') }}</h3>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Logo') }}</label>
                <div class="col-sm-6">
                    @if ($logo_url)
                        <div class="margin-bottom-10" style="display: inline-block; padding: 8px; border-radius: 4px; background-color: {{ \Modules\MultiBrand\Services\Brands::normalizeColor($s['header_bg']) ?: '#f1f3f5' }};">
                            <img src="{{ $logo_url }}" alt="" style="max-height: 40px; max-width: 240px;" />
                        </div>
                        <div class="controls margin-bottom-10">
                            <label class="checkbox inline plain"><input type="checkbox" name="settings[logo_remove]" value="1" /> {{ __('Remove the logo') }}</label>
                        </div>
                    @endif
                    <input type="file" name="logo" accept=".png,.jpg,.jpeg,.gif,.svg,.webp,image/*" />
                    <p class="form-help">{{ __('Replaces the logo of the header on the pages of this mailbox (PNG, JPG, GIF, SVG or WebP).') }}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Mailbox name') }}</label>
                <div class="col-sm-6">
                    <div class="controls">
                        <input type="hidden" name="settings[hide_name]" value="0" />
                        <label class="checkbox inline plain"><input type="checkbox" name="settings[hide_name]" value="1" @if ($val('hide_name')) checked @endif /> {{ __('Hide the mailbox name next to the logo') }}</label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Header background') }}</label>
                <div class="col-sm-6">
                    <div class="input-group input-sized">
                        <input type="text" class="form-control" name="settings[header_bg]" value="{{ $val('header_bg') }}" placeholder="#0068bd" />
                        <span class="input-group-addon" style="background-color: {{ \Modules\MultiBrand\Services\Brands::normalizeColor($val('header_bg')) ?: 'transparent' }};">&nbsp;&nbsp;&nbsp;</span>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Header text') }}</label>
                <div class="col-sm-6">
                    <div class="input-group input-sized">
                        <input type="text" class="form-control" name="settings[header_text]" value="{{ $val('header_text') }}" placeholder="#ffffff" />
                        <span class="input-group-addon" style="background-color: {{ \Modules\MultiBrand\Services\Brands::normalizeColor($val('header_text')) ?: 'transparent' }};">&nbsp;&nbsp;&nbsp;</span>
                    </div>
                    <p class="form-help">{{ __('Colors as #rrggbb. Leave empty to keep the default look.') }}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Banner') }}</label>
                <div class="col-sm-6">
                    <textarea class="form-control" name="settings[banner]" rows="4" style="font-family: monospace;" placeholder="<div class=&quot;container&quot;>{{ __('Welcome to our support') }}</div>">{{ $val('banner') }}</textarea>
                    <p class="form-help">{{ __('HTML shown under the header of the portal and knowledge base, in a block with the class multibrand-banner (style it with the custom CSS). Scripts are removed.') }}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-2 control-label">{{ __('Custom CSS') }}</label>
                <div class="col-sm-6">
                    <textarea class="form-control" name="settings[css]" rows="6" style="font-family: monospace;" placeholder=".navbar-brand img { height: 36px; }">{{ $val('css') }}</textarea>
                    <p class="form-help">{{ __('Added to the pages of the portal and knowledge base of this mailbox only.') }}</p>
                </div>
            </div>

            <div class="form-group margin-top">
                <div class="col-sm-6 col-sm-offset-2">
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </div>
            </div>
        </form>
    </div>
@endsection

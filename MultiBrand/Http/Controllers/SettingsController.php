<?php

namespace Modules\MultiBrand\Http\Controllers;

use App\Mailbox;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\MultiBrand\Services\Brands;

class SettingsController extends Controller
{
    public function edit($mailbox_id)
    {
        $mailbox = Mailbox::findOrFail($mailbox_id);
        $settings = Brands::settings($mailbox);

        // Suggest the domain of the knowledge base, which is usually the same.
        $kb_domain = Brands::normalizeDomain($mailbox->meta['kb']['domain'] ?? '');

        return view('multibrand::settings', [
            'mailbox'    => $mailbox,
            'settings'   => $settings,
            'kb_domain'  => $kb_domain,
            'encoded_id' => Brands::encodeMailboxId($mailbox->id),
            'logo_url'   => Brands::logoUrl($settings),
            'has_portal' => \Module::isActive('enduserportal'),
            'has_kb'     => \Module::isActive('knowledgebase'),
        ]);
    }

    public function save(Request $request, $mailbox_id)
    {
        $mailbox = Mailbox::findOrFail($mailbox_id);
        $settings = Brands::settings($mailbox);
        $input = (array)$request->input('settings', []);

        // Domain
        $domain_input = trim((string)($input['domain'] ?? ''));
        $domain = Brands::normalizeDomain($domain_input);
        if ($domain_input !== '' && $domain === '') {
            return $this->back(__('The domain is not valid.'));
        }
        if ($domain !== '' && $domain === mb_strtolower(\Helper::getDomain())) {
            return $this->back(__('The domain must be different from the main domain of FreeScout.'));
        }
        if ($domain !== '') {
            foreach (Brands::forHost($domain) as $other) {
                if ($other['mailbox_id'] != $mailbox->id) {
                    return $this->back(__('This domain is already used by another mailbox.'));
                }
            }
        }
        $settings['domain'] = $domain;
        $settings['redirect'] = !empty($input['redirect']);
        $settings['home'] = ($input['home'] ?? '') === Brands::HOME_KB ? Brands::HOME_KB : Brands::HOME_PORTAL;

        // Look
        $settings['hide_name'] = !empty($input['hide_name']);
        $settings['header_bg'] = Brands::normalizeColor($input['header_bg'] ?? '');
        $settings['header_text'] = Brands::normalizeColor($input['header_text'] ?? '');
        $settings['css'] = is_string($input['css'] ?? null) ? $input['css'] : '';
        $settings['menu'] = is_string($input['menu'] ?? null) ? trim($input['menu']) : '';
        $settings['banner'] = Brands::sanitizeBanner(is_string($input['banner'] ?? null) ? $input['banner'] : '');

        // Logo
        try {
            if ($request->hasFile('logo')) {
                $path = \Helper::uploadFile($request->file('logo'), Brands::LOGO_EXTENSIONS, Brands::LOGO_MIMES);
                if ($settings['logo']) {
                    \Helper::uploadedFileRemove($settings['logo']);
                }
                $settings['logo'] = basename($path);
            } elseif (!empty($input['logo_remove']) && $settings['logo']) {
                \Helper::uploadedFileRemove($settings['logo']);
                $settings['logo'] = '';
            }
        } catch (\Exception $e) {
            return $this->back(__('The logo could not be saved: :error', ['error' => $e->getMessage()]));
        }

        $mailbox->setMeta(Brands::META_KEY, $settings);
        $mailbox->save();
        Brands::forget();

        \Session::flash('flash_success_floating', __('Settings updated'));

        return redirect()->route('multibrand.settings', ['mailbox_id' => $mailbox->id]);
    }

    protected function back($error)
    {
        return redirect()->back()->withInput()->withErrors(['settings' => $error]);
    }
}

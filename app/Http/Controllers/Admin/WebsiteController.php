<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public function index(): View
    {
        Gate::authorize('create', Website::class);

        return view('admin.websites.index', [
            'websites' => Website::with('user')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Website::class);

        return $this->form(new Website);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Website::class);

        $this->normalizeUrl($request);

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_CLIENT)],
            'data_source' => ['required', Rule::in([Website::SOURCE_DEMO, Website::SOURCE_GSC])],
        ] + $this->rules($request->integer('user_id')));

        User::findOrFail($data['user_id'])->websites()->create($data);

        return redirect()->route('admin.websites.index')->with('success', 'Website added.');
    }

    public function edit(Website $website): View
    {
        Gate::authorize('update', $website);

        return $this->form($website);
    }

    public function update(Request $request, Website $website): RedirectResponse
    {
        Gate::authorize('update', $website);

        $this->normalizeUrl($request);

        // Owner aur data_source yahan jaan-bujhkar nahi hain: banne ke baad fixed
        $data = $request->validate($this->rules($website->user_id, $website));

        if ($data['url'] !== $website->url && $this->hasHistory($website)) {
            throw ValidationException::withMessages([
                'url' => 'The URL cannot change after data or a Google connection exists. Add a new website instead.',
            ]);
        }

        $website->update($data);

        return redirect()->route('admin.websites.index')->with('success', 'Website updated.');
    }

    private function form(Website $website): View
    {
        return view('admin.websites.form', [
            'website' => $website,
            'clients' => User::where('role', User::ROLE_CLIENT)->orderBy('name')->get(),
        ]);
    }

    private function rules(int $ownerId, ?Website $website = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => [
                'required', 'string', 'max:2048', 'url:http,https',
                Rule::unique('websites', 'url')->where('user_id', $ownerId)->ignore($website),
            ],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    private function hasHistory(Website $website): bool
    {
        return $website->dailyMetrics()->exists()
            || $website->queryMetrics()->exists()
            || $website->pageMetrics()->exists()
            || $website->googleConnection()->exists();
    }

    // https://Example.com aur https://example.com/ ko ek hi URL maana jaye
    private function normalizeUrl(Request $request): void
    {
        $url = $request->input('url');

        if (! is_string($url)) {
            return;
        }

        $parts = parse_url(trim($url));

        if (! isset($parts['scheme'], $parts['host'])) {
            return;
        }

        $request->merge(['url' => strtolower($parts['scheme']).'://'.strtolower($parts['host'])
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .($parts['path'] ?? '/')
            .(isset($parts['query']) ? '?'.$parts['query'] : '')]);
    }
}

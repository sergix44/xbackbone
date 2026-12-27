@section('menu-items')
    <x-button label="Copy link" icon="o-link" class="btn-sm btn-soft btn-success" @click="$clipboard('{{ $resource->preview_ext_url }}')"/>
    @unless($this->locked)
        @if($resource->type === \XBB\Models\Properties\ResourceType::LINK)
            <x-button label="Open link" icon="o-arrow-top-right-on-square" class="btn-sm btn-soft btn-primary" link="{{ $resource->raw_url }}" external no-wire-navigate/>
        @else
            <x-button label="Download" icon="o-cloud-arrow-down" class="btn-sm btn-soft btn-info" link="{{ $resource->download_url }}" external no-wire-navigate/>
            <x-button label="Original" icon="o-eye" class="btn-sm btn-soft" link="{{ $resource->raw_url }}" external no-wire-navigate/>
            @if($this->canEdit && ! $this->editing)
                <x-button label="Edit" icon="o-pencil-square" class="btn-sm btn-soft btn-primary" link="{{ route('preview', ['resource' => $resource->code, 'edit' => 1]) }}"/>
            @endif
        @endif
    @endunless
@endsection

@push('head')
    @include('partials.social-embed', [
        'embed' => \XBB\Support\SocialEmbed::forResource($resource, $this->locked),
    ])
@endpush

<div>
@if($this->locked)
    {{-- Password gate: render only the unlock form so no protected content or
         destination URL is exposed before the password is supplied. --}}
    <div class="flex justify-center items-center min-h-[calc(100dvh-8rem)]">
        <div class="card @container bg-base-100 w-full max-w-md shadow-sm">
            <div class="card-body items-center text-center gap-4">
                <x-icon name="o-lock-closed" class="w-24 h-24 text-warning"/>
                <h2 class="card-title justify-center">{{ __('This resource is protected') }}</h2>
                <p class="opacity-70">{{ __('Enter the password to view it.') }}</p>
                <x-form wire:submit="unlock" class="w-full">
                    <x-password wire:model="passwordInput" :placeholder="__('Password')" autofocus/>
                    <x-slot:actions>
                        <x-button label="Unlock" icon="o-lock-open" type="submit" class="btn-primary" spinner="unlock"/>
                    </x-slot:actions>
                </x-form>
            </div>
        </div>
    </div>
@elseif($this->editing)
    {{-- Paste editor: the text is passed to savePaste() instead of being bound to a
         property, so that a large paste is not sent a second time in the snapshot. --}}
    <div class="card bg-base-100 w-full shadow-sm"
         x-data="{ content: @js($resource->data), saving: false,
                   init() {
                       // Filling in the text leaves the cursor behind it; start at the top instead.
                       this.$nextTick(() => { this.$refs.editor.setSelectionRange(0, 0); this.$refs.editor.scrollTop = 0 });
                   },
                   async save() {
                       if (this.saving || ! this.content.trim()) return;
                       this.saving = true;
                       try { await $wire.savePaste(this.content) } finally { this.saving = false }
                   } }">
        <div class="card-body gap-4">
            <h2 class="card-title break-all">{{ $resource->display_name }}</h2>
            <textarea x-ref="editor" x-model="content" autofocus spellcheck="false" aria-label="{{ __('Content') }}"
                      class="textarea w-full min-h-[calc(100dvh-18rem)] font-mono text-sm leading-relaxed"
                      x-on:keydown.ctrl.enter="save()"
                      x-on:keydown.meta.enter="save()"></textarea>
            @error('content')
                <p class="text-error text-sm">{{ $message }}</p>
            @enderror
            <div class="flex justify-end gap-2">
                <x-button label="Cancel" link="{{ $resource->preview_ext_url }}"/>
                <x-button label="Save" icon="o-check-circle" class="btn-primary"
                          x-bind:disabled="saving || ! content.trim()" x-on:click="save()"/>
            </div>
        </div>
    </div>
@elseif($resource->type === \XBB\Models\Properties\ResourceType::LINK)
    {{-- Link: an interstitial showing the destination before redirecting to it. --}}
    <div class="flex justify-center items-center min-h-[calc(100dvh-8rem)]">
        <div class="card @container bg-base-100 w-full max-w-2xl shadow-sm">
            <div class="card-body items-center text-center gap-4">
                <x-icon name="o-link" class="w-32 h-32 text-primary"/>
                @if($resource->name)
                    <h2 class="card-title break-all justify-center">{{ $resource->name }}</h2>
                @endif
                <p class="opacity-70">{{ __('You are about to be redirected to:') }}</p>
                <a href="{{ $resource->raw_url }}" target="_blank" rel="noopener nofollow"
                   class="link link-primary font-mono text-sm break-all">{{ $resource->data }}</a>
                <x-button label="Open link" icon="o-arrow-top-right-on-square" class="btn-primary"
                          link="{{ $resource->raw_url }}" external no-wire-navigate/>
                <div class="w-full mt-4 pt-4 border-t border-base-content/10">
                    @include('livewire.partials.resource-metadata')
                </div>
            </div>
        </div>
    </div>
@elseif($resource->is_displayable)
    <div x-data="aboveBelowFoldSync()" class="flex flex-col items-center gap-6">
        {{-- MEDIA: fills the available space above the fold --}}
        <div class="flex items-center justify-center w-full min-h-[calc(100dvh-8rem)]">
            @switch($resource->type)
                @case(\XBB\Models\Properties\ResourceType::IMAGE)
                    <a href="{{ $resource->raw_url }}" target="_blank">
                        <img x-ref="media" src="{{ $resource->raw_url }}"
                             alt="{{ $resource->filename ?? $resource->code }}"
                             class="block max-h-[calc(100dvh-8rem)] max-w-full rounded-box shadow-sm"/>
                    </a>
                    @break

                @case(\XBB\Models\Properties\ResourceType::VIDEO)
                    <div x-ref="media"
                         class="rounded-box overflow-hidden shadow-sm bg-black">
                        <div x-data="plyrPlayer()">
                            <video x-ref="video" playsinline class="w-full">
                                <source src="{{ $resource->raw_url }}" type="{{ $resource->mime }}">
                            </video>
                        </div>
                    </div>
                    @break

                @case(\XBB\Models\Properties\ResourceType::PDF)
                    <object x-ref="media"
                            type="{{ $resource->mime }}"
                            data="{{ $resource->raw_url }}"
                            class="w-full max-w-7xl h-[calc(100dvh-8rem)] rounded-box shadow-sm bg-base-100">
                        <div class="flex flex-col items-center gap-4 p-8 opacity-70">
                            <x-icon name="o-document" class="w-24 h-24"/>
                            <p>{{ __('Your browser does not support PDF previews.') }}</p>
                            <x-button label="Download" icon="o-cloud-arrow-down" class="btn-soft btn-info"
                                      link="{{ $resource->download_url }}" external no-wire-navigate/>
                        </div>
                    </object>
                    @break

                @case(\XBB\Models\Properties\ResourceType::TEXT)
                    @if($this->textTooLarge)
                        <div x-ref="media" class="flex flex-col items-center gap-4 p-8 opacity-70">
                            <x-icon name="o-document-text" class="w-24 h-24"/>
                            <p>{{ __('This file is too large to preview.') }}</p>
                            <x-button label="Download" icon="o-cloud-arrow-down" class="btn-soft btn-info"
                                      link="{{ $resource->download_url }}" external no-wire-navigate/>
                        </div>
                    @else
                        @php($text = $this->textContent)
                        @php($lineCount = max(1, substr_count($text, "\n") + (str_ends_with($text, "\n") ? 0 : 1)))
                        <div x-ref="media"
                             class="w-full rounded-box shadow-sm overflow-hidden bg-base-100">
                            @php($markdown = \XBB\Support\Markdown::shouldRender($resource->mime, $text))
                            <div x-data="{ rendered: @js($markdown) }">
                                @if($markdown)
                                    <div class="flex justify-end px-4 border-b border-base-content/10">
                                        <div class="tabs tabs-border">
                                            <button type="button" class="tab" :class="{ 'tab-active': rendered }"
                                                    :aria-pressed="rendered" @click="rendered = true">{{ __('Rendered') }}</button>
                                            <button type="button" class="tab" :class="{ 'tab-active': ! rendered }"
                                                    :aria-pressed="! rendered" @click="rendered = false">{{ __('Source') }}</button>
                                        </div>
                                    </div>
                                    {{-- Escaped by the renderer. Ignored by Livewire, so an update keeps the highlighting. --}}
                                    <div x-show="rendered" x-data="markdownHighlighter" wire:ignore
                                         class="markdown max-w-4xl mx-auto px-6 py-6">
                                        {!! \XBB\Support\Markdown::render($text) !!}
                                    </div>
                                @endif
                                <div x-data="codeHighlighter(@js($resource->extension))"
                                     @if($markdown) x-show="! rendered" x-cloak @endif
                                     class="flex items-start overflow-y-auto max-h-[calc(100dvh-8rem)] font-mono text-sm leading-relaxed">
                                    <div aria-hidden="true"
                                         class="shrink-0 select-none py-4 pl-4 pr-3 text-right tabular-nums opacity-40 border-r border-base-content/10">
                                        @for($i = 1; $i <= $lineCount; $i++)
                                            <div>{{ $i }}</div>
                                        @endfor
                                    </div>
                                    <pre class="flex-1 min-w-0 overflow-x-auto py-4 px-4"><code x-ref="code">{{ $text }}</code></pre>
                                </div>
                            </div>
                        </div>
                    @endif
                    @break

                @case(\XBB\Models\Properties\ResourceType::AUDIO)
                    <div x-ref="media" class="w-full max-w-7xl">
                        <div x-data="wavesurferPlayer('{{ $resource->raw_url }}')"
                             class="card bg-base-100 shadow-xl">
                            <div class="card-body gap-6">
                                <div x-ref="waveform" class="text-primary w-full"></div>
                                <div class="flex items-center gap-4">
                                    <button @click="toggle()" :disabled="loading"
                                            class="btn btn-circle btn-primary">
                                        <span x-show="loading" class="loading loading-spinner loading-sm"></span>
                                        <span x-show="!loading && !playing"><x-icon name="o-play" class="w-5 h-5"/></span>
                                        <span x-show="!loading && playing" x-cloak><x-icon name="o-pause" class="w-5 h-5"/></span>
                                    </button>
                                    <span class="font-mono text-sm opacity-70"
                                          x-text="`${currentTime} / ${duration}`">—</span>
                                    <div class="ml-auto flex items-center gap-2 opacity-70">
                                        <button @click="toggleMute()" class="btn btn-ghost btn-sm btn-circle">
                                            <span x-show="volume > 0"><x-icon name="o-speaker-wave" class="w-4 h-4"/></span>
                                            <span x-show="volume === 0" x-cloak><x-icon name="o-speaker-x-mark" class="w-4 h-4"/></span>
                                        </button>
                                        <input type="range" min="0" max="1" step="0.05"
                                               x-model.number="volume"
                                               class="range range-xs range-primary w-24"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @break
            @endswitch
        </div>

        {{-- INFO: details below the fold --}}
        <div x-ref="card" class="card @container bg-base-100 w-full min-w-[min(100%,28rem)] shadow-sm">
            <div class="card-body">
                <h2 class="card-title break-all">{{ $resource->filename ?? $resource->code }}</h2>
                <div class="mt-2">
                    @include('livewire.partials.resource-metadata')
                </div>
            </div>
        </div>
    </div>
@else
    {{-- No preview available: a single card with the file details and a download. --}}
    <div class="flex justify-center items-center min-h-[calc(100dvh-8rem)]">
        <div class="card @container bg-base-100 w-full max-w-2xl shadow-sm">
            <div class="card-body items-center text-center gap-4">
                <x-icon name="{{ $resource->icon }}" class="w-32 h-32 {{ $resource->icon_color }}"/>
                <h2 class="card-title break-all justify-center">{{ $resource->filename ?? $resource->code }}</h2>
                <x-button label="Download" icon="o-cloud-arrow-down" class="btn-soft btn-info"
                          link="{{ $resource->download_url }}" external no-wire-navigate/>
                <div class="w-full mt-4 pt-4 border-t border-base-content/10">
                    @include('livewire.partials.resource-metadata')
                </div>
            </div>
        </div>
    </div>
@endif
</div>

@script
<script>
    Livewire.on('clipboard:copied', ({text}) => {
        $wire.$call('success', 'Copied to clipboard', text);
    });
</script>
@endscript

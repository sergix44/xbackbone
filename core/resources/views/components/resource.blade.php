@props(['resource'])

<div {{ $attributes->class('card bg-base-100 w-full shadow-sm') }}>
    <div class="card-body px-3 py-2 gap-0">
        <div class="flex items-center gap-1 min-w-0">
            @if($resource?->hasPassword())
                <x-icon name="m-lock-closed" class="w-3.5 h-3.5 shrink-0 text-warning tooltip tooltip-bottom"
                        data-tip="{{ __('Password protected') }}"/>
            @endif
            <a class="font-semibold text-sm truncate flex-1 min-w-0 hover:text-primary transition-colors"
               href="{{ $resource?->preview_ext_url }}" wire:navigate>
                {{ $resource?->display_name ?? 'File Name' }}
            </a>
            <div class="inline-flex gap-0.5 shrink-0 ml-1">
                <x-button icon="m-link" class="btn-ghost btn-xs btn-square text-success"
                          tooltip="{{ __('Copy link') }}" @click="$clipboard('{{$resource?->preview_ext_url}}')"/>
                @if($resource->type === \XBB\Models\Properties\ResourceType::LINK)
                    <x-button icon="m-arrow-top-right-on-square" class="btn-ghost btn-xs btn-square text-info"
                              tooltip="{{ __('Open link') }}" :link="$resource->raw_url" no-wire-navigate external/>
                @else
                    <x-button icon="m-cloud-arrow-down" class="btn-ghost btn-xs btn-square text-info"
                              tooltip="{{ __('Download') }}" :link="route('download', ['resource' => $resource->code])" no-wire-navigate external/>
                @endif
                @if($resource->has_inline_content)
                    <x-button icon="m-pencil-square" class="btn-ghost btn-xs btn-square text-primary"
                              tooltip="{{ __('Edit') }}" :link="route('preview', ['resource' => $resource->code, 'edit' => 1])"/>
                @endif
                <x-button icon="{{ $resource->is_private ? 'm-eye' : 'm-eye-slash' }}"
                          class="btn-ghost btn-xs btn-square {{ $resource->is_private ? 'text-success' : 'text-warning' }}"
                          tooltip="{{ $resource->is_private ? __('Publish') : __('Hide') }}"
                          wire:click="toggleVisibility({{ $resource->id }})"/>
                <x-button icon="m-cog-6-tooth" class="btn-ghost btn-xs btn-square text-base-content/60"
                          tooltip="{{ __('Settings') }}"
                          wire:click="editSettings({{ $resource->id }})"/>
                <x-button icon="m-x-mark" class="btn-ghost btn-xs btn-square text-error"
                          tooltip="{{ __('Delete') }}"
                          wire:click="confirmDelete({{ $resource->id }})"/>
            </div>
        </div>
    </div>
    <figure>
        <a href="{{ $resource?->preview_ext_url }}" wire:navigate class="block w-full aspect-video bg-base-200 overflow-hidden">
            @if($resource->has_preview || ($resource->type === \XBB\Models\Properties\ResourceType::IMAGE && $resource->is_displayable))
                <img src="{{ $resource->thumbnail_url }}?w=400" alt="{{ $resource->filename }}"
                     class="w-full h-full object-cover" loading="lazy"/>
            @elseif($resource->preview_is_pending)
                <div x-data="pendingPreview('{{ $resource->thumbnail_url }}?w=400')"
                     class="relative w-full h-full flex items-center justify-center bg-gradient-to-br from-base-200 to-base-300">
                    <div x-show="!ready"
                         class="flex items-center justify-center w-24 h-24 rounded-2xl bg-base-100/60 shadow-sm ring-1 ring-base-content/5"
                         :class="{ 'animate-pulse': !settled }">
                        <x-icon name="{{ $resource->icon }}" class="w-14 h-14 {{ $resource->icon_color }}"/>
                    </div>
                    <img x-show="ready" x-cloak :src="src" alt="{{ $resource->filename }}"
                         class="absolute inset-0 w-full h-full object-cover"/>
                </div>
            @else
                <div class="group w-full h-full flex items-center justify-center bg-gradient-to-br from-base-200 to-base-300">
                    <div class="flex items-center justify-center w-24 h-24 rounded-2xl bg-base-100/60 shadow-sm ring-1 ring-base-content/5 transition-transform duration-200 group-hover:scale-105">
                        <x-icon name="{{ $resource->icon }}" class="w-14 h-14 {{ $resource->icon_color }}"/>
                    </div>
                </div>
            @endif
        </a>
    </figure>
    <div class="card-body px-3 py-2 gap-0">
        <div class="flex justify-between items-center gap-2 text-xs text-base-content/50">
            <span class="flex items-center gap-1 min-w-0">
                <span class="font-mono truncate">
                    @if($resource->type === \XBB\Models\Properties\ResourceType::LINK)
                        {{ parse_url($resource->data, PHP_URL_HOST) ?? __('Link') }}
                    @else
                        {{ $resource?->size_human_readable ?? '0' }}
                    @endif
                </span>
                @if($resource?->isExpired())
                    <x-badge value="{{ __('Expired') }}" class="badge-error badge-soft badge-xs"/>
                @endif
            </span>
            <div class="flex items-center gap-3 shrink-0">
                <span class="inline-flex items-center gap-1 tooltip tooltip-bottom" data-tip="{{ __('Views') }}">
                    <x-icon name="m-eye" class="w-3.5 h-3.5"/>{{ $resource?->views ?? 0 }}
                </span>
                <span class="inline-flex items-center gap-1 tooltip tooltip-bottom" data-tip="{{ __('Downloads') }}">
                    <x-icon name="m-arrow-down-tray" class="w-3.5 h-3.5"/>{{ $resource?->downloads ?? 0 }}
                </span>
            </div>
            <span class="tooltip tooltip-bottom shrink-0" data-tip="{{ $resource?->created_at ?? '' }}">
                {{ $resource?->created_at?->diffForHumans() ?? '0' }}
            </span>
        </div>
    </div>
</div>

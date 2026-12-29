<?php

namespace XBB\Livewire\Concerns;

use Livewire\Attributes\On;
use Mary\Traits\Toast;

trait ConfirmsClipboardCopy
{
    use Toast;

    /**
     * Confirm a copy made by the `$clipboard` magic. maryUI's own toast methods
     * are protected, so the browser cannot call them directly.
     */
    #[On('clipboard:copied')]
    public function confirmClipboardCopy(string $text): void
    {
        // Nothing on the page changes, and a render would disturb a playing video.
        $this->skipRender();

        // The toast shows its description as HTML, and this one comes from the browser.
        $this->success(__('Copied to clipboard'), e($text));
    }
}

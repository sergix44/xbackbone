<?php

namespace XBB\Support;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerHelper;

/**
 * Shows images from other sites as links to them, so that opening a document
 * does not reveal the visitor's IP address to the sites that host its images.
 */
class LinkRemoteImages implements ExtensionInterface
{
    public function __construct(private readonly ?string $ownHost) {}

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, $this->replace(...));
    }

    private function replace(DocumentParsedEvent $event): void
    {
        $images = [];

        // Replacing a node while walking the tree would confuse the iterator.
        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof Image && $this->isRemote($node->getUrl())) {
                $images[] = $node;
            }
        }

        foreach ($images as $image) {
            $label = new Text(StringContainerHelper::getChildText($image) ?: $image->getUrl());

            if ($this->isInsideLink($image)) {
                $image->replaceWith($label);

                continue;
            }

            $link = new Link($image->getUrl(), title: $image->getTitle());
            $link->appendChild($label);
            $image->replaceWith($link);
        }
    }

    /**
     * Whatever is not plainly a path on this site or an address on its host.
     */
    private function isRemote(string $url): bool
    {
        if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $url) !== 1) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return ! is_string($host) || $this->ownHost === null || strcasecmp($host, $this->ownHost) !== 0;
    }

    /**
     * A linked image, such as a badge. A link cannot hold another one.
     */
    private function isInsideLink(Node $node): bool
    {
        while ($node = $node->parent()) {
            if ($node instanceof Link) {
                return true;
            }
        }

        return false;
    }
}

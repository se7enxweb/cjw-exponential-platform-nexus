<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\EventListener;

use Netgen\Layouts\Event\CollectViewParametersEvent;
use Netgen\Layouts\Event\LayoutsEvents;
use Netgen\Layouts\Locale\LocaleProviderInterface;
use Netgen\Layouts\Persistence\Exponential\BlockSettings;
use Netgen\Layouts\Persistence\Exponential\PageLifetime;
use Netgen\Layouts\Utils\BackwardsCompatibility\MainRequestEventTrait;
use Netgen\Layouts\View\View\BlockViewInterface;
use Netgen\Layouts\View\ViewInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\KernelEvents;

use function array_values;
use function in_array;
use function sprintf;

/**
 * Applies the settings of the blocks stored by Exponential to the pages of the site: hides the blocks which are not
 * visible now, or not in this language, and limits the time for which shared caches keep the page.
 */
final class ExponentialSettingsListener implements EventSubscriberInterface
{
    use MainRequestEventTrait;

    /**
     * Those who edit a layout have to see all blocks.
     */
    private const EDITOR_CONTEXTS = [ViewInterface::CONTEXT_APP, ViewInterface::CONTEXT_ADMIN];

    private BlockSettings $blockSettings;

    private PageLifetime $pageLifetime;

    private LocaleProviderInterface $localeProvider;

    private RequestStack $requestStack;

    public function __construct(
        BlockSettings $blockSettings,
        PageLifetime $pageLifetime,
        LocaleProviderInterface $localeProvider,
        RequestStack $requestStack
    ) {
        $this->blockSettings = $blockSettings;
        $this->pageLifetime = $pageLifetime;
        $this->localeProvider = $localeProvider;
        $this->requestStack = $requestStack;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Before the listeners which load the items of the block
            sprintf('%s.%s', LayoutsEvents::RENDER_VIEW, 'block') => ['onRenderBlock', 255],
            KernelEvents::REQUEST => ['onKernelRequest', 255],
            // After the listener which limits the lifetime of all pages with layouts of Exponential
            KernelEvents::RESPONSE => ['onKernelResponse', -21],
        ];
    }

    public function onRenderBlock(CollectViewParametersEvent $event): void
    {
        $view = $event->getView();
        if (!$view instanceof BlockViewInterface || in_array($view->getContext(), self::EDITOR_CONTEXTS, true)) {
            return;
        }

        $block = $view->getBlock();
        $settings = $this->blockSettings->recall($block->getId()->toString(), $block->getStatus());
        if ($settings === null) {
            return;
        }

        [$isVisible, $nextChange] = BlockSettings::getVisibility($settings['config']);
        $this->pageLifetime->limitUntil($nextChange);

        if (!$isVisible || !$this->isShownInLanguage($settings['locales'])) {
            $view->setTemplate('@NetgenLayouts/block/hidden_block.html.twig');
            $event->stopPropagation();

            return;
        }

        $this->pageLifetime->limit(BlockSettings::getLifetime($settings['config']));
    }

    /**
     * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
     */
    public function onKernelRequest($event): void
    {
        if ($this->isMainRequest($event)) {
            $this->pageLifetime->reset();
        }
    }

    /**
     * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
     */
    public function onKernelResponse($event): void
    {
        $lifetime = $this->isMainRequest($event) ? $this->pageLifetime->get() : null;
        $response = $event->getResponse();

        // The browser must not show what is not visible any more either
        if ($lifetime !== null && (int) $response->headers->getCacheControlDirective('max-age') > $lifetime) {
            $response->setMaxAge($lifetime);
        }

        // Shared caches use the "max-age" directive too if there is no "s-maxage"
        if ($lifetime === null || $response->headers->hasCacheControlDirective('private') || ($response->getMaxAge() ?? 0) <= $lifetime) {
            return;
        }

        $response->setSharedMaxAge($lifetime);
    }

    /**
     * @param string[]|null $locales Locales in which the block is shown, or null if it is always shown
     */
    private function isShownInLanguage(?array $locales): bool
    {
        $request = $locales !== null ? $this->requestStack->getCurrentRequest() : null;
        if ($locales === null || !$request instanceof Request) {
            return true;
        }

        // The first locale is the language of the page, the others stand in for missing translations
        $pageLocale = array_values($this->localeProvider->getRequestLocales($request))[0] ?? null;

        return $pageLocale === null || in_array($pageLocale, $locales, true);
    }
}

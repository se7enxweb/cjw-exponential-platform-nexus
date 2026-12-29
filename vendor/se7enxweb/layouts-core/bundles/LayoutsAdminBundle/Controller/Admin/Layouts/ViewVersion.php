<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsAdminBundle\Controller\Admin\Layouts;

use Netgen\Bundle\LayoutsBundle\Controller\AbstractController;
use Netgen\Layouts\API\Service\LayoutService;
use Netgen\Layouts\API\Values\Layout\Layout;
use Netgen\Layouts\Exception\NotFoundException;
use Netgen\Layouts\Persistence\Exponential\LayoutHistory;
use Netgen\Layouts\View\ViewInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ViewVersion extends AbstractController
{
    private LayoutHistory $layoutHistory;

    private LayoutService $layoutService;

    public function __construct(LayoutHistory $layoutHistory, LayoutService $layoutService)
    {
        $this->layoutHistory = $layoutHistory;
        $this->layoutService = $layoutService;
    }

    /**
     * Displays an old version of the layout as a page of the site. Shared zones and content are shown as they are now.
     */
    public function __invoke(Request $request, Layout $layout, int $version): ViewInterface
    {
        $this->denyAccessUnlessGranted('nglayouts:layout:edit', $layout);

        try {
            $this->layoutHistory->useVersion($layout->getId(), $version);
            $archivedLayout = $this->layoutService->loadLayoutArchive($layout->getId());
        } catch (NotFoundException $e) {
            throw $this->createNotFoundException($e->getMessage(), $e);
        }

        $response = new Response();
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');

        $view = $this->buildView(
            $archivedLayout,
            ViewInterface::CONTEXT_DEFAULT,
            [],
            $response,
        );

        // The template of the layout renders the zones of the layout of the page
        $request->attributes->set('nglOverrideLayoutView', $view);

        return $view;
    }
}

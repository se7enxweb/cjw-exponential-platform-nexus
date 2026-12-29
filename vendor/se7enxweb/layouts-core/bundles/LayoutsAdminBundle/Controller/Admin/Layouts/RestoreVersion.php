<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsAdminBundle\Controller\Admin\Layouts;

use Netgen\Bundle\LayoutsBundle\Controller\AbstractController;
use Netgen\Layouts\API\Service\LayoutService;
use Netgen\Layouts\API\Values\Layout\Layout;
use Netgen\Layouts\Exception\NotFoundException;
use Netgen\Layouts\Persistence\Exponential\LayoutHistory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestoreVersion extends AbstractController
{
    private LayoutHistory $layoutHistory;

    private LayoutService $layoutService;

    public function __construct(LayoutHistory $layoutHistory, LayoutService $layoutService)
    {
        $this->layoutHistory = $layoutHistory;
        $this->layoutService = $layoutService;
    }

    /**
     * Makes an old version of the layout its draft, in place of the draft which it has.
     */
    public function __invoke(Request $request, Layout $layout, int $version): Response
    {
        $this->denyAccessUnlessGranted('nglayouts:layout:edit', $layout);

        // It is sent by a form, which cannot send the header with the token
        if (!$this->isCsrfTokenValid('nglayouts_restore_version', (string) $request->request->get('_csrf_token'))) {
            throw $this->createAccessDeniedException('Missing or invalid CSRF token');
        }

        try {
            $this->layoutHistory->useVersion($layout->getId(), $version);
            $archivedLayout = $this->layoutService->loadLayoutArchive($layout->getId());
        } catch (NotFoundException $e) {
            throw $this->createNotFoundException($e->getMessage(), $e);
        }

        $this->layoutService->restoreFromArchive($archivedLayout);

        return $this->redirectToRoute('nglayouts_admin_layouts_versions', ['layoutId' => $layout->getId()->toString(), 'restored' => $version], Response::HTTP_SEE_OTHER);
    }
}

<?php

namespace App\Controller;

use App\Repository\NewsRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NewsController extends AbstractController
{
    #[Route('/news', name: 'app_news', methods: ['GET'])]
    public function index(
        Request $request,
        NewsRepository $newsRepository,
        PaginatorInterface $paginator
    ): Response {
        $pagination = $paginator->paginate(
            $newsRepository->createPublishedQuery(),
            $request->query->getInt('page', 1),
            4
        );

        return $this->render('news/index.html.twig', [
            'pagination' => $pagination,
        ]);
    }
}
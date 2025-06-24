<?php

namespace App\Controller;

use App\Entity\SubscriptionEvent;
use App\Repository\EvenementRepository;
use App\Repository\SubscriptionEventRepository;
use App\Repository\UserRepository;
use App\Entity\User;

use App\Service\MailjetService;
use Doctrine\Persistence\ManagerRegistry;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

#[Route('/subscription')]
class SubscriptionEventController extends AbstractController
{


    #[Route('/my-subscriptions', name: 'app_user_subscriptions')]
    public function mySubscriptions(
        Request $request,
        SubscriptionEventRepository $subscriptionEventRepository,
        EvenementRepository $evenementRepository,
        UserRepository $userRepository
    ) {
        
        $user = $this->getUser();
    

        $search = $request->query->get('search', '');
        $filter = $request->query->get('filter', '');
        $sort = $request->query->get('sort', 'date_desc');
        $page =  (int)$request->query->getInt('page', 1);
        $limit = 6;  
        $events = $subscriptionEventRepository->findUserSubscriptions(
            $user,
            $search,
            $filter,
            $sort,
            $page,
            $limit
        );

        $totalEvents = $subscriptionEventRepository->countUserSubscriptions($user, $search, $filter);
        $totalPages = ceil($totalEvents / $limit);


        return $this->render('subscription_event/my_subscriptions.html.twig', [
            'events' => $events,
            'search' => $search,
            'filter' => $filter,
            'sort' => $sort,
            'page' => $page,
            'totalPages' => $totalPages
        ]);
    }
    #[Route('/event', name: 'app_subscription_event.read')]
    public function index(

        EvenementRepository $evenementRepository,
        Request $request,
        UserRepository $userRepository

    ): Response
    {




        $search = $request->query->get('search', '');
        $filter = $request->query->get('filter', '');
        $sort = $request->query->get('sort', '');
        $page = (int) $request->query->get('page', 1); // Valeur par défaut : 1
        $nbre = (int) $request->query->get('nbre', 6);

        $events = $evenementRepository->findEvents1($search, $filter, $sort, $nbre, ($page - 1) * $nbre);
        $nbEvent = $evenementRepository->countFilteredEvents1($search, $filter);
        $nbrePage = ceil($nbEvent / $nbre);

        return $this->render('subscription_event/index.html.twig', [
            'events' => $events,
            'isPaginated' => true,
            'nbrePage' => $nbrePage,
            'page' => $page,
            'nbre' => $nbre,
            'search' => $search,
            'filter' => $filter,
            'sort' => $sort, 
        ]);

    }


   #[Route('/subscribe/{eventId}', name: 'app_subscription_event.subscribe')]
  public function subscription(
      int $eventId,
       EvenementRepository $evenementRepository,
       SubscriptionEventRepository $subscriptionEventRepository,
       UserRepository $userRepository ,
       ManagerRegistry $managerRegistry,
       MailjetService $mailjetService
   )
   {
       $event = $evenementRepository->find($eventId);

       if (!$event) {
           $this->addFlash('error', 'Événement introuvable.');
           return $this->redirectToRoute('app_subscription_event.read');
       }

       if($event->getCapacite() < 1 ){
           $this->addFlash('error', 'capacité de l evenement est saturé');
           return $this->redirectToRoute('app_subscription_event.read');
       }


       $user = $this->getUser();
       $existingSubscription = $subscriptionEventRepository->findOneBy(['user' => $user, 'event' => $event]);
       if ($existingSubscription) {
           $this->addFlash('error', 'Vous êtes déjà abonné à cet événement.');
           return $this->redirectToRoute('app_subscription_event.read');
       }
       $subscriptionEvent = new SubscriptionEvent();
       $subscriptionEvent->setEvent($event);
      
       $subscriptionEvent->setUser($user);
      
       $subscriptionEvent->setDate(new \DateTime());
       $em = $managerRegistry->getManager();
       $event->setCapacite($event->getCapacite() - 1);
       $em->persist($event);
       $em->persist($subscriptionEvent);
       $em->flush();
       $variables = [
           'title' => 'Bienvenue !',
           'content' => sprintf(
               "Bonjour %s, vous êtes maintenant inscrit à l'événement \"%s\" qui se déroulera le %s à %s.",
               $user->getUsername(),
               $event->getEventName(),
               $event->getEventDate()->format('d/m/Y'),
               $event->getEventPlace()
           )
       ];

    
      
       $this->addFlash('success', 'Vous êtes maintenant abonné à l\'événement !');
  return     $this->redirectToRoute('app_subscription_event.read');
       
   }
    #[Route('/unsubscribe/{id}', name: 'app_subscription_event.unsubscribe')]
    public function unsubscribe(
        $id,

        SubscriptionEventRepository $subscriptionEventRepository,

        ManagerRegistry $managerRegistry
    )
    {


        
        $existingSubscription = $subscriptionEventRepository->find($id);
        if (!$existingSubscription) {
            $this->addFlash('error', 'Vous n\'êtes pas abonné à cet événement.');
            return $this->redirectToRoute('app_user_subscriptions');
        }
       $event = $existingSubscription->getEvent();
        $event->setCapacite($event->getCapacite() + 1);
        // Supprimer l'abonnement
        $em = $managerRegistry->getManager();
        $em->persist($event);
        $em->remove($existingSubscription);
        $em->flush();

        // Afficher un message flash de succès
        $this->addFlash('success', 'Vous êtes désinscrit de l\'événement avec succès !');

        // Rediriger vers la page des abonnements de l'utilisateur
        return $this->redirectToRoute('app_user_subscriptions');
    }
    #[Route('/ticket/{eventId}', name: 'app_subscription_event.ticket')]
    public function ticket(
        int $eventId,
        EvenementRepository $evenementRepository,
        SubscriptionEventRepository $subscriptionEventRepository,
        UserRepository $userRepository,
        ManagerRegistry $managerRegistry
    )
    {
        // Récupérer l'événement par ID
        $event = $evenementRepository->find($eventId);

        // Si l'événement n'existe pas
        if (!$event) {
            $this->addFlash('error', 'Événement introuvable.');

        }
        // avec session
        // $existingSubscription = $subscriptionEventRepository->findOneBy(['user' => $this->getUser(), 'event' => $event]);
        // sans session statique
        $user = $this->getUser();

        // Créer l'objet SubscriptionEvent

        return     $this->generateAndDownloadPdf($event, $user);
        // Rediriger vers la page des événements
        // return $this->redirectToRoute('app_subscription_event.read');
    }

    #[Route('/download-pdf/{id}', name: 'app_download_event_pdf')]
    public function downloadEventPdf( $id, EvenementRepository $eventRepository): Response
    {
        // Récupérer l'événement
        $event = $eventRepository->find($id);

        if (!$event) {
            throw $this->createNotFoundException('L\'événement demandé n\'existe pas.');
        }

        // Initialiser DOMPDF avec des options
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);
        $dompdf = new Dompdf($options);

        // Générer le HTML pour le PDF
        $html = $this->renderView('subscription_event/pdf_event_details.html.twig', [
            'event' => $event,
        ]);

        // Charger le HTML dans DOMPDF
        $dompdf->loadHtml($html);

        // (Optionnel) Définir la taille du papier et l'orientation
        $dompdf->setPaper('A4', 'portrait');

        // Rendre le PDF
        $dompdf->render();

        // Retourner le PDF comme réponse
        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="event_' . $event->getEventName() . '_details.pdf"',
        ]);
    }

   



}

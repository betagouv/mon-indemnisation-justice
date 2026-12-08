<?php

namespace MonIndemnisationJustice\Api\Requerant\Dossier;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Requerant\Dossier\Dto\ContexteSignatureElectroniqueDto;
use MonIndemnisationJustice\Api\Requerant\Dossier\Dto\DossierDto;
use MonIndemnisationJustice\Api\Requerant\Voter\RequerantDossierVoter;
use MonIndemnisationJustice\Entity\DocumentType;
use MonIndemnisationJustice\Entity\Dossier;
use MonIndemnisationJustice\Entity\EtablissementBancaire;
use MonIndemnisationJustice\Entity\EtatDossierType;
use MonIndemnisationJustice\Entity\ReferenceBancaire;
use MonIndemnisationJustice\Message\ActivationSignatureRequerant;
use MonIndemnisationJustice\Service\DocumentManager;
use MonIndemnisationJustice\Service\Signature\GestionnaireSignature;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route('/api/requerant/dossier/bris-de-porte/{id}/demarrer-signature', name: 'api_requerant_dossier_bris_porte_demarrer_signature', methods: ['POST'])]
#[IsGranted(RequerantDossierVoter::ACTION_DOSSIER_DEMARRER_SIGNATURE, 'dossier', message: "Seul le requérant peut démarrer la signature afin d'accepter l'indemnisation de son dossier", statusCode: Response::HTTP_FORBIDDEN)]
class DemarrerSignatureEndpoint
{
    public function __construct(
        protected readonly GestionnaireSignature $gestionnaireSignature,
        protected readonly EntityManagerInterface $em,
        protected readonly DocumentManager $documentManager,
        protected readonly NormalizerInterface $normalizer,
    ) {
    }

    public function __invoke(
        #[MapEntity]
        Dossier $dossier,
        #[MapRequestPayload]
        ContexteSignatureElectroniqueDto $contexte,
        // Le relevé d'identité bancaire téléversé par le requérant, transmis tel quel au bureau du budget
        #[MapUploadedFile(name: 'fichier')]
        UploadedFile $fichier,
        MessageBusInterface $bus,
    ) {
        if (EtatDossierType::DOSSIER_OK_A_APPROUVER !== $dossier->getEtatDossier()->getEtat()) {
            return new JsonResponse([
                'erreur' => "Ce dossier n'est pas en attente d'approbation",
            ], Response::HTTP_BAD_REQUEST);
        }

        // Une nouvelle signature ne peut remplacer l'actuelle qu'une fois celle-ci fermée (expirée ou annulée)
        if (!$dossier->peutDemarrerSignature()) {
            return new JsonResponse([
                'erreur' => 'Une signature est déjà en cours pour ce dossier',
            ], Response::HTTP_BAD_REQUEST);
        }

        // Vérifié avant toute écriture : un fichier invalide ne doit pas initier de signature
        $this->documentManager->verifierFichierTeleverse($fichier);

        $referenceBancaire = $this->creerReferenceBancaire($contexte);
        $referenceBancaire->setDocument(
            $this->documentManager->ajouterFichierTeleverse($dossier, $fichier, DocumentType::TYPE_RIB, estAjoutRequerant: true)
        );

        $requeteSignature = $this->gestionnaireSignature->initierSignatureRequerant($dossier);
        $requeteSignature->setReferenceBancaire($referenceBancaire);
        $this->em->flush();

        // La déclaration d'acceptation est générée par le worker
        $bus->dispatch(new ActivationSignatureRequerant(id: $requeteSignature->getId()));

        return new JsonResponse(
            $this->normalizer->normalize(DossierDto::depuisDossier($requeteSignature->getDossier()), 'json'),
            Response::HTTP_OK
        );
    }

    /**
     * Crée une nouvelle référence bancaire pour chaque requête de signature, afin que chacune conserve les coordonnées
     * avec lesquelles elle a été émise.
     */
    protected function creerReferenceBancaire(ContexteSignatureElectroniqueDto $contexte): ReferenceBancaire
    {
        $referenceBancaire = $contexte->versReferenceBancaire();

        $codeBanque = $referenceBancaire->getCodeBanque();
        $referenceBancaire->setEtablissement(null !== $codeBanque ? $this->em->find(EtablissementBancaire::class, $codeBanque) : null);

        $this->em->persist($referenceBancaire);

        return $referenceBancaire;
    }
}

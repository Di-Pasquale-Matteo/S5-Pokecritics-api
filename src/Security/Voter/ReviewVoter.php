<?php

namespace App\Security\Voter;
use App\Entity\Review;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ReviewVoter extends Voter
{
    //On fait la liste des permissions gérées par le Voter.
    public const DELETE = 'REVIEW_DELETE';
    public const POST = 'REVIEW_POST';
    public const ME = 'REVIEW_ME';
    public  const EDIT = 'REVIEW_EDIT';


    public function __construct(Security $security)
    {$this->security = $security;
    }

    /*
    $attribute correspond à la permission vérifiée
    $subject correspond au sujet sur lequelle la vérification est effectué
    Le sujet peut être éventuellement null!
    La méthode renvoie true si ce Voter est habilité à voter pour cette permission (et ce subject)
    */
    protected function supports(string $attribute, mixed $subject): bool
    {
        if ($attribute === self::POST || $attribute === self::ME ) {
            return true;
        }

        return in_array($attribute, [self::DELETE, self::EDIT])
            && $subject instanceof Review;
    }

    /*
    Vote pour accorder la permission (ou non).
    Le paramètre $token nous donne accès à l'utilisateur.
    */
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        //a ce stade, comme `supports` oblige $subject à être du type Video, je sais que $subject est une vidéo.

        //Je récupère l'utilisateur (null s'il n'est pas connecté)
        $user = $token->getUser();

        switch ($attribute) {
            case self::ME:
            case self::POST:
                return ($user!=null);
            case self::DELETE:
                return ($user!=null && $subject->getReviewer() == $user)||$this->security->isGranted('ROLE_ADMIN');

            case self::EDIT:
                return ($user!=null && $subject->getReviewer() == $user);

        }

        return false;
    }
}
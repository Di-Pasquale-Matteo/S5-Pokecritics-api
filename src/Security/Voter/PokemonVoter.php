<?php

namespace App\Security\Voter;

use App\Entity\Pokemon;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class PokemonVoter extends Voter
{
    public const EDIT = 'POKEMON_EDIT';
    public const DELETE= 'POKEMON_DELETE';


    public function __construct(Security $security)
    {$this->security = $security;
    }

    /*
    $attribute correspond à la permission vérifiée
    $subject correspond au sujet sur lequelle la vérification est effectué (par exemple, une publication, un utilisateur)
    Le sujet peut être éventuellement null!
    La méthode renvoie true si ce Voter est habilité à voter pour cette permission (et ce subject)
    */
    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE])
            && $subject instanceof Pokemon;
    }

    /*
    Vote pour accorder la permission (ou non).
    Le paramètre $token nous donne accès à l'utilisateur.
    */
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {

        //Je récupère l'utilisateur (null s'il n'est pas connecté)
        $user = $token->getUser();

        switch ($attribute) {
            case self::EDIT:
                return ($user!=null && $this->security->isGranted('ROLE_ADMIN',$user));
            case self::DELETE:
                return ($user!=null && $this->security->isGranted('ROLE_ADMIN'));
        }

        return false;
    }
}
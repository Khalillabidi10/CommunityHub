<?php

namespace App\Security\Voter;

use App\Entity\ForumTopic;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ForumTopicVoter extends Voter
{
    public const MARK_RESOLVED = 'TOPIC_MARK_RESOLVED';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::MARK_RESOLVED && $subject instanceof ForumTopic;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        /** @var ForumTopic $topic */
        $topic = $subject;

        return $topic->getAuthor()?->getId() === $user->getId();
    }
}

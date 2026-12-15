<?php

namespace App\Tests\Security;

use App\Entity\MiniProject;
use App\Entity\User;
use App\Security\Voter\MiniProjectVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class MiniProjectVoterTest extends TestCase
{
    public static function attributes(): iterable
    {
        yield [MiniProjectVoter::VIEW];
        yield [MiniProjectVoter::EDIT];
        yield [MiniProjectVoter::DELETE];
    }

    #[DataProvider('attributes')]
    public function testOwnerIsGranted(string $attribute): void
    {
        $owner = new User();
        $project = (new MiniProject())->setOwner($owner);

        $vote = (new MiniProjectVoter())->vote(new UsernamePasswordToken($owner, 'main'), $project, [$attribute]);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $vote);
    }

    #[DataProvider('attributes')]
    public function testOtherUserIsDenied(string $attribute): void
    {
        $project = (new MiniProject())->setOwner(new User());

        $vote = (new MiniProjectVoter())->vote(new UsernamePasswordToken(new User(), 'main'), $project, [$attribute]);

        self::assertSame(VoterInterface::ACCESS_DENIED, $vote);
    }

    public function testAnonymousIsDenied(): void
    {
        $project = (new MiniProject())->setOwner(new User());

        $vote = (new MiniProjectVoter())->vote(new NullToken(), $project, [MiniProjectVoter::VIEW]);

        self::assertSame(VoterInterface::ACCESS_DENIED, $vote);
    }

    public function testOtherAttributeIsAbstain(): void
    {
        $vote = (new MiniProjectVoter())->vote(new NullToken(), new MiniProject(), ['ROLE_ADMIN']);

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $vote);
    }
}

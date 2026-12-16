<?php

declare(strict_types=1);

namespace Tests\Application;

use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Tests\AppTestCase;

class ListPageTest extends AppTestCase
{
    public function testListRendersParticipantsAndSetsCookie(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $this->queueListResponse($this->loadExampleList());

        $response = $this->doRequest($app, 'GET', '/');
        $body = (string)$response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Test Event 2026', $body);
        self::assertStringContainsString('Jana Nováková', $body);
        self::assertStringContainsString('Petr Malý', $body);
        self::assertStringContainsString('Ivo Servisák', $body);
        self::assertStringContainsString('Olga Orgová', $body);
        self::assertStringContainsString('org tým (1)', $body);
        self::assertStringContainsString('Gustav Hostů', $body);
        self::assertStringContainsString('⌛ na cestě', $body);
        self::assertStringContainsString('🎪 na akci', $body);
        self::assertStringContainsString('👋 pryč', $body);
        self::assertStringContainsString('bearerToken=TESTTOKEN', $response->getHeaderLine('Set-Cookie'));
        self::assertStringContainsString('https://kissj.test/v3/entry/participant/1', $body);
        self::assertSame('paidOnly=1', $this->mockHandler->getLastRequest()?->getUri()->getQuery());
        // tshirt size from kissj shows in the list; Ivo has none so his 👕 badge is absent
        self::assertStringContainsString('👕 XL (větší)', $body);
        self::assertStringContainsString('👕 S (malé)', $body);
        self::assertSame(2, substr_count($body, '👕'));
        // group row counts the leader plus members: Jana + Petr
        self::assertMatchesRegularExpression('~2\s+účastníků~', $body);
    }

    public function testExpiredTokenRedirectsToTokenForm(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'EXPIREDTOKEN';
        $this->mockHandler->append(new GuzzleResponse(401));

        $response = $this->doRequest($app, 'GET', '/');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/showBearerTokenInput', $response->getHeaderLine('Location'));
    }

    public function testGuestsRenderEvenWithoutIst(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $list = $this->loadExampleList();
        /** @var array<string,mixed> $roles */
        $roles = $list['roles'];
        $roles['ist'] = [];
        $list['roles'] = $roles;
        $this->queueListResponse($list);

        $response = $this->doRequest($app, 'GET', '/');

        self::assertStringContainsString('Gustav Hostů', (string)$response->getBody());
    }

    public function testAdultBadgeUsesConfiguredCutoffDate(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $this->queueListResponse($this->loadExampleList());

        $response = $this->doRequest($app, 'GET', '/');
        $body = (string)$response->getBody();

        // Petr Malý (born 2007-01-01) is before the configured cutoff 2008-08-01 => adult
        self::assertStringNotContainsString('17-', $body);
    }

    public function testSfhMarksOnlyPeopleWhoNeedIt(): void
    {
        $body = $this->renderList($this->loadExampleList());

        self::assertStringNotContainsString('❌ SFH ❌', $body);
        self::assertSame(3, substr_count($body, ' ✓ '));
        self::assertStringNotContainsString('chybí SFH', $body);
        self::assertStringNotContainsString('disabled', $this->matchSingleEntry($body, 2));
        self::assertStringNotContainsString('disabled', $this->matchGroupEntry($body));
    }

    public function testPersonMissingSfhCannotEnter(): void
    {
        $body = $this->renderList($this->exampleListWithPatrol(['sfh' => false]));

        self::assertSame(1, substr_count($body, '❌ SFH ❌'));
        self::assertStringContainsString('disabled', $this->matchSingleEntry($body, 1));
    }

    public function testMemberMissingSfhBlocksGroupEntry(): void
    {
        $body = $this->renderList($this->exampleListWithPatrol([], ['sfhRequired' => true]));

        self::assertStringContainsString('disabled', $this->matchGroupEntry($body));
        self::assertStringContainsString('chybí SFH: Petr Malý', $body);
        self::assertStringNotContainsString('disabled', $this->matchSingleEntry($body, 1));
        self::assertStringContainsString('disabled', $this->matchSingleEntry($body, 2));
    }

    public function testMissingSfhNamesStartWithLeader(): void
    {
        $body = $this->renderList($this->exampleListWithPatrol(['sfh' => false], ['sfhRequired' => true]));

        self::assertStringContainsString('disabled', $this->matchGroupEntry($body));
        self::assertStringContainsString('chybí SFH: Jana Nováková, Petr Malý', $body);
    }

    public function testMissingSfhNamesAreEscaped(): void
    {
        $body = $this->renderList($this->exampleListWithPatrol([], ['sfhRequired' => true, 'lastname' => '<b>Malý']));

        self::assertStringContainsString('chybí SFH: Petr &lt;b&gt;Malý', $body);
        self::assertStringNotContainsString('Petr <b>Malý', $body);
    }

    public function testGroupLeaveButtonEnabledForLeaderOnSite(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $list = $this->loadExampleList();
        /** @var array<string,mixed> $roles */
        $roles = $list['roles'];
        /** @var array<int|string,mixed> $pl */
        $pl = $roles['pl'];
        /** @var mixed $leaderValue */
        $leaderValue = $pl['1'];
        /** @var array<string,mixed> $leader */
        $leader = is_array($leaderValue) ? $leaderValue : [];
        $leader['entryStatus'] = 'used';
        $pl['1'] = $leader;
        $roles['pl'] = $pl;
        $list['roles'] = $roles;
        $this->queueListResponse($list);

        $body = (string)$this->doRequest($app, 'GET', '/')->getBody();

        self::assertSame(1, preg_match('~v3/leave/group/1".*?Odchod celé skupiny~s', $body, $matches));
        self::assertStringNotContainsString('disabled', $matches[0] ?? '');
    }

    public function testScanViewMarkupPresent(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $this->queueListResponse($this->loadExampleList());

        $body = (string)$this->doRequest($app, 'GET', '/')->getBody();

        self::assertStringContainsString('scanQr.js', $body);
        self::assertStringContainsString('id="scanView"', $body);
        self::assertStringContainsString('data-kissj-base-url="https://kissj.test/"', $body);
        self::assertStringContainsString('Skenovat', $body);
    }

    /**
     * @param array<string,mixed> $list
     */
    private function renderList(array $list): string
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $this->queueListResponse($list);

        return (string)$this->doRequest($app, 'GET', '/')->getBody();
    }

    private function matchSingleEntry(string $body, int $participantId): string
    {
        return $this->matchEntry($body, sprintf('~v3/entry/participant/%d.*?Samostatný vstup~s', $participantId));
    }

    private function matchGroupEntry(string $body): string
    {
        return $this->matchEntry($body, '~v3/entry/group/1.*?Vstup celé skupiny~s');
    }

    private function matchEntry(string $body, string $pattern): string
    {
        self::assertSame(1, preg_match($pattern, $body, $matches));

        return $matches[0];
    }

    /**
     * @param array<string,mixed> $leaderChanges
     * @param array<string,mixed> $memberChanges
     * @return array<string,mixed>
     */
    private function exampleListWithPatrol(array $leaderChanges, array $memberChanges = []): array
    {
        $list = $this->loadExampleList();
        /** @var array<string,mixed> $roles */
        $roles = $list['roles'];
        /** @var array<int,array<string,mixed>> $patrols */
        $patrols = $roles['pl'];
        /** @var array<int,array<string,mixed>> $members */
        $members = $patrols[1]['participants'];
        $members[2] = array_merge($members[2], $memberChanges);
        $patrols[1] = array_merge($patrols[1], $leaderChanges, ['participants' => $members]);
        $roles['pl'] = $patrols;
        $list['roles'] = $roles;

        return $list;
    }
}

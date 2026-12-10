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
        self::assertSame('paidOnly=true', $this->mockHandler->getLastRequest()?->getUri()->getQuery());
        // tshirt size from kissj shows in the list; Ivo has none so his 👕 badge is absent
        self::assertStringContainsString('👕 XL (větší)', $body);
        self::assertStringContainsString('👕 S (malé)', $body);
        self::assertSame(2, substr_count($body, '👕'));
        // group row counts the leader plus members: Jana + Petr
        self::assertMatchesRegularExpression('~2\s+účastníků~', $body);
        // sign-people.txt matches Jana (reversed order in file) and group member Petr
        self::assertSame(2, substr_count($body, '✍️ potřeba podepsat'));
        self::assertStringContainsString('nenapárováno ze sign-people.txt: Jan Nowak', $body);
    }

    public function testSignBadgesOffWhenFileMissing(): void
    {
        $config = self::TEST_CONFIG;
        $config['sign_people_file'] = __DIR__ . '/../examples/does-not-exist.txt';
        $app = $this->getAppWithMockedKissj($config);
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $this->queueListResponse($this->loadExampleList());

        $body = (string)$this->doRequest($app, 'GET', '/')->getBody();

        self::assertStringNotContainsString('✍️', $body);
        self::assertStringNotContainsString('nenapárováno', $body);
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

    public function testSfhBlocksEntryWhenRequired(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $list = $this->loadExampleList();
        /** @var array<string,mixed> $roles */
        $roles = $list['roles'];
        /** @var array<string,mixed> $pl */
        $pl = $roles['pl'];
        $pl['1']['sfh'] = false;
        $roles['pl'] = $pl;
        $list['roles'] = $roles;
        $this->queueListResponse($list);

        $body = (string)$this->doRequest($app, 'GET', '/')->getBody();

        self::assertStringContainsString('❌ SFH ❌', $body);
        self::assertSame(1, preg_match('~v3/entry/participant/1.*?Samostatný vstup~s', $body, $matches));
        self::assertStringContainsString('disabled', $matches[0] ?? '');
    }

    public function testSfhIgnoredWhenNotRequired(): void
    {
        $config = self::TEST_CONFIG;
        $config['sfh_required'] = false;
        $app = $this->getAppWithMockedKissj($config);
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $list = $this->loadExampleList();
        /** @var array<string,mixed> $roles */
        $roles = $list['roles'];
        /** @var array<int|string,mixed> $pl */
        $pl = $roles['pl'];
        /** @var mixed $participantValue */
        $participantValue = $pl['1'];
        /** @var array<string,mixed> $participant */
        $participant = is_array($participantValue) ? $participantValue : [];
        $participant['sfh'] = false;
        /** @var mixed $participantsValue */
        $participantsValue = $participant['participants'];
        /** @var array<string,mixed> $participants */
        $participants = is_array($participantsValue) ? $participantsValue : [];
        $participants['2']['sfh'] = false;
        $participant['participants'] = $participants;
        $pl['1'] = $participant;
        $roles['pl'] = $pl;
        $list['roles'] = $roles;
        $this->queueListResponse($list);

        $body = (string)$this->doRequest($app, 'GET', '/')->getBody();

        self::assertStringNotContainsString('❌ SFH ❌', $body);
        self::assertSame(1, preg_match('~v3/entry/participant/1.*?Samostatný vstup~s', $body, $entryMatches));
        self::assertStringNotContainsString('disabled', $entryMatches[0] ?? '');
        self::assertSame(1, preg_match('~v3/entry/group/1.*?Vstup celé skupiny~s', $body, $troopMatches));
        self::assertStringNotContainsString('disabled', $troopMatches[0] ?? '');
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
        // normalized sign-list names embedded for the QR overlay (json_encode escapes non-ascii)
        self::assertStringContainsString('data-sign-names=', $body);
        self::assertStringContainsString('jana nováková', $body);
        self::assertStringContainsString('malý petr', $body);
    }
}
